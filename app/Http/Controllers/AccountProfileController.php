<?php

namespace App\Http\Controllers;

use App\Http\Requests\AccountProfileRequest;
use App\Models\CareerAssessment;
use App\Models\User;
use App\Services\MediaLibraryStorage;
use App\Services\ResumeAttachmentStorage;
use App\Services\TrainingMediaStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AccountProfileController extends Controller
{
    public function edit(Request $request): View|RedirectResponse
    {
        $account = $request->user()->load(['company', 'trainer', 'candidateProfile']);

        if ($account->isAdmin()) {
            return view('admin.profile', compact('account'));
        }

        return view('account.profile', compact('account'));
    }

    public function update(
        AccountProfileRequest $request,
        ResumeAttachmentStorage $attachments,
        MediaLibraryStorage $media,
        TrainingMediaStorage $trainingMedia,
    ): RedirectResponse {
        /** @var User $account */
        $account = $request->user();
        $data = $request->safe()->all();
        $userFields = ['name', 'email', 'phone', 'headline', 'location', 'bio'];
        if ($account->isCandidate()) {
            $userFields[] = 'resume_url';
        }
        $userData = Arr::only($data, $userFields);
        if (filled($data['password'] ?? null)) {
            $userData['password'] = $data['password'];
        }
        $account->fill($userData)->save();

        if ($file = $request->file('profile_photo_file')) {
            $media->store($account, $file, 'profile_photo', 'private');
        } elseif ($request->boolean('remove_profile_photo')) {
            $media->clear($account, 'profile_photo');
        }

        if ($account->isEmployer() && $account->company) {
            $account->company->fill([
                'name' => $data['company_name'],
                'email' => $data['company_email'] ?? null,
                'phone' => $data['company_phone'] ?? null,
                'website' => $data['company_website'] ?? null,
                'industry' => $data['company_industry'] ?? null,
                'location' => $data['company_location'] ?? null,
                'address' => $data['company_address'] ?? null,
            ])->save();
        }

        if ($account->isTrainer() && $account->trainer) {
            $trainer = $account->trainer;
            $trainer->forceFill([
                'name' => $account->name,
                'email' => $account->email,
                'phone' => $account->phone,
                'bio' => $account->bio,
            ])->save();

            $oldPhotoPath = $trainer->photo_path;
            if ($file = $request->file('photo_file')) {
                $media->store($trainer, $file, 'trainer_photo', 'public');
                $trainer->forceFill(['photo_path' => null, 'photo_original_name' => null])->save();
            } elseif ($request->boolean('remove_photo')) {
                $media->clear($trainer, 'trainer_photo');
                $trainer->forceFill(['photo_path' => null, 'photo_original_name' => null])->save();
            }

            if ($oldPhotoPath && ($request->hasFile('photo_file') || $request->boolean('remove_photo'))) {
                $trainingMedia->delete($oldPhotoPath, 'trainers');
            }
        }

        if ($account->isCandidate()) {
            $oldResumePath = $account->resume_path;
            if ($file = $request->file('resume_file')) {
                $media->store($account, $file, 'resume', 'private');
                $account->forceFill(['resume_path' => null, 'resume_original_name' => null])->save();
            } elseif ($request->boolean('remove_resume')) {
                $media->clear($account, 'resume');
                $account->forceFill(['resume_path' => null, 'resume_original_name' => null])->save();
            }

            if ($oldResumePath && ($request->hasFile('resume_file') || $request->boolean('remove_resume'))) {
                $attachments->delete($oldResumePath, 'users');
            }

            if (isset($data['candidate_profile'])) {
                $profileData = $data['candidate_profile'];
                $consent = (bool) $profileData['ai_processing_consent'];
                $existingProfile = $account->candidateProfile;
                $consentVersion = config('ai.consent_version');

                $account->candidateProfile()->updateOrCreate([], [
                    'skills' => array_values($profileData['skills'] ?? []),
                    'education' => array_values($profileData['education'] ?? []),
                    'experience' => array_values($profileData['experience'] ?? []),
                    'career_interests' => $profileData['career_interests'] ?? null,
                    'ai_processing_consent_at' => $consent
                        ? (($existingProfile?->ai_processing_consent_version === $consentVersion)
                            ? $existingProfile->ai_processing_consent_at
                            : now())
                        : null,
                    'ai_processing_consent_version' => $consent ? $consentVersion : null,
                ]);

                if (! $consent) {
                    $account->careerAssessments()
                        ->whereIn('status', [
                            CareerAssessment::STATUS_PENDING,
                            CareerAssessment::STATUS_PROCESSING,
                        ])
                        ->update([
                            'status' => CareerAssessment::STATUS_CANCELLED,
                            'failure_code' => 'consent_withdrawn',
                            'completed_at' => now(),
                        ]);
                }
            }
        }

        return redirect()->route('account.profile.edit')->with('status', 'Profile updated.');
    }

    public function photo(Request $request, MediaLibraryStorage $mediaStorage): StreamedResponse
    {
        $photo = $request->user()->profilePhoto();
        abort_unless($photo, 404);

        return $mediaStorage->preview($photo);
    }

    public function resume(
        Request $request,
        ResumeAttachmentStorage $attachments,
        MediaLibraryStorage $mediaStorage,
    ): StreamedResponse {
        abort_unless($request->user()->isCandidate(), 404);
        $account = $request->user();

        if ($resume = $account->resumeMedia()) {
            return $mediaStorage->download($resume);
        }

        abort_unless($account->resume_path && $account->resume_original_name, 404);

        return $attachments->download($account->resume_path, 'users', $account->resume_original_name);
    }
}
