<?php

namespace App\Http\Controllers\Admin;

use App\Grids\JobCategoryGrid;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\JobCategoryRequest;
use App\Models\JobCategory;
use App\Services\MediaLibraryStorage;
use App\Support\AdminTable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class JobCategoryController extends Controller
{
    public function index(Request $request, AdminTable $table): View
    {
        $tableData = $table->paginate(
            $request,
            JobCategory::with('media')->withCount('jobs'),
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
        $jobCategory->load(['media'])->loadCount('jobs');

        return view('admin.partials.resource-show', [
            'record' => $jobCategory,
            'headers' => JobCategoryGrid::headers(),
            'routeName' => 'admin.job-categories',
            'resourceTitle' => 'Job category',
        ]);
    }

    public function create(MediaLibraryStorage $media): View
    {
        return view('admin.job-categories.form', [
            'category' => new JobCategory,
            'mediaItems' => $media->publicImages(),
        ]);
    }

    public function store(JobCategoryRequest $request, MediaLibraryStorage $media): RedirectResponse
    {
        $category = JobCategory::create($request->safe()->except(['image_file', 'image_media_id', 'remove_image']));
        $this->saveImage($request, $category, $media);

        return redirect()->route('admin.job-categories.index')->with('status', 'Category created.');
    }

    public function edit(JobCategory $jobCategory, MediaLibraryStorage $media): View
    {
        return view('admin.job-categories.form', [
            'category' => $jobCategory,
            'mediaItems' => $media->publicImages(),
        ]);
    }

    public function update(
        JobCategoryRequest $request,
        JobCategory $jobCategory,
        MediaLibraryStorage $media,
    ): RedirectResponse
    {
        $jobCategory->update($request->safe()->except(['image_file', 'image_media_id', 'remove_image']));
        $this->saveImage($request, $jobCategory, $media);

        return redirect()->route('admin.job-categories.index')->with('status', 'Category updated.');
    }

    public function destroy(JobCategory $jobCategory, MediaLibraryStorage $media): RedirectResponse
    {
        if ($jobCategory->jobs()->exists()) {
            return back()->withErrors(['resource' => 'Remove this category from its vacancies before deleting it.']);
        }

        $media->clear($jobCategory, 'category_image');
        $jobCategory->delete();

        return redirect()->route('admin.job-categories.index')->with('status', 'Category deleted.');
    }

    private function saveImage(
        JobCategoryRequest $request,
        JobCategory $category,
        MediaLibraryStorage $media,
    ): void {
        if ($file = $request->file('image_file')) {
            $media->store($category, $file, 'category_image', 'public');
        } elseif ($request->filled('image_media_id')) {
            $media->copyLibraryImage(Media::findOrFail($request->integer('image_media_id')), $category, 'category_image');
        } elseif ($request->boolean('remove_image')) {
            $media->clear($category, 'category_image');
        }
    }
}
