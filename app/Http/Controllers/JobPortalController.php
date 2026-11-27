<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\BlogPost;
use App\Models\Job;
use App\Models\JobCategory;
use App\Models\LocationImage;
use App\Models\SponsoredAdvertisement;
use App\Models\Training;
use App\Models\WebsiteSetting;
use App\Services\CompanyLogoStorage;
use App\Services\MediaLibraryStorage;
use App\Services\WebsiteLogoStorage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class JobPortalController extends Controller
{
    public function home(): View|RedirectResponse
    {
        if (auth()->user()?->is_admin) {
            return redirect()->route('admin.dashboard');
        }

        $categories = JobCategory::query()
            ->with('media')
            ->withCount(['jobs' => fn (Builder $query) => $this->applyPublicJobConstraints($query)])
            ->orderByDesc('jobs_count')
            ->limit(8)
            ->get();

        $companies = Company::query()
            ->where('is_active', true)
            ->with('media')
            ->with(['jobs' => function (HasMany $query): void {
                $this->applyPublicJobConstraints($query->getQuery());
                $query->select(['id', 'company_id', 'title', 'slug'])
                    ->orderByDesc('published_at');
            }])
            ->withCount(['jobs' => fn (Builder $query) => $this->applyPublicJobConstraints($query)])
            ->orderByDesc('jobs_count')
            ->get();

        $publicJobs = $this->publicJobs();
        $popularLocations = $this->applyPublicJobConstraints(Job::query())
            ->whereNotNull('location')
            ->where('location', '<>', '')
            ->select('location')
            ->selectRaw('COUNT(*) as jobs_count')
            ->groupBy('location')
            ->orderByDesc('jobs_count')
            ->orderBy('location')
            ->limit(6)
            ->get();
        $locationImages = LocationImage::with('media')
            ->get()
            ->keyBy(fn (LocationImage $locationImage): string => mb_strtolower(trim($locationImage->name)));
        $hiringCompanies = Company::query()
            ->where('is_active', true)
            ->whereHas('jobs', fn (Builder $query) => $this->applyPublicJobConstraints($query))
            ->count();

        return view('jobs.home', [
            'categories' => $categories,
            'companies' => $companies,
            'sponsoredAdvertisements' => SponsoredAdvertisement::active()
                ->with('media')
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
                ->groupBy('position'),
            'popularLocations' => $popularLocations,
            'locationImages' => $locationImages,
            'latestJobs' => $this->publicJobs()->orderByDesc('published_at')->latest()->limit(8)->get(),
            'latestBlogPosts' => BlogPost::published()
                ->with('media')
                ->orderByDesc('published_at')
                ->orderByDesc('created_at')
                ->limit(2)
                ->get(),
            'training' => Training::with('media')
                ->where('status', 'published')
                ->whereDate('ends_on', '>=', today())
                ->orderBy('starts_on')
                ->first(),
            'liveJobCount' => (clone $publicJobs)->count(),
            'openPositionCount' => (clone $publicJobs)->sum('openings'),
            'hiringCompanyCount' => $hiringCompanies,
        ]);
    }

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'location' => ['nullable', 'string', 'max:120'],
            'category' => ['nullable', 'string', 'max:191'],
            'employment_types' => ['sometimes', 'array', 'max:'.count(Job::EMPLOYMENT_TYPES)],
            'employment_types.*' => ['string', Rule::in(Job::EMPLOYMENT_TYPES)],
            'workplace_types' => ['sometimes', 'array', 'max:'.count(Job::WORKPLACE_TYPES)],
            'workplace_types.*' => ['string', Rule::in(Job::WORKPLACE_TYPES)],
            'seniority_level' => ['nullable', Rule::in(Job::SENIORITY_LEVELS)],
            'experience_required' => ['nullable', 'string', 'max:191'],
            'locations' => ['sometimes', 'array', 'max:30'],
            'locations.*' => ['string', 'max:191'],
            'salary_min' => ['nullable', 'required_with:salary_max', 'integer', 'min:0', 'max:9999999999', 'multiple_of:1000'],
            'salary_max' => ['nullable', 'required_with:salary_min', 'integer', 'min:0', 'max:9999999999', 'multiple_of:1000', 'gte:salary_min'],
        ]);

        $keyword = trim($filters['q'] ?? '');
        $location = trim($filters['location'] ?? '');
        $employmentTypes = $filters['employment_types'] ?? [];
        $workplaceTypes = $filters['workplace_types'] ?? [];
        $seniorityLevel = $filters['seniority_level'] ?? '';
        $experienceRequired = $filters['experience_required'] ?? '';
        $locations = $filters['locations'] ?? [];
        $salaryMinimum = (int) ($filters['salary_min'] ?? 0);
        $salarySliderMaximum = max(
            500000,
            $salaryMinimum,
            (int) ($filters['salary_max'] ?? 0),
        );
        $salaryMaximum = (int) ($filters['salary_max'] ?? $salarySliderMaximum);
        $salaryActive = isset($filters['salary_min'], $filters['salary_max'])
            && ($salaryMinimum > 0 || $salaryMaximum < $salarySliderMaximum);
        $category = trim($filters['category'] ?? '');
        $listingFilters = [
            'keyword' => $keyword,
            'location' => $location,
            'category' => $category,
            'employment_types' => $employmentTypes,
            'workplace_types' => $workplaceTypes,
            'seniority_level' => $seniorityLevel,
            'experience_required' => $experienceRequired,
            'locations' => $locations,
            'salary_active' => $salaryActive,
            'salary_min' => $salaryMinimum,
            'salary_max' => $salaryMaximum,
            'salary_slider_max' => $salarySliderMaximum,
        ];
        $jobs = $this->applyJobListingFilters($this->publicJobs(), $listingFilters);
        $applyPublicListingFilters = function (Builder $query) use ($listingFilters): void {
            $this->applyPublicJobConstraints($query);
            $this->applyJobListingFilters($query, $listingFilters);
        };

        $categories = JobCategory::query()
            ->with('media')
            ->withCount(['jobs' => fn (Builder $query) => $this->applyPublicJobConstraints($query)])
            ->orderBy('name')
            ->get();
        $locationsList = $this->publicJobs()
            ->whereNotNull('location')
            ->where('location', '<>', '')
            ->select('location')
            ->distinct()
            ->orderBy('location')
            ->pluck('location');
        $experienceOptions = $this->publicJobs()
            ->whereNotNull('experience_required')
            ->where('experience_required', '<>', '')
            ->select('experience_required')
            ->distinct()
            ->orderBy('experience_required')
            ->pluck('experience_required');
        $matchingCompanies = Company::query()
            ->where('is_active', true)
            ->whereHas('jobs', $applyPublicListingFilters)
            ->with('media')
            ->withCount(['jobs' => $applyPublicListingFilters])
            ->with(['jobs' => function (HasMany $query) use ($listingFilters): void {
                $jobQuery = $query->getQuery();
                $this->applyPublicJobConstraints($jobQuery);
                $this->applyJobListingFilters($jobQuery, $listingFilters);
                $query->select(['id', 'company_id', 'title', 'slug'])
                    ->orderByDesc('published_at')
                    ->orderByDesc('id')
                    ->limit(2);
            }])
            ->orderByDesc('jobs_count')
            ->orderBy('name')
            ->limit(12)
            ->get();

        $isFiltered = $keyword !== ''
            || $location !== ''
            || $category !== ''
            || $employmentTypes !== []
            || $workplaceTypes !== []
            || $seniorityLevel !== ''
            || $experienceRequired !== ''
            || $locations !== []
            || $salaryActive;
        $metaTitle = $keyword !== ''
            ? $keyword.' Jobs in Nepal'
            : ($location !== '' ? 'Jobs in '.$location : 'Browse Jobs in Nepal');

        return view('jobs.index', [
            'jobs' => $jobs->orderByDesc('published_at')->latest()->paginate(12)->withQueryString(),
            'categories' => $categories,
            'matchingCompanies' => $matchingCompanies,
            'sponsoredAdvertisements' => SponsoredAdvertisement::active()
                ->with('media')
                ->where('position', 'jobs_title_sidebar')
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
                ->groupBy('position'),
            'filters' => [
                'q' => $keyword,
                'location' => $location,
                'category' => $category,
                'employment_types' => $employmentTypes,
                'workplace_types' => $workplaceTypes,
                'seniority_level' => $seniorityLevel,
                'experience_required' => $experienceRequired,
                'locations' => $locations,
                'salary_min' => $salaryMinimum,
                'salary_max' => $salaryMaximum,
                'salary_active' => $salaryActive,
            ],
            'salarySliderMaximum' => $salarySliderMaximum,
            'locationsList' => $locationsList,
            'experienceOptions' => $experienceOptions,
            'metaTitle' => $metaTitle,
            'metaDescription' => $isFiltered
                ? 'Browse matching job opportunities in Nepal. Refine your search by role, location, category, or salary range.'
                : 'Explore current job vacancies across Nepal by role, company, location, and career category.',
            'robots' => $isFiltered ? 'noindex, follow' : 'index, follow',
            'canonicalUrl' => route('jobs.index'),
        ]);
    }

    public function show(Job $job): View
    {
        $job = $this->publicJobs(includeExpired: true)->whereKey($job->getKey())->firstOrFail();
        DB::table('job_listings')->where('id', $job->getKey())->increment('view_count');
        $job->refresh();
        $deadlineDaysRemaining = $job->application_deadline
            ? (int) today()->diffInDays($job->application_deadline, false)
            : null;
        $plainDescription = trim(strip_tags(Str::markdown(
            $job->description,
            ['html_input' => 'strip', 'allow_unsafe_links' => false],
        )));
        $description = Str::limit($plainDescription, 300);
        $jobSummary = $plainDescription !== ''
            ? Str::limit($plainDescription, 180)
            : 'Explore the '.$job->title.' opportunity at '.$job->company->name.' in '.$job->location.'.';
        $companyLogo = ($job->company->logoMedia() || $job->company->logo_path)
            ? route('companies.logo', ['company' => $job->company->slug])
            : $job->company->logo_url;
        $similarJobs = $this->publicJobs()->where('job_listings.id', '<>', $job->getKey());

        if ($job->job_category_id) {
            $similarJobs
                ->where(fn (Builder $query) => $query
                    ->where('job_category_id', $job->job_category_id)
                    ->orWhere('location', $job->location))
                ->orderByRaw('CASE WHEN job_category_id = ? THEN 0 ELSE 1 END', [$job->job_category_id]);
        } else {
            $similarJobs->where('location', $job->location);
        }

        $user = auth()->user();
        $isSaved = $user?->account_type === 'candidate'
            && ! $user->is_admin
            && $job->savedBy()->whereKey($user->getKey())->exists();

        $jobSchema = [
            '@context' => 'https://schema.org',
            '@type' => 'JobPosting',
            'title' => $job->title,
            'description' => $description,
            'datePosted' => ($job->published_at ?? $job->created_at)->toAtomString(),
            'employmentType' => $this->schemaEmploymentType($job->employment_type),
            'hiringOrganization' => array_filter([
                '@type' => 'Organization',
                'name' => $job->company->name,
                'sameAs' => $job->company->website,
                'logo' => $companyLogo,
            ]),
            'jobLocation' => [
                '@type' => 'Place',
                'address' => [
                    '@type' => 'PostalAddress',
                    'addressLocality' => $job->location,
                    'addressCountry' => 'NP',
                ],
            ],
            'url' => route('jobs.show', ['job' => $job->slug]),
        ];

        if ($job->application_deadline) {
            $jobSchema['validThrough'] = $job->application_deadline->endOfDay()->toAtomString();
        }

        if ($job->workplace_type === 'remote') {
            $jobSchema['jobLocationType'] = 'TELECOMMUTE';
        }

        return view('jobs.show', [
            'job' => $job,
            'metaTitle' => $job->title.' in '.$job->location,
            'metaDescription' => $description,
            'canonicalUrl' => route('jobs.show', ['job' => $job->slug]),
            'jobSchema' => $jobSchema,
            'jobSummary' => $jobSummary,
            'similarJobs' => $similarJobs->orderByDesc('published_at')->latest()->limit(4)->get(),
            'isSaved' => $isSaved,
            'deadlineDaysRemaining' => $deadlineDaysRemaining,
            'robots' => $deadlineDaysRemaining !== null && $deadlineDaysRemaining < 0
                ? 'noindex, follow'
                : 'index, follow',
        ]);
    }

    public function companies(Request $request): View
    {
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:120']]);
        $query = Company::query()
            ->where('is_active', true)
            ->withCount(['jobs' => fn (Builder $jobs) => $this->applyPublicJobConstraints($jobs)])
            ->orderBy('name');

        if (($keyword = trim($filters['q'] ?? '')) !== '') {
            $query->where('name', 'like', '%'.$keyword.'%');
        }

        return view('companies.index', [
            'companies' => $query->paginate(18)->withQueryString(),
            'keyword' => $keyword ?? '',
            'metaTitle' => 'Companies Hiring in Nepal',
            'metaDescription' => 'Discover employers and explore their current job opportunities in Nepal.',
            'robots' => isset($keyword) && $keyword !== '' ? 'noindex, follow' : 'index, follow',
            'canonicalUrl' => route('companies.index'),
        ]);
    }

    public function company(Company $company): View
    {
        abort_unless($company->is_active, 404);

        $jobs = $this->publicJobs()->where('company_id', $company->id)
            ->orderByDesc('published_at')
            ->latest()
            ->paginate(12);

        return view('companies.show', [
            'company' => $company,
            'jobs' => $jobs,
            'metaTitle' => $company->name.' Jobs and Company Profile',
            'metaDescription' => Str::limit(
                trim(strip_tags($company->description ?: 'Explore current job openings at '.$company->name.'.')),
                300,
            ),
            'canonicalUrl' => route('companies.show', ['company' => $company->slug]),
        ]);
    }

    public function companyLogo(
        Company $company,
        CompanyLogoStorage $logos,
        MediaLibraryStorage $mediaStorage,
    ): StreamedResponse {
        abort_unless($company->is_active, 404);

        if ($media = $company->logoMedia()) {
            return $mediaStorage->preview($media, true);
        }

        abort_unless($company->logo_path && $company->logo_original_name, 404);

        return $logos->preview($company->logo_path, $company->logo_original_name);
    }

    public function categoryImage(JobCategory $jobCategory, MediaLibraryStorage $mediaStorage): StreamedResponse
    {
        $image = $jobCategory->imageMedia();
        abort_unless($image, 404);

        return $mediaStorage->preview($image, true);
    }

    public function locationImage(LocationImage $locationImage, MediaLibraryStorage $mediaStorage): StreamedResponse
    {
        $image = $locationImage->imageMedia();
        abort_unless($image, 404);

        return $mediaStorage->preview($image, true);
    }

    public function sponsoredAdvertisementImage(
        SponsoredAdvertisement $sponsoredAdvertisement,
        MediaLibraryStorage $mediaStorage,
    ): StreamedResponse {
        $image = $sponsoredAdvertisement->imageMedia();
        abort_unless($image, 404);

        return $mediaStorage->preview($image, true);
    }

    public function websiteLogo(WebsiteLogoStorage $logos, MediaLibraryStorage $mediaStorage): StreamedResponse
    {
        $settings = WebsiteSetting::current();
        if ($media = $settings->logoMedia()) {
            return $mediaStorage->preview($media, true);
        }

        abort_unless($settings->logo_path && $settings->logo_original_name, 404);

        return $logos->preview($settings->logo_path, $settings->logo_original_name, true);
    }

    public function footerLogo(): BinaryFileResponse
    {
        $logoPath = storage_path('img/sajilo_rojgar_white_logo.png');
        abort_unless(is_file($logoPath), 404);

        return response()->file($logoPath, [
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }

    public function favicon(): BinaryFileResponse
    {
        $faviconPath = storage_path('img/sajilo_rojgaar_favicon.png');
        abort_unless(is_file($faviconPath), 404);

        return response()->file($faviconPath, [
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }

    public function sitemap(): Response
    {
        $urls = collect([
            ['loc' => route('home'), 'lastmod' => now()->toAtomString()],
            ['loc' => route('blogs.index'), 'lastmod' => now()->toAtomString()],
            ['loc' => route('jobs.index'), 'lastmod' => now()->toAtomString()],
            ['loc' => route('companies.index'), 'lastmod' => now()->toAtomString()],
            ['loc' => route('trainings.index'), 'lastmod' => now()->toAtomString()],
        ]);

        Job::query()->where(fn (Builder $query) => $this->applyPublicJobConstraints($query))
            ->limit(50000)
            ->get(['slug', 'updated_at'])
            ->each(fn (Job $job) => $urls->push([
                'loc' => route('jobs.show', ['job' => $job->slug]),
                'lastmod' => $job->updated_at->toAtomString(),
            ]));

        Company::query()->where('is_active', true)->limit(50000)->get(['slug', 'updated_at'])
            ->each(fn (Company $company) => $urls->push([
                'loc' => route('companies.show', ['company' => $company->slug]),
                'lastmod' => $company->updated_at->toAtomString(),
            ]));

        Training::query()->where('status', 'published')->limit(50000)->get(['slug', 'updated_at'])
            ->each(fn (Training $training) => $urls->push([
                'loc' => route('trainings.show', $training),
                'lastmod' => $training->updated_at->toAtomString(),
            ]));

        BlogPost::published()->limit(50000)->get(['slug', 'updated_at'])
            ->each(fn (BlogPost $blogPost) => $urls->push([
                'loc' => route('blogs.show', $blogPost),
                'lastmod' => $blogPost->updated_at->toAtomString(),
            ]));

        return response()->view('seo.sitemap', ['urls' => $urls])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    public function robots(): Response
    {
        return response(
            "User-agent: *\nAllow: /\nDisallow: /admin/\nSitemap: ".route('sitemap')."\n",
            200,
            ['Content-Type' => 'text/plain; charset=UTF-8'],
        );
    }

    private function publicJobs(bool $includeExpired = false): Builder
    {
        return $this->applyPublicJobConstraints(
            Job::query()->with(['company.media', 'category']),
            $includeExpired,
        );
    }

    private function applyPublicJobConstraints(Builder $query, bool $includeExpired = false): Builder
    {
        $query->where('status', 'published');

        if (! $includeExpired) {
            $query->where(fn (Builder $dates) => $dates->whereNull('application_deadline')
                ->orWhereDate('application_deadline', '>=', today()));
        }

        return $query->where(fn (Builder $published) => $published->whereNull('published_at')
                ->orWhere('published_at', '<=', now()))
            ->whereHas('company', fn (Builder $company) => $company->where('is_active', true));
    }

    private function applyJobListingFilters(Builder $query, array $filters): Builder
    {
        if ($filters['keyword'] !== '') {
            $term = '%'.$filters['keyword'].'%';
            $query->where(function (Builder $matching) use ($term): void {
                $matching->where('title', 'like', $term)
                    ->orWhere('description', 'like', $term)
                    ->orWhereHas('company', fn (Builder $company) => $company->where('name', 'like', $term));
            });
        }

        if ($filters['location'] !== '') {
            $query->where('location', 'like', '%'.$filters['location'].'%');
        }

        if ($filters['category'] !== '') {
            $query->whereHas('category', fn (Builder $category) => $category->where('slug', $filters['category']));
        }

        if ($filters['employment_types'] !== []) {
            $query->whereIn('employment_type', $filters['employment_types']);
        }

        if ($filters['workplace_types'] !== []) {
            $query->whereIn('workplace_type', $filters['workplace_types']);
        }

        if ($filters['seniority_level'] !== '') {
            $query->where('seniority_level', $filters['seniority_level']);
        }

        if ($filters['experience_required'] !== '') {
            $query->where('experience_required', $filters['experience_required']);
        }

        if ($filters['locations'] !== []) {
            $query->whereIn('location', $filters['locations']);
        }

        if ($filters['salary_active']) {
            $query->where('salary_currency', 'NPR')
                ->where('salary_period', 'monthly')
                ->where(fn (Builder $salary) => $salary->whereNotNull('salary_min')->orWhereNotNull('salary_max'))
                ->where(fn (Builder $salary) => $salary->whereNull('salary_max')->orWhere('salary_max', '>=', $filters['salary_min']));

            if ($filters['salary_max'] < $filters['salary_slider_max']) {
                $query->where(fn (Builder $salary) => $salary->whereNull('salary_min')->orWhere('salary_min', '<=', $filters['salary_max']));
            }
        }

        return $query;
    }

    private function schemaEmploymentType(string $type): string
    {
        return match ($type) {
            'full_time' => 'FULL_TIME',
            'part_time' => 'PART_TIME',
            'contract' => 'CONTRACTOR',
            'internship' => 'INTERN',
            'temporary' => 'TEMPORARY',
            default => 'OTHER',
        };
    }
}
