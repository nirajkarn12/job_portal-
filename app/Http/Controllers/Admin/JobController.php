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
        $tableData = $table->paginate(
            $request,
            Job::with(['company', 'category']),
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

        return view('admin.jobs.index', [
            ...$tableData,
            'headers' => JobGrid::headers(),
            'routeName' => 'admin.jobs',
        ]);
    }

    public function show(Job $job): View
    {
        $job->load(['company', 'category']);

        return view('admin.partials.resource-show', [
            'record' => $job,
            'headers' => JobGrid::headers(),
            'routeName' => 'admin.jobs',
            'resourceTitle' => 'Vacancy',
        ]);
    }

    public function create(): View
    {
        return view('admin.jobs.form', [
            'job' => new Job(['salary_currency' => 'NPR', 'openings' => 1]),
            'companies' => Company::orderBy('name')->get(),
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
        return view('admin.jobs.form', [
            'job' => $job,
            'companies' => Company::orderBy('name')->get(),
            'categories' => JobCategory::orderBy('name')->get(),
        ]);
    }

    public function update(JobRequest $request, Job $job): RedirectResponse
    {
        $data = $request->validated();
        $data['published_at'] = $this->publishedAt($data['status'], $data['published_at'] ?? $job->published_at);
        $job->update($data);

        return redirect()->route('admin.jobs.index')->with('status', 'Vacancy updated.');
    }

    public function destroy(Job $job): RedirectResponse
    {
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
}
