<?php

namespace App\Http\Controllers\Admin;

use App\Grids\JobApplicationGrid;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\JobApplicationRequest;
use App\Models\Job;
use App\Models\JobApplication;
use App\Models\User;
use App\Notifications\JobApplicationNotification;
use App\Services\MediaLibraryStorage;
use App\Services\ResumeAttachmentStorage;
use App\Support\AdminTable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class JobApplicationController extends Controller
{
    public function index(Request $request, AdminTable $table): View
    {
        $user = $request->user();
        $query = JobApplication::with(['job.company', 'user']);
        if ($user->isEmployer()) {
            $query->whereHas('job', fn (Builder $jobs) => $jobs->where('company_id', $user->company_id));
        } elseif ($user->isCandidate()) {
            $query->where('user_id', $user->id);
        }

        $tableData = $table->paginate(
            $request,
            $query,
            ['job.title', 'user.name', 'user.email', 'status'],
            [
                'status' => [
                    'label' => 'Status',
                    'options' => array_combine(JobApplication::STATUSES, array_map(
                        static fn (string $status): string => Str::headline($status),
                        JobApplication::STATUSES,
                    )),
                ],
            ],
            ['status' => 'Status', 'submitted_at' => 'Applied'],
            'submitted_at',
        );

        return view('admin.applications.index', [
            ...$tableData,
            'headers' => JobApplicationGrid::headers(),
            'routeName' => 'admin.applications',
            'editable' => $user->isAdmin(),
            'deletable' => $user->isAdmin(),
            'createLabel' => $user->isAdmin() ? 'Add application' : null,
            'description' => $user->isAdmin()
                ? 'Review candidate submissions and update their status.'
                : ($user->isEmployer() ? 'Review applications for your company’s vacancies.' : 'Review your job application history.'),
        ]);
    }

    public function show(JobApplication $application): View
    {
        $this->authorizeApplicationAccess($application);
        $application->load(['job', 'user']);

        if (! request()->user()->isAdmin()) {
            return view('admin.applications.show-readonly', compact('application'));
        }

        return view('admin.partials.resource-show', [
            'record' => $application,
            'headers' => JobApplicationGrid::headers(),
            'routeName' => 'admin.applications',
            'resourceTitle' => 'Job application',
        ]);
    }

    public function create(): View
    {
        return view('admin.applications.form', [
            'application' => new JobApplication(['status' => 'pending']),
            'jobs' => Job::with('company')->orderBy('title')->get(),
            'candidates' => User::where('account_type', 'candidate')->orderBy('name')->get(),
        ]);
    }

    public function store(JobApplicationRequest $request, MediaLibraryStorage $media): RedirectResponse
    {
        $data = $request->safe()->except(['resume_file', 'remove_resume']);
        $data['submitted_at'] ??= now();
        $application = JobApplication::create($data);
        if ($file = $request->file('resume_file')) {
            $media->store($application, $file, 'application_resume', 'private');
        }
        $this->notifyApplicationSubmitted($application);

        return redirect()->route('admin.applications.index')->with('status', 'Application created.');
    }

    public function edit(JobApplication $application): View
    {
        return view('admin.applications.form', [
            'application' => $application,
            'jobs' => Job::with('company')->orderBy('title')->get(),
            'candidates' => User::where('account_type', 'candidate')->orderBy('name')->get(),
        ]);
    }

    public function update(
        JobApplicationRequest $request,
        JobApplication $application,
        ResumeAttachmentStorage $attachments,
        MediaLibraryStorage $media,
    ): RedirectResponse {
        $data = $request->safe()->except(['resume_file', 'remove_resume']);
        $oldPath = $application->resume_path;
        $application->update($data);

        if ($application->wasChanged('status') && $application->user) {
            $application->user->notify(new JobApplicationNotification(
                'Application status updated',
                "Your application for {$application->job->title} is now ".Str::headline($application->status).'.',
                route('admin.applications.show', $application),
                $application->id,
            ));
        }

        if ($file = $request->file('resume_file')) {
            $media->store($application, $file, 'application_resume', 'private');
            $application->forceFill(['resume_path' => null, 'resume_original_name' => null])->save();
        } elseif ($request->boolean('remove_resume')) {
            $media->clear($application, 'application_resume');
            $application->forceFill(['resume_path' => null, 'resume_original_name' => null])->save();
        }

        if ($oldPath && ($request->hasFile('resume_file') || $request->boolean('remove_resume'))) {
            $attachments->delete($oldPath, 'applications');
        }

        return redirect()->route('admin.applications.index')->with('status', 'Application updated.');
    }

    public function destroy(
        JobApplication $application,
        ResumeAttachmentStorage $attachments,
        MediaLibraryStorage $media,
    ): RedirectResponse {
        $resumePath = $application->resume_path;
        $media->clear($application, 'application_resume');
        $application->delete();
        $attachments->delete($resumePath, 'applications');

        return redirect()->route('admin.applications.index')->with('status', 'Application deleted.');
    }

    public function resume(
        JobApplication $application,
        ResumeAttachmentStorage $attachments,
        MediaLibraryStorage $mediaStorage,
    ): StreamedResponse {
        $this->authorizeApplicationAccess($application);

        if ($resume = $application->resumeMedia()) {
            return $mediaStorage->download($resume);
        }

        abort_unless($application->resume_path && $application->resume_original_name, 404);

        return $attachments->download(
            $application->resume_path,
            'applications',
            $application->resume_original_name,
        );
    }

    public function apply(
        Request $request,
        Job $job,
        ResumeAttachmentStorage $attachments,
    ): RedirectResponse {
        $user = $request->user();
        abort_unless($user->isCandidate(), 403);
        abort_unless(
            $job->status === 'published'
                && $job->company()->where('is_active', true)->exists()
                && (! $job->published_at || $job->published_at->lte(now()))
                && (! $job->application_deadline || $job->application_deadline->gte(today())),
            404,
        );

        $application = JobApplication::firstOrCreate(
            ['job_id' => $job->id, 'user_id' => $user->id],
            [
                'status' => 'pending',
                'resume_url' => $user->resume_url,
                'submitted_at' => now(),
            ],
        );

        if (! $application->wasRecentlyCreated) {
            return back()->with('status', 'You have already applied for this vacancy.');
        }

        if ($resume = $user->resumeMedia()) {
            $resume->copy($application, 'application_resume', 'media');
        } elseif ($user->resume_path && $user->resume_original_name) {
            $application->forceFill([
                'resume_path' => $attachments->copyToApplications($user->resume_path, 'users'),
                'resume_original_name' => $user->resume_original_name,
            ])->save();
        }
        $this->notifyApplicationSubmitted($application);

        return back()->with('status', 'Your application was submitted.');
    }

    private function notifyApplicationSubmitted(JobApplication $application): void
    {
        $application->loadMissing(['job.company.users', 'user']);
        $job = $application->job;
        $candidate = $application->user;
        $url = route('admin.applications.show', $application);

        if ($candidate?->isCandidate()) {
            $candidate->notify(new JobApplicationNotification(
                'Application submitted',
                "Your application for {$job->title} has been submitted.",
                $url,
                $application->id,
            ));
        }

        foreach ($job->company->users->filter(static fn (User $user): bool => $user->isEmployer()) as $employer) {
            $employer->notify(new JobApplicationNotification(
                'New job application',
                "{$candidate->name} applied for {$job->title}.",
                $url,
                $application->id,
            ));
        }
    }

    private function authorizeApplicationAccess(JobApplication $application): void
    {
        $user = request()->user();
        abort_unless(
            $user->isAdmin()
                || ($user->isEmployer() && $application->job()->where('company_id', (int) $user->company_id)->exists())
                || ($user->isCandidate() && $application->user_id === $user->id),
            404,
        );
    }
}
