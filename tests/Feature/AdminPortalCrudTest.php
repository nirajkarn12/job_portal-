<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Job;
use App\Models\JobApplication;
use App\Models\JobCategory;
use App\Models\Trainer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminPortalCrudTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->actingAs(User::factory()->create(['is_admin' => true]));
    }

    public function test_admin_can_create_update_and_delete_company_and_category(): void
    {
        $this->get(route('admin.companies.index'))->assertOk()->assertSee('Company profiles');
        $this->get(route('admin.companies.create'))->assertOk()->assertSee('Company profile');

        $this->post(route('admin.companies.store'), [
            'name' => 'Acme Nepal',
            'email' => 'office@acme.test',
            'industry' => 'Technology',
            'is_active' => 1,
        ])->assertRedirect(route('admin.companies.index'));

        $company = Company::where('slug', 'acme-nepal')->firstOrFail();
        $this->assertDatabaseHas('companies', ['id' => $company->id, 'is_active' => true]);
        $this->get(route('admin.companies.index'))
            ->assertOk()
            ->assertSee('data-app-toast', false)
            ->assertSee('data-toast-type="success"', false)
            ->assertSee('data-toast-message="Company created."', false)
            ->assertSee('data-swal-confirm="Delete this record?"', false)
            ->assertDontSee('class="success-alert"', false);

        $this->put(route('admin.companies.update', $company), [
            'name' => 'Acme Labs',
            'email' => 'hello@acme.test',
            'is_active' => 1,
        ])->assertRedirect(route('admin.companies.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('companies', ['id' => $company->id, 'slug' => 'acme-labs']);

        $this->delete(route('admin.companies.destroy', $company))
            ->assertRedirect(route('admin.companies.index'));
        $this->assertDatabaseMissing('companies', ['id' => $company->id]);

        $this->post(route('admin.job-categories.store'), [
            'name' => 'Engineering',
            'description' => 'Technical and engineering roles.',
        ])->assertRedirect(route('admin.job-categories.index'));

        $category = JobCategory::where('slug', 'engineering')->firstOrFail();
        $this->put(route('admin.job-categories.update', $category), [
            'name' => 'Software Engineering',
            'description' => 'Software roles.',
        ])->assertRedirect(route('admin.job-categories.index'));

        $this->assertDatabaseHas('job_categories', ['id' => $category->id, 'slug' => 'software-engineering']);
        $this->delete(route('admin.job-categories.destroy', $category))
            ->assertRedirect(route('admin.job-categories.index'));
        $this->assertDatabaseMissing('job_categories', ['id' => $category->id]);
    }

    public function test_admin_can_create_update_and_delete_a_vacancy(): void
    {
        $company = Company::create(['name' => 'Northstar', 'slug' => 'northstar']);
        $category = JobCategory::create(['name' => 'Design', 'slug' => 'design']);

        $this->get(route('admin.jobs.index'))->assertOk()->assertSee('Job vacancies');
        $this->get(route('admin.jobs.create'))
            ->assertOk()
            ->assertSee('Job vacancy')
            ->assertSee('Job level')
            ->assertSee('Experience')
            ->assertSee('Salary period');

        $this->post(route('admin.jobs.store'), [
            'company_id' => $company->id,
            'job_category_id' => $category->id,
            'title' => 'Product Designer',
            'employment_type' => 'full_time',
            'workplace_type' => 'hybrid',
            'location' => 'Kathmandu',
            'seniority_level' => 'mid_level',
            'experience_required' => 'Less than 1 year',
            'description' => 'Design accessible product experiences.',
            'salary_min' => 80000,
            'salary_max' => 120000,
            'salary_currency' => 'NPR',
            'salary_period' => 'monthly',
            'openings' => 2,
            'status' => 'published',
        ])->assertRedirect(route('admin.jobs.index'));

        $job = Job::where('slug', 'product-designer')->firstOrFail();
        $this->assertNotNull($job->published_at);
        $this->assertDatabaseHas('job_listings', [
            'id' => $job->id,
            'company_id' => $company->id,
            'seniority_level' => 'mid_level',
            'experience_required' => 'Less than 1 year',
            'salary_period' => 'monthly',
        ]);

        $this->put(route('admin.jobs.update', $job), [
            'company_id' => $company->id,
            'job_category_id' => $category->id,
            'title' => 'Senior Product Designer',
            'employment_type' => 'contract',
            'workplace_type' => 'remote',
            'location' => 'Remote',
            'description' => 'Lead product design.',
            'salary_currency' => 'NPR',
            'openings' => 1,
            'status' => 'draft',
        ])->assertRedirect(route('admin.jobs.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('job_listings', ['id' => $job->id, 'status' => 'draft']);

        $this->delete(route('admin.jobs.destroy', $job))
            ->assertRedirect(route('admin.jobs.index'));
        $this->assertDatabaseMissing('job_listings', ['id' => $job->id]);
    }

    public function test_admin_can_manage_applications_and_user_accounts(): void
    {
        $company = Company::create(['name' => 'Everest Systems', 'slug' => 'everest-systems']);
        $job = Job::create([
            'company_id' => $company->id,
            'title' => 'Support Engineer',
            'slug' => 'support-engineer',
            'employment_type' => 'full_time',
            'workplace_type' => 'onsite',
            'location' => 'Pokhara',
            'description' => 'Help customers solve problems.',
            'salary_currency' => 'NPR',
            'openings' => 1,
            'status' => 'published',
            'published_at' => now(),
        ]);
        $candidate = User::factory()->create(['account_type' => 'candidate']);

        $this->get(route('admin.applications.index'))->assertOk()->assertSee('Job applications');
        $this->get(route('admin.applications.create'))->assertOk()->assertSee('Job application');

        $this->post(route('admin.applications.store'), [
            'job_id' => $job->id,
            'user_id' => $candidate->id,
            'status' => 'pending',
            'cover_letter' => 'I would like to apply.',
        ])->assertRedirect(route('admin.applications.index'));

        $application = JobApplication::where('job_id', $job->id)->where('user_id', $candidate->id)->firstOrFail();
        $this->put(route('admin.applications.update', $application), [
            'job_id' => $job->id,
            'user_id' => $candidate->id,
            'status' => 'shortlisted',
            'cover_letter' => 'Please consider my application.',
        ])->assertRedirect(route('admin.applications.index'));

        $this->assertDatabaseHas('job_applications', ['id' => $application->id, 'status' => 'shortlisted']);
        $this->delete(route('admin.applications.destroy', $application))
            ->assertRedirect(route('admin.applications.index'));

        $this->get(route('admin.users.index'))->assertOk()->assertSee('Portal users');
        $this->get(route('admin.users.create'))->assertOk()->assertSee('User account');

        $this->post(route('admin.users.store'), [
            'name' => 'Sam Candidate',
            'email' => 'sam@example.test',
            'password' => 'A-secure-password-123',
            'password_confirmation' => 'A-secure-password-123',
            'role_id' => User::ROLE_USER,
        ])->assertRedirect(route('admin.users.index'));

        $account = User::where('email', 'sam@example.test')->firstOrFail();
        $this->assertTrue(Hash::check('A-secure-password-123', $account->password));

        $this->put(route('admin.users.update', $account), [
            'name' => 'Sam Candidate Updated',
            'email' => 'sam@example.test',
            'password' => '',
            'password_confirmation' => '',
            'role_id' => User::ROLE_USER,
        ])->assertRedirect(route('admin.users.index'));

        $this->assertDatabaseHas('users', ['id' => $account->id, 'name' => 'Sam Candidate Updated']);
        $this->delete(route('admin.users.destroy', $account))
            ->assertRedirect(route('admin.users.index'));
        $this->assertDatabaseMissing('users', ['id' => $account->id]);
    }

    public function test_sessions_can_be_viewed_and_revoked_without_showing_payloads(): void
    {
        $user = User::factory()->create(['name' => 'Session User']);
        DB::table('sessions')->insert([
            'id' => 'revoke-this-session',
            'user_id' => $user->id,
            'ip_address' => '192.0.2.10',
            'user_agent' => 'Test Browser',
            'payload' => 'PRIVATE_SESSION_PAYLOAD',
            'last_activity' => now()->timestamp,
        ]);

        $this->get(route('admin.sessions.index'))
            ->assertOk()
            ->assertSee('Session User')
            ->assertSee('192.0.2.10')
            ->assertDontSee('PRIVATE_SESSION_PAYLOAD');

        $this->delete(route('admin.sessions.destroy', 'revoke-this-session'))
            ->assertRedirect(route('admin.sessions.index'));

        $this->assertDatabaseMissing('sessions', ['id' => 'revoke-this-session']);
    }

    public function test_related_records_cannot_be_deleted_out_of_order(): void
    {
        $company = Company::create(['name' => 'Protected Co', 'slug' => 'protected-co']);
        Job::create([
            'company_id' => $company->id,
            'title' => 'Protected role',
            'slug' => 'protected-role',
            'employment_type' => 'full_time',
            'workplace_type' => 'onsite',
            'location' => 'Kathmandu',
            'description' => 'A protected role.',
            'salary_currency' => 'NPR',
            'openings' => 1,
            'status' => 'draft',
        ]);

        $this->delete(route('admin.companies.destroy', $company))
            ->assertSessionHasErrors('resource');

        $this->assertDatabaseHas('companies', ['id' => $company->id]);
    }

    public function test_system_resources_are_limited_to_administrators_while_jobs_are_shared(): void
    {
        auth()->logout();
        $this->get(route('admin.jobs.index'))->assertRedirect(route('login'));

        $user = User::factory()->create([
            'is_admin' => false,
            'account_type' => 'candidate',
            'role_id' => User::ROLE_USER,
        ]);
        $this->actingAs($user)
            ->get(route('admin.jobs.index'))
            ->assertOk();
        $this->get(route('admin.companies.index'))->assertForbidden();
    }

    public function test_admin_table_sorting_uses_database_columns_for_categories_jobs_and_trainers(): void
    {
        JobCategory::create(['name' => 'Zebra Category', 'slug' => 'zebra-category']);
        JobCategory::create(['name' => 'Alpha Category', 'slug' => 'alpha-category']);

        $categoryResponse = $this->get(route('admin.job-categories.index', [
            'sort' => 'name',
            'direction' => 'asc',
        ]))->assertOk();
        $this->assertSame(
            ['Alpha Category', 'Zebra Category'],
            $categoryResponse->viewData('records')->getCollection()->pluck('name')->all(),
        );

        $company = Company::create(['name' => 'Sort Employer', 'slug' => 'sort-employer']);
        $older = now()->subDay();
        $newer = now();
        foreach ([
            ['Old role', 'old-role', $older],
            ['New role', 'new-role', $newer],
        ] as [$title, $slug, $createdAt]) {
            $job = Job::create([
                'company_id' => $company->id,
                'title' => $title,
                'slug' => $slug,
                'employment_type' => 'full_time',
                'workplace_type' => 'onsite',
                'location' => 'Kathmandu',
                'description' => $title,
                'salary_currency' => 'NPR',
                'openings' => 1,
                'status' => 'draft',
            ]);
            $job->forceFill(['created_at' => $createdAt, 'updated_at' => $createdAt])->save();
        }

        $jobResponse = $this->get(route('admin.jobs.index', [
            'sort' => 'created_at',
            'direction' => 'desc',
        ]))->assertOk();
        $this->assertSame(
            ['New role', 'Old role'],
            $jobResponse->viewData('records')->getCollection()->pluck('title')->all(),
        );

        foreach ([
            ['Old trainer', 'old-trainer', $older],
            ['New trainer', 'new-trainer', $newer],
        ] as [$name, $slug, $createdAt]) {
            $trainer = Trainer::create([
                'name' => $name,
                'slug' => $slug,
            ]);
            $trainer->forceFill(['created_at' => $createdAt, 'updated_at' => $createdAt])->save();
        }

        $trainerResponse = $this->get(route('admin.trainers.index', [
            'sort' => 'created_at',
            'direction' => 'desc',
        ]))->assertOk();
        $this->assertSame(
            ['New trainer', 'Old trainer'],
            $trainerResponse->viewData('records')->getCollection()->pluck('name')->all(),
        );
    }

    public function test_resource_tables_can_search_filter_sort_and_open_record_details(): void
    {
        $company = Company::create([
            'name' => 'Searchable Employer',
            'slug' => 'searchable-employer',
            'logo_url' => 'https://example.test/company-logo.png',
        ]);
        Company::create(['name' => 'Unrelated Employer', 'slug' => 'unrelated-employer']);

        $this->get(route('admin.companies.index', ['q' => 'Searchable', 'sort' => 'name', 'direction' => 'asc']))
            ->assertOk()
            ->assertSee('Searchable Employer')
            ->assertDontSee('Unrelated Employer')
            ->assertSee(route('admin.companies.show', $company));
        $this->get(route('admin.companies.show', $company))
            ->assertOk()
            ->assertSee('Company profile')
            ->assertSee('Searchable Employer')
            ->assertSee('src="https://example.test/company-logo.png"', false);

        $published = Job::create([
            'company_id' => $company->id,
            'title' => 'Published role',
            'slug' => 'published-role',
            'employment_type' => 'full_time',
            'workplace_type' => 'onsite',
            'location' => 'Kathmandu',
            'description' => 'Published listing.',
            'salary_currency' => 'NPR',
            'openings' => 1,
            'status' => 'published',
        ]);
        Job::create([
            'company_id' => $company->id,
            'title' => 'Draft role',
            'slug' => 'draft-role',
            'employment_type' => 'full_time',
            'workplace_type' => 'onsite',
            'location' => 'Kathmandu',
            'description' => 'Draft listing.',
            'salary_currency' => 'NPR',
            'openings' => 1,
            'status' => 'draft',
        ]);

        $this->get(route('admin.jobs.index', ['status' => 'published', 'per_page' => 25]))
            ->assertOk()
            ->assertSee('Published role')
            ->assertDontSee('Draft role')
            ->assertSee(route('admin.jobs.show', $published));
        $this->get(route('admin.jobs.show', $published))
            ->assertOk()
            ->assertSee('Vacancy')
            ->assertSee('Published role');
    }
}
