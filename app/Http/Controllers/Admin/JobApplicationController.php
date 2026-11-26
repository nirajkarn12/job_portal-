<?php

namespace App\Http\Controllers\Admin;

use App\Grids\JobApplicationGrid;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\JobApplicationRequest;
use App\Models\Job;
use App\Models\JobApplication;
use App\Models\User;
use App\Services\MediaLibraryStorage;
use App\Services\ResumeAttachmentStorage;
use App\Support\AdminTable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class JobApplicationController extends Controller
{
    public function index(Request $request, AdminTable $table): View
    {
        $tableData = $table->paginate(
            $request,
            JobApplication::with(['job', 'user']),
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
        ]);
    }

    public function show(JobApplication $application): View
    {
        $application->load(['job', 'user']);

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
}
