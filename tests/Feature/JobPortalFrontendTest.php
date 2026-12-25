<?php

namespace Tests\Feature;

use App\Models\BlogPost;
use App\Models\Company;
use App\Models\Job;
use App\Models\JobCategory;
use App\Models\Trainer;
use App\Models\Training;
use App\Models\User;
use App\Models\WebsiteSetting;
use App\Services\MediaLibraryStorage;
use Database\Seeders\DemoPortalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class JobPortalFrontendTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake('media');
        $this->actingAs(User::factory()->create(['is_admin' => true]));
    }

    public function test_admin_can_open_the_public_website_from_the_panel(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Find work that moves');
    }

    public function test_guest_homepage_and_search_are_server_rendered_from_published_database_records(): void
    {
        $company = $this->company('Everest Software');
        app(MediaLibraryStorage::class)->store(
            $company,
            UploadedFile::fake()->image('employer-logo.png'),
            'company_logo',
            'public',
        );
        $category = JobCategory::create(['name' => 'Engineering', 'slug' => 'engineering']);
        $job = $this->job($company, $category, [
            'title' => 'Senior Software Engineer',
            'slug' => 'senior-software-engineer',
            'description' => 'Build dependable web applications.',
        ]);
        $this->job($company, $category, [
            'title' => 'Expired Engineer',
            'slug' => 'expired-engineer',
            'application_deadline' => now()->subDay()->toDateString(),
        ]);
        $this->job($company, $category, [
            'title' => 'Draft Designer',
            'slug' => 'draft-designer',
            'status' => 'draft',
        ]);

        auth()->logout();

        $response = $this->get('/');
        $response->assertOk()
            ->assertSee('Find work that moves')
            ->assertSee('data-public-nav-toggle', false)
            ->assertDontSee('<summary class="public-nav-link">Explore', false)
            ->assertSee('<summary class="public-nav-link">Trainings', false)
            ->assertSee('<summary class="public-nav-link">Blog', false)
            ->assertSee(route('trainings.index'))
            ->assertSee($job->title)
            ->assertSee($company->name)
            ->assertSee(route('companies.logo', ['company' => $company->slug]))
            ->assertSee('class="job-result-logo"', false)
            ->assertDontSee('Build dependable web applications.')
            ->assertDontSee('EXPLORE BY FIELD')
            ->assertDontSee('Browse popular categories')
            ->assertDontSee('EXPLORE BY LOCATION')
            ->assertDontSee('Find jobs near you')
            ->assertSee('role="tablist"', false)
            ->assertSee('Individual Jobs')
            ->assertSee('Jobs By Company')
            ->assertSee('Jobs By Industry')
            ->assertSee('Jobs By Location')
            ->assertSee('data-home-browse-panel="ByIndustry"', false)
            ->assertSee('data-home-browse-panel="ByLocation"', false)
            ->assertSee('class="home-browse-job-card"', false)
            ->assertSee('class="home-browse-job-arrow"', false)
            ->assertSee(route('account.register', ['type' => 'candidate']))
            ->assertSee(route('account.register', ['type' => 'employer']))
            ->assertSee('Jobseeker')
            ->assertSee('Employer')
            ->assertSee('Job seeker account')
            ->assertSee('Employer account')
            ->assertSee('Sign in to apply for Senior Software Engineer', false)
            ->assertSee('Sign in to save Senior Software Engineer', false)
            ->assertSee('Find your next opportunity')
            ->assertSee('Meet your next great hire')
            ->assertSee('meta name="description"', false)
            ->assertSee('rel="canonical"', false)
            ->assertDontSee('Expired Engineer')
            ->assertDontSee('Draft Designer');
        $this->assertSame(2, substr_count($response->getContent(), 'class="public-nav-account-icon"'));

        $this->get('/?tab=ByIndustry')
            ->assertOk()
            ->assertSee('data-home-browse-tab="ByIndustry" aria-controls="home-browse-panel-industry" aria-selected="true"', false)
            ->assertSee('data-home-browse-panel="ByIndustry" tabindex="0"', false);

        $this->get(route('companies.logo', ['company' => $company->slug]))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');

        $this->get(route('jobs.index', ['q' => 'Software', 'location' => 'Kathmandu']))
            ->assertOk()
            ->assertSee('data-jobs-filter', false)
            ->assertSee($job->title)
            ->assertSee('noindex, follow', false)
            ->assertDontSee('Expired Engineer');

        $this->get(route('jobs.index', ['category' => $category->slug]))
            ->assertOk()
            ->assertSee($job->title)
            ->assertSee('class="job-result-logo"', false)
            ->assertSee(route('companies.logo', ['company' => $company->slug]));
    }

    public function test_company_directory_hides_companies_without_open_public_jobs(): void
    {
        $category = JobCategory::create(['name' => 'Company Directory Jobs', 'slug' => 'company-directory-jobs']);
        $hiringCompany = $this->company('Hiring Directory Company');
        $this->job($hiringCompany, $category, [
            'title' => 'Open Directory Role',
            'slug' => 'open-directory-role',
        ]);

        $this->company('No Vacancy Directory Company');

        $expiredCompany = $this->company('Expired Vacancy Directory Company');
        $this->job($expiredCompany, $category, [
            'title' => 'Expired Directory Role',
            'slug' => 'expired-directory-role',
            'application_deadline' => today()->subDay()->toDateString(),
        ]);

        $draftCompany = $this->company('Draft Vacancy Directory Company');
        $this->job($draftCompany, $category, [
            'title' => 'Draft Directory Role',
            'slug' => 'draft-directory-role',
            'status' => 'draft',
        ]);

        auth()->logout();

        $this->get(route('companies.index'))
            ->assertOk()
            ->assertSee($hiringCompany->name)
            ->assertSee('1 open role')
            ->assertDontSee('No Vacancy Directory Company')
            ->assertDontSee('Expired Vacancy Directory Company')
            ->assertDontSee('Draft Vacancy Directory Company');
    }

    public function test_job_index_filters_by_monthly_npr_salary_range(): void
    {
        $company = $this->company('Salary Range Employer');
        $category = JobCategory::create(['name' => 'Salary Jobs', 'slug' => 'salary-jobs']);
        $matchingJob = $this->job($company, $category, [
            'title' => 'Matching Monthly Salary',
            'slug' => 'matching-monthly-salary',
            'salary_min' => 50000,
            'salary_max' => 100000,
            'salary_period' => 'monthly',
        ]);
        $belowRangeJob = $this->job($company, $category, [
            'title' => 'Below Salary Range',
            'slug' => 'below-salary-range',
            'salary_min' => 10000,
            'salary_max' => 30000,
            'salary_period' => 'monthly',
        ]);
        $aboveRangeJob = $this->job($company, $category, [
            'title' => 'Above Salary Range',
            'slug' => 'above-salary-range',
            'salary_min' => 200000,
            'salary_max' => 250000,
            'salary_period' => 'monthly',
        ]);
        $highSalaryJob = $this->job($company, $category, [
            'title' => 'Five Lakh Plus Salary',
            'slug' => 'five-lakh-plus-salary',
            'salary_min' => 600000,
            'salary_max' => 800000,
            'salary_period' => 'monthly',
        ]);
        $yearlyJob = $this->job($company, $category, [
            'title' => 'Yearly Salary Job',
            'slug' => 'yearly-salary-job',
            'salary_min' => 50000,
            'salary_max' => 100000,
            'salary_period' => 'yearly',
        ]);
        $foreignCurrencyJob = $this->job($company, $category, [
            'title' => 'Foreign Currency Job',
            'slug' => 'foreign-currency-job',
            'salary_min' => 50000,
            'salary_max' => 100000,
            'salary_period' => 'monthly',
            'salary_currency' => 'USD',
        ]);
        $salaryUndisclosedJob = $this->job($company, $category, [
            'title' => 'Salary Undisclosed Job',
            'slug' => 'salary-undisclosed-job',
        ]);
        auth()->logout();

        $this->get(route('jobs.index'))
            ->assertOk()
            ->assertSee($salaryUndisclosedJob->title)
            ->assertSee('data-salary-filter', false)
            ->assertSee('Enter range (monthly NPR; maximum includes higher salaries)');

        $this->get(route('jobs.index', ['salary_min' => 40000, 'salary_max' => 120000]))
            ->assertOk()
            ->assertSee($matchingJob->title)
            ->assertDontSee($belowRangeJob->title)
            ->assertDontSee($aboveRangeJob->title)
            ->assertDontSee($yearlyJob->title)
            ->assertDontSee($foreignCurrencyJob->title)
            ->assertDontSee($salaryUndisclosedJob->title)
            ->assertSee('value="40000"', false)
            ->assertSee('value="120000"', false)
            ->assertSee('NRs. 500,000+')
            ->assertSee('Clear salary filter')
            ->assertSee('Companies and their open jobs')
            ->assertSee('Salary Range Employer')
            ->assertSee('1 job');

        $this->get(route('jobs.index', ['salary_min' => 50000, 'salary_max' => 500000]))
            ->assertOk()
            ->assertSee($highSalaryJob->title)
            ->assertSee($aboveRangeJob->title);

        $this->get(route('jobs.index', ['salary_min' => 100000, 'salary_max' => 50000]))
            ->assertSessionHasErrors('salary_max');
    }

    public function test_job_index_can_combine_supported_sidebar_filters(): void
    {
        $company = $this->company('Sidebar Filter Employer');
        $category = JobCategory::create(['name' => 'Sidebar Jobs', 'slug' => 'sidebar-jobs']);
        $matchingJob = $this->job($company, $category, [
            'title' => 'Matching Sidebar Vacancy',
            'slug' => 'matching-sidebar-vacancy',
            'employment_type' => 'full_time',
            'workplace_type' => 'hybrid',
            'location' => 'Kathmandu',
            'seniority_level' => 'mid_level',
            'experience_required' => '2 years',
        ]);
        $wrongEmploymentJob = $this->job($company, $category, [
            'title' => 'Part Time Sidebar Vacancy',
            'slug' => 'part-time-sidebar-vacancy',
            'employment_type' => 'part_time',
            'workplace_type' => 'hybrid',
            'location' => 'Kathmandu',
            'seniority_level' => 'mid_level',
            'experience_required' => '2 years',
        ]);
        $wrongWorkplaceJob = $this->job($company, $category, [
            'title' => 'Onsite Sidebar Vacancy',
            'slug' => 'onsite-sidebar-vacancy',
            'employment_type' => 'full_time',
            'workplace_type' => 'onsite',
            'location' => 'Kathmandu',
            'seniority_level' => 'mid_level',
            'experience_required' => '2 years',
        ]);
        auth()->logout();

        $this->get(route('jobs.index', [
            'employment_types' => ['full_time'],
            'workplace_types' => ['hybrid'],
            'seniority_level' => 'mid_level',
            'experience_required' => '2 years',
            'locations' => ['Kathmandu'],
        ]))
            ->assertOk()
            ->assertSee($matchingJob->title)
            ->assertDontSee($wrongEmploymentJob->title)
            ->assertDontSee($wrongWorkplaceJob->title)
            ->assertSee('Employment type')
            ->assertSee('Location type')
            ->assertSee('Experience required');
    }

    public function test_job_index_groups_companies_by_matching_category_openings(): void
    {
        $company = $this->company('Category Match Employer');
        $otherCompany = $this->company('Other Category Employer');
        $category = JobCategory::create(['name' => 'Matching Category', 'slug' => 'matching-category']);
        $otherCategory = JobCategory::create(['name' => 'Other Category', 'slug' => 'other-category']);

        foreach (range(1, 3) as $index) {
            $this->job($company, $category, [
                'title' => 'Matching Category Role '.$index,
                'slug' => 'matching-category-role-'.$index,
            ]);
        }
        $this->job($company, $otherCategory, [
            'title' => 'Unmatched Role At Same Company',
            'slug' => 'unmatched-role-at-same-company',
        ]);
        $this->job($otherCompany, $otherCategory, [
            'title' => 'Unmatched Employer Role',
            'slug' => 'unmatched-employer-role',
        ]);

        auth()->logout();
        $response = $this->get(route('jobs.index', ['category' => $category->slug]))
            ->assertOk()
            ->assertSee('Companies and their open jobs')
            ->assertSee('Category Match Employer')
            ->assertSee('3 jobs')
            ->assertSee('+ 1 more openings')
            ->assertSee('Matching Category Role 1')
            ->assertSee('Matching Category Role 2')
            ->assertDontSee('Unmatched Role At Same Company')
            ->assertDontSee('Other Category Employer');

        $this->assertSame(1, substr_count($response->getContent(), 'class="home-company-card"'));
    }

    public function test_navigation_shows_training_links_and_blog_thumbnails(): void
    {
        $trainer = Trainer::create([
            'name' => 'Navigation Trainer',
            'slug' => 'navigation-trainer',
            'role' => 'Trainer',
            'is_active' => true,
        ]);
        $training = Training::create([
            'trainer_id' => $trainer->id,
            'title' => 'Navigation Skills Training',
            'slug' => 'navigation-skills-training',
            'starts_on' => today()->addDays(2),
            'ends_on' => today()->addDays(3),
            'session_count' => 1,
            'timing' => '10 AM',
            'venue' => 'Online',
            'duration_hours' => 2,
            'status' => 'published',
        ]);
        app(MediaLibraryStorage::class)->store(
            $training,
            UploadedFile::fake()->image('navigation-training-banner.png'),
            'training_banner',
            'public',
        );
        $blogPost = BlogPost::create([
            'title' => 'Navigation Career Advice',
            'slug' => 'navigation-career-advice',
            'body_markdown' => 'Useful career advice.',
            'status' => 'published',
            'published_at' => now(),
        ]);
        app(MediaLibraryStorage::class)->store(
            $blogPost,
            UploadedFile::fake()->image('navigation-blog-banner.png'),
            'blog_banner',
            'public',
        );

        auth()->logout();
        $this->get('/')
            ->assertOk()
            ->assertSee('Browse all trainings')
            ->assertSee(route('trainings.show', $training))
            ->assertSee($training->title)
            ->assertSee(route('trainings.banner', $training))
            ->assertSee('Browse all articles')
            ->assertSee($blogPost->title)
            ->assertSee('public-nav-content-thumb', false)
            ->assertSee(route('blogs.banner', $blogPost));
    }

    public function test_homepage_marquee_includes_all_active_companies(): void
    {
        $category = JobCategory::create(['name' => 'Marquee Jobs', 'slug' => 'marquee-jobs']);

        foreach (range(1, 9) as $index) {
            $company = $this->company('Marquee Employer '.$index);
            $logoUrl = 'https://example.test/company-'.$index.'.png';
            $company->update(['logo_url' => $logoUrl]);
            $this->job($company, $category, [
                'title' => 'Marquee Role '.$index,
                'slug' => 'marquee-role-'.$index,
            ]);
        }
        $companyWithoutVacancies = $this->company('Marquee Employer 10');
        $companyWithoutVacancies->update(['logo_url' => 'https://example.test/company-10.png']);

        auth()->logout();
        $this->get('/')
            ->assertOk()
            ->assertSee('Marquee Employer 9')
            ->assertSee('https://example.test/company-9.png')
            ->assertSee('Marquee Employer 10')
            ->assertSee('https://example.test/company-10.png')
            ->assertSee('home-company-section', false)
            ->assertSee('1 job')
            ->assertSee('0 jobs');
    }

    public function test_homepage_shows_career_insights_and_training_carousel(): void
    {
        $company = $this->company('Homepage Test Employer');
        $category = JobCategory::create(['name' => 'Homepage Jobs', 'slug' => 'homepage-jobs']);

        foreach (range(1, 9) as $index) {
            $this->job($company, $category, [
                'title' => 'Homepage Role '.$index,
                'slug' => 'homepage-role-'.$index,
                'published_at' => now()->subMinutes($index),
            ]);
        }

        $trainer = Trainer::create([
            'name' => 'Homepage Trainer',
            'slug' => 'homepage-trainer',
            'role' => 'Trainer',
            'is_active' => true,
        ]);
        $training = Training::create([
            'trainer_id' => $trainer->id,
            'title' => 'Career Skills Workshop',
            'slug' => 'career-skills-workshop',
            'starts_on' => today(),
            'ends_on' => today()->addDay(),
            'session_count' => 1,
            'timing' => '9 AM',
            'venue' => 'Online',
            'duration_hours' => 2,
            'status' => 'published',
        ]);
        app(MediaLibraryStorage::class)->store(
            $training,
            UploadedFile::fake()->image('training-banner.png'),
            'training_banner',
            'public',
        );
        BlogPost::create([
            'title' => 'Career insights',
            'slug' => 'career-insights',
            'body_markdown' => 'Practical career advice.',
            'status' => 'published',
            'published_at' => now(),
        ]);

        auth()->logout();

        $response = $this->get('/');

        $response
            ->assertOk()
            ->assertSee('latest-opportunity-layout has-training has-blog', false)
            ->assertSee('training-side-banner', false)
            ->assertSee(route('trainings.banner', $training))
            ->assertSee('home-training-carousel', false)
            ->assertSee('data-home-training-next', false)
            ->assertSee('Upcoming training programs')
            ->assertSee(route('trainings.show', $training))
            ->assertDontSee('home-audience-section', false)
            ->assertSee('blog-side-card', false)
            ->assertSee('Career insights')
            ->assertSee('Homepage Role 8')
            ->assertSee('Homepage Role 9')
            ->assertSee('home-company-section', false)
            ->assertSee('Homepage Test Employer')
            ->assertSee('9 jobs')
            ->assertSee('Homepage Role 1')
            ->assertSee('+ 7 more openings');

        $this->assertSame(9, substr_count($response->getContent(), 'class="job-result-card"'));
    }

    public function test_homepage_latest_jobs_are_limited_to_eighteen(): void
    {
        $company = $this->company('Latest Jobs Limit Employer');
        $category = JobCategory::create(['name' => 'Latest Jobs Limit', 'slug' => 'latest-jobs-limit']);

        for ($index = 1; $index <= 25; $index++) {
            $this->job($company, $category, [
                'title' => 'Latest Cap Job '.$index,
                'slug' => 'latest-cap-job-'.$index,
                'published_at' => now()->subMinutes($index),
            ]);
        }

        auth()->logout();
        $html = $this->get('/')->assertOk()->getContent();
        $latestJobsStart = strpos($html, '<div class="latest-jobs-section">');
        $browseTabsStart = strpos($html, '<section class="portal-section home-company-section"');
        $this->assertNotFalse($latestJobsStart);
        $this->assertNotFalse($browseTabsStart);

        $latestJobsMarkup = substr($html, $latestJobsStart, $browseTabsStart - $latestJobsStart);
        $this->assertStringContainsString('Latest Cap Job 18', $latestJobsMarkup);
        $this->assertStringNotContainsString('Latest Cap Job 19', $latestJobsMarkup);
        $this->assertSame(18, substr_count($latestJobsMarkup, 'class="job-result-card"'));
    }

    public function test_homepage_browse_tabs_use_all_recent_published_open_jobs(): void
    {
        $company = $this->company('Browse Filter Active Employer');
        $category = JobCategory::create(['name' => 'Browse Filter Category', 'slug' => 'browse-filter-category']);

        for ($index = 1; $index <= 25; $index++) {
            $this->job($company, $category, [
                'title' => 'Browse Active Job '.$index,
                'slug' => 'browse-active-job-'.$index,
                'published_at' => now()->subDays($index),
                'application_deadline' => today()->addMonth()->toDateString(),
            ]);
        }

        $expiredCompany = $this->company('Browse Filter Expired Employer');
        $this->job($expiredCompany, $category, [
            'title' => 'Browse Expired Job',
            'slug' => 'browse-expired-job',
            'application_deadline' => today()->subDay()->toDateString(),
        ]);

        $oldCompany = $this->company('Browse Filter Old Employer');
        $this->job($oldCompany, $category, [
            'title' => 'Browse Old Job',
            'slug' => 'browse-old-job',
            'published_at' => now()->subYear()->subDay(),
        ]);

        $draftCompany = $this->company('Browse Filter Draft Employer');
        $this->job($draftCompany, $category, [
            'title' => 'Browse Draft Job',
            'slug' => 'browse-draft-job',
            'status' => 'draft',
        ]);

        $inactiveCompany = $this->company('Browse Filter Inactive Employer');
        $inactiveCompany->update(['is_active' => false]);
        $this->job($inactiveCompany, $category, [
            'title' => 'Browse Inactive Job',
            'slug' => 'browse-inactive-job',
        ]);
        $this->company('Browse Filter Empty Employer');

        auth()->logout();
        $html = $this->get('/?tab=Individual')
            ->assertOk()
            ->assertSee('Browse Active Job 20')
            ->assertSee('Browse Filter Active Employer')
            ->assertSee('Browse Filter Category')
            ->assertSee('Kathmandu')
            ->assertDontSee('Browse Expired Job')
            ->assertDontSee('Browse Old Job')
            ->assertDontSee('Browse Draft Job')
            ->assertDontSee('Browse Inactive Job')
            ->assertDontSee('Browse Filter Expired Employer')
            ->assertDontSee('Browse Filter Empty Employer')
            ->getContent();

        $panelStart = strpos($html, 'id="home-browse-panel-individual"');
        $panelEnd = strpos($html, '</section>', $panelStart);
        $this->assertNotFalse($panelStart);
        $this->assertNotFalse($panelEnd);
        $individualPanel = substr($html, $panelStart, $panelEnd - $panelStart);
        $this->assertSame(20, substr_count($individualPanel, 'class="home-browse-job-card"'));
        $this->assertStringNotContainsString('Browse Active Job 21', $individualPanel);

        $locationPanelStart = strpos($html, 'id="home-browse-panel-location"');
        $locationPanelEnd = strpos($html, '</section>', $locationPanelStart);
        $this->assertNotFalse($locationPanelStart);
        $this->assertNotFalse($locationPanelEnd);
        $locationPanel = substr($html, $locationPanelStart, $locationPanelEnd - $locationPanelStart);
        $this->assertSame(1, substr_count($locationPanel, 'class="home-browse-job-card"'));
    }

    public function test_job_and_company_pages_include_seo_metadata_and_jobposting_schema(): void
    {
        $company = $this->company('Himalayan Digital');
        $category = JobCategory::create(['name' => 'Product', 'slug' => 'product']);
        $job = $this->job($company, $category, [
            'title' => 'Product Manager',
            'slug' => 'product-manager',
            'description' => 'Lead product discovery and delivery.',
        ]);
        auth()->logout();

        $this->get(route('jobs.show', ['job' => $job->slug]))
            ->assertOk()
            ->assertSee($job->title)
            ->assertSee('application/ld+json', false)
            ->assertSee('"@type":"JobPosting"', false)
            ->assertSee('canonical', false);

        $this->get(route('companies.show', ['company' => $company->slug]))
            ->assertOk()
            ->assertSee($company->name)
            ->assertSee($job->title);

        $this->get(route('robots'))
            ->assertOk()
            ->assertSee(route('sitemap'));
        $this->get(route('sitemap'))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee(route('jobs.show', ['job' => $job->slug]))
            ->assertSee(route('companies.show', ['company' => $company->slug]));
    }

    public function test_job_details_show_company_and_job_ribbons_deadline_and_similar_jobs(): void
    {
        $company = $this->company('Jhamsikhel Retail Group');
        $company->update([
            'description' => 'A growing retail organization serving local communities.',
            'email' => 'careers@retail.test',
            'phone' => '+977-1-5551234',
            'website' => 'https://retail.test',
            'address' => 'Jhamsikhel, Lalitpur',
        ]);
        app(MediaLibraryStorage::class)->store(
            $company,
            UploadedFile::fake()->image('retail-logo.png'),
            'company_logo',
            'public',
        );
        $category = JobCategory::create(['name' => 'Retail Sales', 'slug' => 'retail-sales']);
        $job = $this->job($company, $category, [
            'title' => 'Retail Salesperson',
            'slug' => 'retail-salesperson',
            'description' => 'Help customers find the right products and provide excellent service in a welcoming store.',
            'seniority_level' => 'mid_level',
            'experience_required' => 'Less than 1 year',
            'salary_min' => 20000,
            'salary_max' => 22000,
            'salary_period' => 'monthly',
            'openings' => 2,
            'published_at' => now()->subDays(4),
            'application_deadline' => today()->addDays(9)->toDateString(),
        ]);
        $similarJob = $this->job($company, $category, [
            'title' => 'Store Assistant',
            'slug' => 'store-assistant',
        ]);
        $this->job($company, JobCategory::create(['name' => 'Engineering', 'slug' => 'engineering-unrelated']), [
            'title' => 'Software Developer',
            'slug' => 'unrelated-software-developer',
            'location' => 'Pokhara',
        ]);
        auth()->logout();

        $this->get(route('jobs.show', ['job' => $job->slug]))
            ->assertOk()
            ->assertSee('job-company-ribbon', false)
            ->assertSee(route('companies.logo', ['company' => $company->slug]))
            ->assertSee('Jhamsikhel Retail Group')
            ->assertSee('Views')
            ->assertSee('1')
            ->assertSee('Published on')
            ->assertSee('Save Job')
            ->assertSee('Login to apply')
            ->assertSee('JOB SUMMARY')
            ->assertSee('Help customers find the right products')
            ->assertSee('Mid Level')
            ->assertSee('Less than 1 year')
            ->assertSee('2 vacancies')
            ->assertSee('20,000–22,000')
            ->assertSee('Monthly')
            ->assertSee('9 days left to apply')
            ->assertSee('1 week, 2 days')
            ->assertSee('Apply by email')
            ->assertSee('A growing retail organization serving local communities.')
            ->assertSee('Jhamsikhel, Lalitpur')
            ->assertSee('href="mailto:careers@retail.test"', false)
            ->assertSee('href="tel:+97715551234"', false)
            ->assertSee('https://retail.test')
            ->assertSee('Similar jobs')
            ->assertSee($similarJob->title)
            ->assertDontSee('Software Developer')
            ->assertDontSee('Visit company website');
        $this->get(route('companies.show', ['company' => $company->slug]))
            ->assertOk()
            ->assertSee('Login to apply')
            ->assertSee('Login to save');

        $candidate = User::factory()->create(['account_type' => 'candidate']);
        $this->actingAs($candidate)
            ->from(route('jobs.show', ['job' => $job->slug]))
            ->post(route('jobs.save', ['job' => $job->slug]))
            ->assertRedirect(route('jobs.show', ['job' => $job->slug]));
        $this->assertDatabaseHas('saved_jobs', ['user_id' => $candidate->id, 'job_id' => $job->id]);
        $this->get(route('jobs.show', ['job' => $job->slug]))
            ->assertOk()
            ->assertSee('data-toast-message="Job saved to your account."', false)
            ->assertSee('Apply through portal');
        $this->from(route('jobs.show', ['job' => $job->slug]))
            ->post(route('admin.jobs.apply', $job))
            ->assertRedirect(route('jobs.show', ['job' => $job->slug]))
            ->assertSessionHas('status', 'Your application was submitted.');
        $this->assertDatabaseHas('job_applications', [
            'user_id' => $candidate->id,
            'job_id' => $job->id,
            'status' => 'pending',
        ]);
        $this->get(route('companies.show', ['company' => $company->slug]))
            ->assertOk()
            ->assertSee('Applied')
            ->assertSee('Saved');
        $this->get(route('jobs.show', ['job' => $job->slug]))
            ->assertOk()
            ->assertSee('You have already applied for this vacancy.');
        $this->get(route('account.dashboard'))
            ->assertRedirect(route('admin.dashboard'));
        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Saved jobs')
            ->assertSee($job->title)
            ->assertSee(route('jobs.show', ['job' => $job->slug]), false);

        $this->from(route('jobs.show', ['job' => $job->slug]))
            ->delete(route('jobs.unsave', ['job' => $job->slug]))
            ->assertRedirect(route('jobs.show', ['job' => $job->slug]));
        $this->assertDatabaseMissing('saved_jobs', ['user_id' => $candidate->id, 'job_id' => $job->id]);
        $this->get(route('jobs.show', ['job' => $job->slug]))
            ->assertOk()
            ->assertSee('data-toast-message="Job removed from your saved jobs."', false);

        $employer = User::factory()->create(['account_type' => 'employer']);
        $this->actingAs($employer)
            ->post(route('jobs.save', ['job' => $job->slug]))
            ->assertNotFound();
    }

    public function test_expired_job_detail_shows_closed_state_without_an_apply_action(): void
    {
        $company = $this->company('Expired Role Employer');
        $company->update(['email' => 'jobs@expired.test']);
        $category = JobCategory::create(['name' => 'Expired Roles', 'slug' => 'expired-roles']);
        $job = $this->job($company, $category, [
            'title' => 'Expired Position',
            'slug' => 'expired-position-detail',
            'application_deadline' => today()->subDay()->toDateString(),
        ]);
        auth()->logout();

        $this->get(route('jobs.show', ['job' => $job->slug]))
            ->assertOk()
            ->assertSee('Applications are closed.')
            ->assertSee('deadline passed on')
            ->assertSee('Expired')
            ->assertSee('noindex, follow', false)
            ->assertDontSee('Apply by email');

        $candidate = User::factory()->create(['account_type' => 'candidate']);
        $this->actingAs($candidate)
            ->post(route('jobs.save', ['job' => $job->slug]))
            ->assertNotFound();
        $this->assertDatabaseMissing('saved_jobs', ['user_id' => $candidate->id, 'job_id' => $job->id]);
    }

    public function test_admin_can_persist_site_name_logo_and_default_seo_settings(): void
    {
        $this->get(route('admin.website-settings.edit'))
            ->assertOk()
            ->assertSee('Public website branding and SEO');

        $this->put(route('admin.website-settings.update'), [
            'site_name' => 'Career Nepal',
            'tagline' => 'Your next step starts here.',
            'logo_file' => UploadedFile::fake()->image('portal-logo.png'),
            'meta_title' => 'Find Careers in Nepal',
            'meta_description' => 'Search roles from employers throughout Nepal.',
            'meta_keywords' => 'jobs Nepal, careers, employers',
            'contact_email' => 'hello@career-nepal.test',
            'contact_phone' => '+977-1-5550000',
            'facebook_url' => 'https://facebook.com/career-nepal',
            'linkedin_url' => 'https://linkedin.com/company/career-nepal',
            'footer_text' => 'Career Nepal opportunities',
        ])->assertRedirect(route('admin.website-settings.edit'));

        $settings = WebsiteSetting::findOrFail(1);
        $this->assertSame('Career Nepal', $settings->site_name);
        $this->assertSame('Find Careers in Nepal', $settings->meta_title);
        $logo = $settings->logoMedia();
        $this->assertSame('portal-logo.png', $logo->name);
        Storage::disk('media')->assertExists($logo->getPathRelativeToRoot());

        $this->get(route('admin.website-settings.logo'))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');

        auth()->logout();
        $this->get('/')
            ->assertOk()
            ->assertSee('Career Nepal')
            ->assertSee('<span class="public-brand-name">Career Nepal</span>', false)
            ->assertSee('Find Careers in Nepal')
            ->assertSee('hello@career-nepal.test')
            ->assertSee('href="mailto:hello@career-nepal.test"', false)
            ->assertSee('href="tel:+97715550000"', false)
            ->assertSee('href="https://facebook.com/career-nepal"', false)
            ->assertSee('target="_blank" rel="noopener noreferrer" aria-label="Facebook"', false)
            ->assertSee('href="https://linkedin.com/company/career-nepal"', false);
        $this->get(route('website.logo'))
            ->assertOk()
            ->assertHeader('Cache-Control', 'max-age=86400, public');
    }

    public function test_footer_uses_the_static_white_logo_from_storage(): void
    {
        auth()->logout();

        $this->get('/')
            ->assertOk()
            ->assertSee('footer-logo-link', false)
            ->assertSee('class="footer-brand-logo" src="'.route('website.footer-logo').'"', false)
            ->assertSee('rel="icon" type="image/png" href="'.route('website.favicon').'"', false)
            ->assertSee('© · '.now()->year);

        $this->get(route('website.footer-logo'))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png')
            ->assertHeader('Cache-Control', 'max-age=86400, public');

        $this->get(route('login'))
            ->assertRedirect(route('account.login'));
        $this->get(route('account.login'))
            ->assertOk()
            ->assertSee('rel="icon" type="image/png" href="'.route('website.favicon').'"', false);

        $this->get(route('website.favicon'))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png')
            ->assertHeader('Cache-Control', 'max-age=86400, public');
    }

    public function test_contact_page_uses_admin_managed_details_and_a_maps_embed(): void
    {
        $this->get(route('admin.website-settings.edit'))
            ->assertOk()
            ->assertSee('data-admin-nav-toggle', false)
            ->assertSee('Public contact address')
            ->assertSee('Map location');

        $this->put(route('admin.website-settings.update'), [
            'site_name' => 'Career Nepal',
            'contact_email' => 'hello@career-nepal.test',
            'contact_phone' => '+977-1-5550000',
            'contact_address' => 'Kathmandu, Nepal',
            'contact_map_location' => 'Kathmandu, Nepal',
        ])->assertRedirect(route('admin.website-settings.edit'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('website_settings', [
            'id' => 1,
            'contact_address' => 'Kathmandu, Nepal',
            'contact_map_location' => 'Kathmandu, Nepal',
        ]);

        auth()->logout();

        $this->get(route('contact'))
            ->assertOk()
            ->assertSee('Contact us')
            ->assertSee('hello@career-nepal.test')
            ->assertSee('+977-1-5550000')
            ->assertSee('Kathmandu, Nepal')
            ->assertSee('href="'.route('home').'">Home</a>', false)
            ->assertSee('href="'.route('contact').'">Contact</a>', false)
            ->assertSee('src="https://maps.google.com/maps?q=Kathmandu%2C+Nepal&amp;output=embed"', false);
    }

    public function test_admin_can_manage_homepage_hero_and_serve_its_banner_publicly(): void
    {
        $this->put(route('admin.website-settings.update'), [
            'site_name' => 'Career Nepal',
            'hero_eyebrow' => 'CAREERS, CLOSER TO HOME',
            'hero_title' => 'Build your next chapter in Nepal.',
            'hero_banner_file' => UploadedFile::fake()->image('homepage-banner.jpg'),
        ])->assertRedirect(route('admin.website-settings.edit'));

        $settings = WebsiteSetting::findOrFail(1);
        $this->assertSame('CAREERS, CLOSER TO HOME', $settings->hero_eyebrow);
        $this->assertSame('Build your next chapter in Nepal.', $settings->hero_title);
        $this->assertSame('homepage-banner.jpg', $settings->heroBannerMedia()?->name);

        $this->get(route('admin.website-settings.edit'))
            ->assertOk()
            ->assertSee('Homepage hero headline')
            ->assertSee(route('website.hero-banner', ['v' => $settings->heroBannerMedia()->id]));

        auth()->logout();
        $this->get('/')
            ->assertOk()
            ->assertSee('Build your next chapter in Nepal.')
            ->assertSee(route('website.hero-banner', ['v' => $settings->heroBannerMedia()->id]));

        $this->get(route('website.hero-banner'))
            ->assertOk()
            ->assertHeader('Content-Type', function_exists('imagewebp') ? 'image/webp' : 'image/jpeg')
            ->assertHeader('Cache-Control', 'max-age=86400, public');

        $this->get(route('contact'))
            ->assertOk()
            ->assertSee('has-page-banner', false)
            ->assertSee('src="'.route('website.contact-banner', ['v' => $settings->contactPageBannerMedia()->id]).'"', false);
        $this->get(route('blogs.index'))
            ->assertOk()
            ->assertSee('has-page-banner', false)
            ->assertSee('src="'.route('website.blog-index-banner', ['v' => $settings->blogIndexBannerMedia()->id]).'"', false);
        $this->get(route('website.contact-banner'))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/jpeg');
        $this->get(route('website.blog-index-banner'))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/jpeg');
    }

    public function test_admin_can_manage_a_responsive_homepage_hero_foreground_image(): void
    {
        $this->put(route('admin.website-settings.update'), [
            'site_name' => 'Cutout Portal',
            'hero_foreground_file' => UploadedFile::fake()->image('hero-cutout.png'),
        ])->assertRedirect(route('admin.website-settings.edit'));

        $settings = WebsiteSetting::findOrFail(1);
        $foreground = $settings->heroForegroundMedia();
        $this->assertSame('hero-cutout.png', $foreground?->name);

        $this->get(route('admin.website-settings.edit'))
            ->assertOk()
            ->assertSee('Homepage hero cutout image')
            ->assertSee(route('website.hero-foreground', ['v' => $foreground->id]));

        $this->get('/')
            ->assertOk()
            ->assertSee('job-hero-foreground-image', false)
            ->assertSee(route('website.hero-foreground', ['v' => $foreground->id]));

        $this->get(route('website.hero-foreground'))
            ->assertOk()
            ->assertHeader('Content-Type', function_exists('imagewebp') ? 'image/webp' : 'image/png');

        $this->put(route('admin.website-settings.update'), [
            'site_name' => 'Cutout Portal',
            'hero_foreground_file' => UploadedFile::fake()->image('animated-cutout.gif'),
        ])->assertRedirect(route('admin.website-settings.edit'));

        $this->get(route('website.hero-foreground'))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/gif');

        $this->put(route('admin.website-settings.update'), [
            'site_name' => 'Cutout Portal',
            'remove_hero_foreground' => '1',
        ])->assertRedirect(route('admin.website-settings.edit'));

        $this->assertNull(WebsiteSetting::findOrFail(1)->heroForegroundMedia());
        $this->get(route('website.hero-foreground'))->assertNotFound();
    }

    public function test_admin_can_manage_contact_and_blog_banners_independently(): void
    {
        $this->get(route('admin.website-settings.edit'))
            ->assertOk()
            ->assertSee('Contact page banner')
            ->assertSee('Blog page banner')
            ->assertSee('Leave this empty to use the homepage hero banner.');

        $this->put(route('admin.website-settings.update'), [
            'site_name' => 'Career Nepal',
            'hero_banner_file' => UploadedFile::fake()->image('homepage-fallback.jpg'),
            'contact_banner_file' => UploadedFile::fake()->image('contact-banner.jpg'),
            'blog_index_banner_file' => UploadedFile::fake()->image('blog-banner.jpg'),
        ])->assertRedirect(route('admin.website-settings.edit'))
            ->assertSessionHasNoErrors();

        $settings = WebsiteSetting::findOrFail(1);
        $this->assertSame('contact-banner.jpg', $settings->getFirstMedia('contact_page_banner')?->name);
        $this->assertSame('blog-banner.jpg', $settings->getFirstMedia('blog_index_banner')?->name);
        $this->assertNotSame(
            $settings->contactPageBannerMedia()?->id,
            $settings->blogIndexBannerMedia()?->id,
        );

        auth()->logout();
        $this->get(route('contact'))
            ->assertOk()
            ->assertSee('has-page-banner', false)
            ->assertSee('src="'.route('website.contact-banner', ['v' => $settings->contactPageBannerMedia()->id]).'"', false);
        $this->get(route('blogs.index'))
            ->assertOk()
            ->assertSee('has-page-banner', false)
            ->assertSee('src="'.route('website.blog-index-banner', ['v' => $settings->blogIndexBannerMedia()->id]).'"', false);
        $this->get(route('website.contact-banner'))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/jpeg');
        $this->get(route('website.blog-index-banner'))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/jpeg');

        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->put(route('admin.website-settings.update'), [
            'site_name' => 'Career Nepal',
            'remove_contact_banner' => 1,
        ])->assertRedirect(route('admin.website-settings.edit'));

        $settings->refresh();
        $this->assertSame('homepage-fallback.jpg', $settings->contactPageBannerMedia()?->name);
        $this->assertSame('blog-banner.jpg', $settings->blogIndexBannerMedia()?->name);
    }

    public function test_demo_seeder_populates_public_homepage_with_idempotent_sample_records(): void
    {
        $this->seed(DemoPortalSeeder::class);
        $this->seed(DemoPortalSeeder::class);

        $this->assertSame(8, Company::query()->where('slug', 'like', 'demo-%')->count());
        $this->assertSame(12, Job::query()->where('slug', 'like', 'demo-%')->count());
        $this->assertSame(8, JobCategory::query()->where('slug', 'like', 'demo-%')->count());
        $demoCompany = Company::query()->where('slug', 'demo-himalaya-innovation')->firstOrFail();
        $this->assertSame('image/png', $demoCompany->logoMedia()?->mime_type);

        auth()->logout();
        $this->get('/')
            ->assertOk()
            ->assertSee('live jobs')
            ->assertSee('open positions')
            ->assertSee('hiring companies')
            ->assertSee('Software & Technology')
            ->assertSee('Top Employers')
            ->assertSee('employer-marquee', false)
            ->assertSee('Himalaya Innovation Demo')
            ->assertSee('Senior Software Engineer')
            ->assertSee('UPCOMING TRAINING')
            ->assertSee('training-side-card', false);
        $this->get('/')
            ->assertOk()
            ->assertSee('training-side-banner', false);

        $this->get(route('companies.logo', ['company' => $demoCompany->slug]))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');
    }

    private function company(string $name): Company
    {
        return Company::create([
            'name' => $name,
            'slug' => Str::slug($name),
            'location' => 'Kathmandu',
            'is_active' => true,
        ]);
    }

    private function job(Company $company, JobCategory $category, array $overrides = []): Job
    {
        return Job::create(array_replace([
            'company_id' => $company->id,
            'job_category_id' => $category->id,
            'title' => 'Software Engineer',
            'slug' => 'software-engineer',
            'employment_type' => 'full_time',
            'workplace_type' => 'hybrid',
            'location' => 'Kathmandu',
            'description' => 'Develop software products.',
            'salary_currency' => 'NPR',
            'openings' => 1,
            'status' => 'published',
            'published_at' => now()->subHour(),
            'application_deadline' => now()->addMonth()->toDateString(),
        ], $overrides));
    }
}
