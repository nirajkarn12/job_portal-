<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\BlogPost;
use App\Models\Job;
use App\Models\JobCategory;
use App\Models\Training;
use App\Models\WebsiteSetting;
use App\Services\CompanyLogoStorage;
use App\Services\MediaLibraryStorage;
use App\Services\WebsiteLogoStorage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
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
            ->withCount(['jobs' => fn (Builder $query) => $this->applyPublicJobConstraints($query)])
            ->orderByDesc('jobs_count')
            ->limit(8)
            ->get();

        $companies = Company::query()
            ->where('is_active', true)
            ->whereHas('jobs', fn (Builder $query) => $this->applyPublicJobConstraints($query))
            ->with('media')
            ->withCount(['jobs' => fn (Builder $query) => $this->applyPublicJobConstraints($query)])
            ->orderByDesc('jobs_count')
            ->limit(8)
            ->get();

        $publicJobs = $this->publicJobs();
        $hiringCompanies = Company::query()
            ->where('is_active', true)
            ->whereHas('jobs', fn (Builder $query) => $this->applyPublicJobConstraints($query))
            ->count();

        return view('jobs.home', [
            'categories' => $categories,
            'companies' => $companies,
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
        ]);

        $jobs = $this->publicJobs();
        $keyword = trim($filters['q'] ?? '');
        $location = trim($filters['location'] ?? '');

        if ($keyword !== '') {
            $term = '%'.$keyword.'%';
            $jobs->where(function (Builder $query) use ($term): void {
                $query->where('title', 'like', $term)
                    ->orWhere('description', 'like', $term)
                    ->orWhereHas('company', fn (Builder $company) => $company->where('name', 'like', $term));
            });
        }

        if ($location !== '') {
            $jobs->where('location', 'like', '%'.$location.'%');
        }

        $category = trim($filters['category'] ?? '');
        if ($category !== '') {
            $jobs->whereHas('category', fn (Builder $query) => $query->where('slug', $category));
        }

        $categories = JobCategory::query()
            ->withCount(['jobs' => fn (Builder $query) => $this->applyPublicJobConstraints($query)])
            ->orderBy('name')
            ->get();

        $isFiltered = $keyword !== '' || $location !== '' || $category !== '';
        $metaTitle = $keyword !== ''
            ? $keyword.' Jobs in Nepal'
            : ($location !== '' ? 'Jobs in '.$location : 'Browse Jobs in Nepal');

        return view('jobs.index', [
            'jobs' => $jobs->orderByDesc('published_at')->latest()->paginate(12)->withQueryString(),
            'categories' => $categories,
            'filters' => ['q' => $keyword, 'location' => $location, 'category' => $category],
            'metaTitle' => $metaTitle,
            'metaDescription' => $isFiltered
                ? 'Browse matching job opportunities in Nepal. Refine your search by role, location, or category.'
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
            Job::query()->with(['company', 'category']),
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
