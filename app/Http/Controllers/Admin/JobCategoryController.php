<?php

namespace App\Http\Controllers\Admin;

use App\Grids\JobCategoryGrid;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\JobCategoryRequest;
use App\Models\JobCategory;
use App\Support\AdminTable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class JobCategoryController extends Controller
{
    public function index(Request $request, AdminTable $table): View
    {
        $tableData = $table->paginate(
            $request,
            JobCategory::withCount('jobs'),
            ['name', 'slug'],
            [],
            ['name' => 'Category', 'slug' => 'Slug', 'jobs_count' => 'Vacancies'],
            'name',
            'asc',
        );

        return view('admin.job-categories.index', [
            ...$tableData,
            'headers' => JobCategoryGrid::headers(),
            'routeName' => 'admin.job-categories',
        ]);
    }

    public function show(JobCategory $jobCategory): View
    {
        $jobCategory->loadCount('jobs');

        return view('admin.partials.resource-show', [
            'record' => $jobCategory,
            'headers' => JobCategoryGrid::headers(),
            'routeName' => 'admin.job-categories',
            'resourceTitle' => 'Job category',
        ]);
    }

    public function create(): View
    {
        return view('admin.job-categories.form', ['category' => new JobCategory]);
    }

    public function store(JobCategoryRequest $request): RedirectResponse
    {
        JobCategory::create($request->validated());

        return redirect()->route('admin.job-categories.index')->with('status', 'Category created.');
    }

    public function edit(JobCategory $jobCategory): View
    {
        return view('admin.job-categories.form', ['category' => $jobCategory]);
    }

    public function update(JobCategoryRequest $request, JobCategory $jobCategory): RedirectResponse
    {
        $jobCategory->update($request->validated());

        return redirect()->route('admin.job-categories.index')->with('status', 'Category updated.');
    }

    public function destroy(JobCategory $jobCategory): RedirectResponse
    {
        if ($jobCategory->jobs()->exists()) {
            return back()->withErrors(['resource' => 'Remove this category from its vacancies before deleting it.']);
        }

        $jobCategory->delete();

        return redirect()->route('admin.job-categories.index')->with('status', 'Category deleted.');
    }
}
