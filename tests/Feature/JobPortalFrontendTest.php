<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\BlogPost;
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

        $this->get('/')
            ->assertOk()
            ->assertSee('Find work that moves')
            ->assertSee('data-public-nav-toggle', false)
            ->assertDontSee('<summary class="public-nav-link">Explore', false)
            ->assertSee('<a class="public-nav-link" href="'.route('trainings.index').'">Trainings</a>', false)
            ->assertSee($job->title)
            ->assertSee($company->name)
            ->assertSee(route('companies.logo', ['company' => $company->slug]))
            ->assertSee('meta name="description"', false)
            ->assertSee('rel="canonical"', false)
            ->assertDontSee('Expired Engineer')
            ->assertDontSee('Draft Designer');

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
            ->assertSee($job->title);
    }

    public function test_homepage_stacks_career_insights_with_the_upcoming_training_banner(): void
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
            ->assertSee('blog-side-card', false)
            ->assertSee('Career insights')
            ->assertSee('Homepage Role 8')
            ->assertDontSee('Homepage Role 9');

        $this->assertSame(8, substr_count($response->getContent(), 'class="job-result-card"'));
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

        $candidate = User::factory()->create(['account_type' => 'candidate']);
        $this->actingAs($candidate)
            ->post(route('jobs.save', ['job' => $job->slug]))
            ->assertRedirect(route('jobs.show', ['job' => $job->slug]));
        $this->assertDatabaseHas('saved_jobs', ['user_id' => $candidate->id, 'job_id' => $job->id]);
        $this->get(route('jobs.show', ['job' => $job->slug]))
            ->assertOk()
            ->assertSee('data-toast-message="Job saved to your account."', false);
        $this->get(route('account.dashboard'))
            ->assertOk()
            ->assertSee('Saved jobs')
            ->assertSee($job->title);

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
            ->assertSee(route('website.hero-banner'));

        auth()->logout();
        $this->get('/')
            ->assertOk()
            ->assertSee('Build your next chapter in Nepal.')
            ->assertSee(route('website.hero-banner'));

        $this->get(route('website.hero-banner'))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/jpeg')
            ->assertHeader('Cache-Control', 'max-age=86400, public');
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
