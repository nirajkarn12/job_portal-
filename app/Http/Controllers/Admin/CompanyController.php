<?php

namespace App\Http\Controllers\Admin;

use App\Grids\CompanyGrid;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CompanyRequest;
use App\Models\Company;
use App\Services\CompanyLogoStorage;
use App\Services\MediaLibraryStorage;
use App\Support\AdminTable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CompanyController extends Controller
{
    public function index(Request $request, AdminTable $table): View
    {
        $tableData = $table->paginate(
            $request,
            Company::withCount('jobs'),
            ['name', 'industry', 'location', 'email'],
            [
                'is_active' => [
                    'label' => 'Status',
                    'options' => ['1' => 'Active', '0' => 'Inactive'],
                ],
            ],
            ['name' => 'Company', 'industry' => 'Industry', 'location' => 'Location', 'jobs_count' => 'Vacancies'],
            'name',
            'asc',
        );

        return view('admin.companies.index', [
            ...$tableData,
            'headers' => CompanyGrid::headers(),
            'routeName' => 'admin.companies',
        ]);
    }

    public function show(Company $company): View
    {
        $company->loadCount('jobs');

        return view('admin.partials.resource-show', [
            'record' => $company,
            'headers' => CompanyGrid::headers(),
            'routeName' => 'admin.companies',
            'resourceTitle' => 'Company profile',
        ]);
    }

    public function create(MediaLibraryStorage $media): View
    {
        return view('admin.companies.form', [
            'company' => new Company,
            'mediaItems' => $media->publicImages(),
        ]);
    }

    public function store(CompanyRequest $request, MediaLibraryStorage $media): RedirectResponse
    {
        $data = $request->safe()->except(['logo_file', 'remove_logo', 'logo_media_id']);
        $company = Company::create($data);

        if ($file = $request->file('logo_file')) {
            $media->store($company, $file, 'company_logo', 'public');
        } elseif ($request->filled('logo_media_id')) {
            $media->copyLibraryImage(Media::findOrFail($request->integer('logo_media_id')), $company, 'company_logo');
        }

        return redirect()->route('admin.companies.index')->with('status', 'Company created.');
    }

    public function edit(Company $company, MediaLibraryStorage $media): View
    {
        return view('admin.companies.form', [
            'company' => $company,
            'mediaItems' => $media->publicImages(),
        ]);
    }

    public function update(
        CompanyRequest $request,
        Company $company,
        CompanyLogoStorage $logos,
        MediaLibraryStorage $media,
    ): RedirectResponse {
        $data = $request->safe()->except(['logo_file', 'remove_logo', 'logo_media_id']);
        $oldLogoPath = $company->logo_path;
        $company->update($data);

        if ($file = $request->file('logo_file')) {
            $media->store($company, $file, 'company_logo', 'public');
            $company->forceFill(['logo_path' => null, 'logo_original_name' => null])->save();
        } elseif ($request->filled('logo_media_id')) {
            $media->copyLibraryImage(Media::findOrFail($request->integer('logo_media_id')), $company, 'company_logo');
            $company->forceFill(['logo_path' => null, 'logo_original_name' => null])->save();
        } elseif ($request->boolean('remove_logo')) {
            $media->clear($company, 'company_logo');
            $company->forceFill(['logo_path' => null, 'logo_original_name' => null])->save();
        }

        if ($oldLogoPath && ($request->hasFile('logo_file') || $request->filled('logo_media_id') || $request->boolean('remove_logo'))) {
            $logos->delete($oldLogoPath);
        }

        return redirect()->route('admin.companies.index')->with('status', 'Company updated.');
    }

    public function destroy(
        Company $company,
        CompanyLogoStorage $logos,
        MediaLibraryStorage $media,
    ): RedirectResponse {
        if ($company->jobs()->exists()) {
            return back()->withErrors(['resource' => 'Reassign or remove this company’s vacancies before deleting it.']);
        }

        $logoPath = $company->logo_path;
        $media->clear($company, 'company_logo');
        $company->delete();
        $logos->delete($logoPath);

        return redirect()->route('admin.companies.index')->with('status', 'Company deleted.');
    }

    public function logo(Company $company, CompanyLogoStorage $logos, MediaLibraryStorage $mediaStorage): StreamedResponse
    {
        $media = $company->logoMedia();
        if ($media) {
            return $mediaStorage->preview($media);
        }

        abort_unless($company->logo_path && $company->logo_original_name, 404);

        return $logos->preview($company->logo_path, $company->logo_original_name);
    }
}
