<?php

namespace App\Http\Controllers\Admin;

use App\Grids\JobGrid;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\JobRequest;
use App\Models\Company;
use App\Models\Job;
use App\Models\JobCategory;
use App\Support\AdminTable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class JobController extends Controller
{
    public function index(Request $request, AdminTable $table): View
    {
        $user = $request->user();
        $query = Job::with(['company', 'category']);
        if ($user->isEmployer()) {
            $query->where('company_id', $user->company_id);
        } elseif ($user->isCandidate()) {
            $query->where('status', 'published')
                ->where(function ($query): void {
                    $query->whereNull('published_at')->orWhere('published_at', '<=', now());
                })
                ->where(function ($query): void {
                    $query->whereNull('application_deadline')->orWhereDate('application_deadline', '>=', today());
                })
                ->whereHas('company', fn ($query) => $query->where('is_active', true));
        }

        $tableData = $table->paginate(
            $request,
            $query,
            ['title', 'company.name', 'category.name', 'location', 'status'],
            [
                'status' => [
                    'label' => 'Status',
                    'options' => array_combine(Job::STATUSES, array_map(
                        static fn (string $status): string => Str::headline($status),
                        Job::STATUSES,
                    )),
                ],
                'employment_type' => [
                    'label' => 'Employment',
                    'options' => array_combine(Job::EMPLOYMENT_TYPES, array_map(
                        static fn (string $type): string => Str::headline($type),
                        Job::EMPLOYMENT_TYPES,
                    )),
                ],
            ],
            [
                'title' => 'Vacancy',
                'location' => 'Location',
                'status' => 'Status',
                'application_deadline' => 'Deadline',
                'published_at' => 'Published',
                'created_at' => 'Created',
            ],
            'created_at',
        );

        $visibleJobIds = $tableData['records']->getCollection()->modelKeys();

        return view($user->isCandidate() ? 'admin.jobs.candidate-index' : 'admin.jobs.index', [
            ...$tableData,
            'headers' => JobGrid::headers(),
            'routeName' => 'admin.jobs',
            'appliedJobIds' => $user->isCandidate()
                ? $user->applications()->whereIn('job_id', $visibleJobIds)->pluck('job_id')->map(static fn ($id): int => (int) $id)->all()
                : [],
            'savedJobIds' => $user->isCandidate()
                ? $user->savedJobs()->whereIn('job_listings.id', $visibleJobIds)->pluck('job_listings.id')->map(static fn ($id): int => (int) $id)->all()
                : [],
        ]);
    }

    public function show(Job $job): View
    {
        $user = request()->user();
        abort_unless(
            $user->isAdmin()
                || ($user->isEmployer() && (int) $user->company_id === (int) $job->company_id)
                || ($user->isCandidate()
                    && $job->status === 'published'
                    && $job->company->is_active
                    && (! $job->application_deadline || $job->application_deadline->gte(today()))),
            404,
        );

        $job->load(['company', 'category']);

        return view('admin.partials.resource-show', [
            'record' => $job,
            'headers' => JobGrid::headers(),
            'routeName' => 'admin.jobs',
            'resourceTitle' => 'Vacancy',
            'editable' => $user->isAdmin() || $user->isEmployer(),
        ]);
    }

    public function create(): View
    {
        $user = request()->user();
        abort_unless($user->isAdmin() || ($user->isEmployer() && $user->company_id), 403);

        return view('admin.jobs.form', [
            'job' => new Job(['salary_currency' => 'NPR', 'openings' => 1]),
            'companies' => $user->isAdmin()
                ? Company::orderBy('name')->get()
                : Company::whereKey($user->company_id)->get(),
            'categories' => JobCategory::orderBy('name')->get(),
        ]);
    }

    public function store(JobRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['published_at'] = $this->publishedAt($data['status'], $data['published_at'] ?? null);
        Job::create($data);

        return redirect()->route('admin.jobs.index')->with('status', 'Vacancy created.');
    }

    public function edit(Job $job): View
    {
        $this->authorizeJobManagement($job);
        $user = request()->user();

        return view('admin.jobs.form', [
            'job' => $job,
            'companies' => $user->isAdmin()
                ? Company::orderBy('name')->get()
                : Company::whereKey($user->company_id)->get(),
            'categories' => JobCategory::orderBy('name')->get(),
        ]);
    }

    public function update(JobRequest $request, Job $job): RedirectResponse
    {
        $this->authorizeJobManagement($job);
        $data = $request->validated();
        $data['published_at'] = $this->publishedAt($data['status'], $data['published_at'] ?? $job->published_at);
        $job->update($data);

        return redirect()->route('admin.jobs.index')->with('status', 'Vacancy updated.');
    }

    public function destroy(Job $job): RedirectResponse
    {
        $this->authorizeJobManagement($job);
        if ($job->applications()->exists()) {
            return back()->withErrors(['resource' => 'Delete or reassign this vacancy’s applications before deleting it.']);
        }

        $job->delete();

        return redirect()->route('admin.jobs.index')->with('status', 'Vacancy deleted.');
    }

    private function publishedAt(string $status, mixed $publishedAt): mixed
    {
        if ($status !== 'published') {
            return null;
        }

        return $publishedAt ?: now();
    }

    private function authorizeJobManagement(Job $job): void
    {
        $user = request()->user();
        abort_unless(
            $user->isAdmin() || ($user->isEmployer() && (int) $user->company_id === (int) $job->company_id),
            404,
        );
    }
}
