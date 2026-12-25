<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCareerAssessmentRequest;
use App\Models\CareerAssessment;
use App\Models\User;
use App\Services\CareerPassport\CareerAssessmentProvider;
use App\Services\CareerPassport\CareerAssessmentJob;
use App\Services\CareerPassport\CareerReadinessService;
use App\Services\CareerPassport\CareerResumeFileInspector;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class CareerPassportController extends Controller
{
    public function index(
        Request $request,
        CareerReadinessService $readiness,
        CareerAssessmentProvider $provider,
    ): View {
        /** @var User $candidate */
        $candidate = $request->user();
        $candidate->load('candidateProfile');

        return view('account.career-passport', [
            'candidate' => $candidate,
            'profileReadiness' => $readiness->assess($candidate),
            'assessments' => $candidate->careerAssessments()->latest()->limit(10)->get(),
            'providerConfigured' => $provider->isConfigured(),
            'existingResumeAvailable' => $candidate->resumeMedia() !== null
                || ($candidate->resume_path && $candidate->resume_original_name),
            'aiConsent' => $candidate->candidateProfile?->hasCurrentAiProcessingConsent() ?? false,
        ]);
    }

    public function updateConsent(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'enabled' => ['required', 'boolean'],
        ]);
        /** @var User $candidate */
        $candidate = $request->user();
        $profile = $candidate->candidateProfile;
        $enabled = (bool) $data['enabled'];
        $version = (string) config('ai.consent_version');

        $candidate->candidateProfile()->updateOrCreate([], [
            'skills' => $profile?->skills ?? [],
            'education' => $profile?->education ?? [],
            'experience' => $profile?->experience ?? [],
            'career_interests' => $profile?->career_interests,
            'ai_processing_consent_at' => $enabled
                ? (($profile?->ai_processing_consent_version === $version)
                    ? $profile->ai_processing_consent_at
                    : now())
                : null,
            'ai_processing_consent_version' => $enabled ? $version : null,
        ]);

        if (! $enabled) {
            $candidate->careerAssessments()
                ->where('status', CareerAssessment::STATUS_PENDING)
                ->update([
                    'status' => CareerAssessment::STATUS_CANCELLED,
                    'failure_code' => 'consent_withdrawn',
                    'completed_at' => now(),
                ]);
        }

        return redirect()->route('account.career-passport')
            ->with('status', $enabled ? 'AI processing consent saved.' : 'AI processing consent withdrawn.');
    }

    public function store(
        StoreCareerAssessmentRequest $request,
        CareerAssessmentProvider $provider,
        CareerResumeFileInspector $inspector,
    ): RedirectResponse {
        /** @var User $candidate */
        $candidate = $request->user()->load('candidateProfile');
        if (! $candidate->candidateProfile?->hasCurrentAiProcessingConsent()) {
            throw ValidationException::withMessages([
                'source' => 'Enable current AI processing consent before requesting a CV analysis.',
            ]);
        }

        if (! $provider->isConfigured()) {
            throw ValidationException::withMessages([
                'resume_file' => 'AI analysis is unavailable until the administrator configures the OpenAI API key and model in the environment.',
            ]);
        }

        [$path, $extension, $uploadedFile] = $this->resolveResumeSource($request, $candidate);
        $fileError = $inspector->validationError($path, $extension);
        if ($fileError !== null) {
            throw ValidationException::withMessages([
                $request->input('source') === 'upload' ? 'resume_file' : 'source' => $fileError,
            ]);
        }

        $resumeHash = hash_file('sha256', $path);
        if (! is_string($resumeHash)) {
            throw ValidationException::withMessages([
                'resume_file' => 'The selected resume could not be read. Upload it again.',
            ]);
        }

        if ($candidate->careerAssessments()
            ->where('resume_sha256', $resumeHash)
            ->whereIn('status', [CareerAssessment::STATUS_PENDING, CareerAssessment::STATUS_PROCESSING])
            ->exists()) {
            return redirect()->route('account.career-passport')
                ->with('status', 'An assessment for this exact resume is already queued or processing.');
        }

        $assessment = DB::transaction(function () use ($candidate, $extension, $path, $resumeHash, $uploadedFile): CareerAssessment {
            $assessment = $candidate->careerAssessments()->create([
                'status' => CareerAssessment::STATUS_PENDING,
                'resume_sha256' => $resumeHash,
                'provider' => 'openai',
                'model' => (string) config('ai.model'),
            ]);

            $file = $uploadedFile ?: $path;
            $assessment->addMedia($file)
                ->usingName('Career assessment resume')
                ->usingFileName('candidate-resume.'.$extension)
                ->withCustomProperties(['visibility' => 'private'])
                ->toMediaCollection(CareerAssessment::RESUME_COLLECTION, 'media');

            return $assessment;
        });

        CareerAssessmentJob::dispatch($assessment->id);

        return redirect()->route('account.career-passport')
            ->with('status', 'Your CV assessment has been queued. Refresh this page to check its status.');
    }

    public function destroy(Request $request, CareerAssessment $assessment): RedirectResponse
    {
        abort_unless($assessment->user_id === $request->user()->id, 404);
        $assessment->delete();

        return redirect()->route('account.career-passport')
            ->with('status', 'The assessment and its private CV copy were deleted.');
    }

    /**
     * @return array{string, string, \Illuminate\Http\UploadedFile|null}
     */
    private function resolveResumeSource(StoreCareerAssessmentRequest $request, User $candidate): array
    {
        if ($request->input('source') === 'upload') {
            $file = $request->file('resume_file');
            if (! $file) {
                throw ValidationException::withMessages(['resume_file' => 'Choose a PDF or DOCX resume.']);
            }

            return [$file->getRealPath(), strtolower($file->getClientOriginalExtension()), $file];
        }

        $media = $candidate->resumeMedia();
        if ($media instanceof Media) {
            return [$media->getPath(), strtolower(pathinfo($media->file_name, PATHINFO_EXTENSION)), null];
        }

        if ($candidate->resume_path && $candidate->resume_original_name) {
            $disk = Storage::disk('resumes');
            if ($disk->exists($candidate->resume_path)) {
                return [
                    $disk->path($candidate->resume_path),
                    strtolower(pathinfo($candidate->resume_original_name, PATHINFO_EXTENSION)),
                    null,
                ];
            }
        }

        throw ValidationException::withMessages([
            'source' => 'No readable profile resume is available. Upload a PDF or DOCX instead.',
        ]);
    }
}
