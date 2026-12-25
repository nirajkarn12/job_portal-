<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Job;
use App\Models\JobApplication;
use App\Models\Trainer;
use App\Models\Training;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_candidate_uses_the_shared_panel_and_can_only_edit_their_own_profile(): void
    {
        $candidate = User::factory()->create(['account_type' => 'candidate']);
        $this->actingAs($candidate);

        $this->get(route('account.profile.edit'))->assertOk()->assertSee('Edit your profile');
        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('JOB SEEKER WORKSPACE')
            ->assertSee('data-admin-nav-toggle', false)
            ->assertSee('aria-controls="admin-sidebar"', false);
        $this->get(route('admin.jobs.index'))->assertOk();
        $this->get(route('admin.users.index'))->assertForbidden();
        $this->get(route('trainer.dashboard'))->assertForbidden();

        $this->put(route('account.profile.update'), [
            'name' => 'Updated Candidate',
            'email' => $candidate->email,
            'account_type' => 'employer',
            'role_id' => User::ROLE_ADMIN,
            'is_admin' => 1,
        ])->assertRedirect(route('account.profile.edit'));

        $candidate->refresh();
        $this->assertSame('Updated Candidate', $candidate->name);
        $this->assertSame('candidate', $candidate->account_type);
        $this->assertSame(User::ROLE_USER, $candidate->role_id);
        $this->assertFalse($candidate->is_admin);
    }

    public function test_employer_can_update_their_company_profile_but_not_admin_resources(): void
    {
        $company = Company::create([
            'name' => 'Original Company',
            'slug' => 'original-company',
            'is_active' => false,
        ]);
        $employer = User::factory()->create([
            'account_type' => 'employer',
            'company_id' => $company->id,
        ]);

        $this->actingAs($employer)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('EMPLOYER WORKSPACE')
            ->assertSee('data-admin-nav-toggle', false)
            ->assertSee('aria-controls="admin-sidebar"', false);

        $this->actingAs($employer)->get(route('admin.jobs.index'))->assertOk();

        $this->put(route('account.profile.update'), [
            'name' => $employer->name,
            'email' => $employer->email,
            'company_name' => 'Updated Company',
            'company_email' => 'contact@updated.example.test',
            'company_website' => 'https://updated.example.test',
            'company_location' => 'Kathmandu',
        ])->assertRedirect(route('account.profile.edit'));

        $company->refresh();
        $this->assertSame('Updated Company', $company->name);
        $this->assertSame('contact@updated.example.test', $company->email);
        $this->assertFalse($company->is_active);

        $this->get(route('admin.companies.index'))->assertForbidden();
    }

    public function test_candidate_can_apply_once_to_a_current_published_job_and_cannot_edit_jobs(): void
    {
        Storage::fake('resumes');
        $company = $this->company('Open Company');
        $job = $this->job($company, 'Open role');
        $draft = $this->job($company, 'Draft role', 'draft');
        $expired = $this->job($company, 'Expired role', 'published', today()->subDay());
        $scheduled = $this->job($company, 'Scheduled role');
        $scheduled->update(['published_at' => now()->addDay()]);
        $candidate = User::factory()->create(['account_type' => 'candidate']);
        Storage::disk('resumes')->put('users/candidate-resume.pdf', 'resume contents');
        $candidate->forceFill([
            'resume_path' => 'users/candidate-resume.pdf',
            'resume_original_name' => 'candidate-resume.pdf',
        ])->save();

        $this->actingAs($candidate)
            ->get(route('admin.jobs.index'))
            ->assertOk()
            ->assertSee('Open role')
            ->assertDontSee('Draft role')
            ->assertDontSee('Expired role')
            ->assertDontSee('Scheduled role')
            ->assertSee('Save');

        $this->get(route('admin.jobs.show', $job))->assertOk()->assertDontSee('>Edit<', false);
        $this->post(route('jobs.save', ['job' => $job->slug]))->assertRedirect();
        $this->assertDatabaseHas('saved_jobs', ['user_id' => $candidate->id, 'job_id' => $job->id]);
        $this->get(route('admin.jobs.index'))->assertOk()->assertSee('Unsave');
        $this->post(route('admin.jobs.apply', $job))->assertRedirect();
        $this->post(route('admin.jobs.apply', $job))
            ->assertRedirect()
            ->assertSessionHas('status', 'You have already applied for this vacancy.');
        $this->post(route('admin.jobs.apply', $draft))->assertNotFound();
        $this->post(route('admin.jobs.apply', $expired))->assertNotFound();
        $this->post(route('admin.jobs.apply', $scheduled))->assertNotFound();

        $application = JobApplication::where('job_id', $job->id)->where('user_id', $candidate->id)->firstOrFail();
        $this->assertSame('pending', $application->status);
        $this->assertStringStartsWith('applications/', $application->resume_path);
        Storage::disk('resumes')->assertExists($application->resume_path);
        $this->get(route('admin.applications.resume', $application))->assertOk();

        $anotherCandidate = User::factory()->create(['account_type' => 'candidate']);
        JobApplication::create([
            'job_id' => $job->id,
            'user_id' => $anotherCandidate->id,
            'status' => 'pending',
        ]);
        $applicationsResponse = $this->get(route('admin.applications.index'))->assertOk()->assertSee('Open role');
        $this->assertSame(1, $applicationsResponse->viewData('records')->total());
        $this->get(route('admin.applications.show', $application))->assertOk()->assertDontSee('Edit application');
        $this->actingAs($anotherCandidate)->get(route('admin.applications.resume', $application))->assertNotFound();
        $this->actingAs($candidate);
        $this->get(route('admin.jobs.edit', $job))->assertForbidden();
        $this->delete(route('admin.jobs.destroy', $job))->assertForbidden();
        $this->get(route('admin.applications.edit', $application))->assertForbidden();
    }

    public function test_employer_job_and_application_access_is_limited_to_their_company(): void
    {
        $company = $this->company('Hiring Company');
        $otherCompany = $this->company('Other Company');
        $ownJob = $this->job($company, 'Hiring role');
        $otherJob = $this->job($otherCompany, 'Other role');
        $candidate = User::factory()->create(['account_type' => 'candidate']);
        $ownApplication = JobApplication::create([
            'job_id' => $ownJob->id,
            'user_id' => $candidate->id,
            'status' => 'pending',
        ]);
        $otherApplication = JobApplication::create([
            'job_id' => $otherJob->id,
            'user_id' => User::factory()->create(['account_type' => 'candidate'])->id,
            'status' => 'pending',
        ]);
        $employer = User::factory()->create([
            'account_type' => 'employer',
            'company_id' => $company->id,
        ]);

        $this->actingAs($employer);
        $this->get(route('admin.jobs.index'))
            ->assertOk()
            ->assertSee('Hiring role')
            ->assertDontSee('Other role');
        $this->get(route('admin.jobs.edit', $otherJob))->assertNotFound();
        $this->put(route('admin.jobs.update', $otherJob), $this->jobInput($company->id, [
            'title' => 'Attempted takeover',
            'slug' => 'attempted-takeover',
        ]))->assertNotFound();
        $this->delete(route('admin.jobs.destroy', $otherJob))->assertNotFound();
        $this->get(route('admin.applications.index'))
            ->assertOk()
            ->assertSee('Hiring role')
            ->assertDontSee('Other role');
        $this->get(route('admin.applications.show', $ownApplication))->assertOk();
        $this->get(route('admin.applications.show', $otherApplication))->assertNotFound();
        $this->get(route('admin.companies.index'))->assertForbidden();

        $this->post(route('admin.jobs.store'), $this->jobInput($otherCompany->id, [
            'title' => 'Employer-created role',
            'slug' => 'employer-created-role',
        ]))->assertRedirect(route('admin.jobs.index'));
        $this->assertDatabaseHas('job_listings', [
            'slug' => 'employer-created-role',
            'company_id' => $company->id,
        ]);
    }

    public function test_trainer_can_manage_only_trainings_assigned_to_their_linked_profile(): void
    {
        [$trainerUser, $trainer] = $this->trainerAccount('trainer@example.test');
        [, $otherTrainer] = $this->trainerAccount('other-trainer@example.test');
        $ownedTraining = $this->training($trainer, 'Owned training');
        $otherTraining = $this->training($otherTrainer, 'Other trainer training');

        $this->actingAs($trainerUser);

        $this->get(route('trainer.dashboard'))->assertOk()->assertSee('TRAINER WORKSPACE');
        $this->get(route('trainer.trainings.index'))
            ->assertOk()
            ->assertSee($ownedTraining->title)
            ->assertDontSee($otherTraining->title);
        $this->get(route('trainer.trainings.edit', $otherTraining))->assertNotFound();
        $this->get(route('admin.trainings.index'))->assertForbidden();

        $this->put(route('trainer.trainings.update', $otherTraining), $this->trainingInput([
            'title' => 'Attempted takeover',
            'slug' => 'attempted-takeover',
        ]))->assertNotFound();

        $this->post(route('trainer.trainings.store'), $this->trainingInput([
            'title' => 'New trainer-owned training',
            'slug' => 'new-trainer-owned-training',
            'status' => 'published',
        ]))->assertRedirect(route('trainer.trainings.index'));

        $created = Training::where('slug', 'new-trainer-owned-training')->firstOrFail();
        $this->assertSame($trainer->id, $created->trainer_id);
        $this->assertSame('published', $created->status);

        $this->delete(route('trainer.trainings.destroy', $created))
            ->assertRedirect(route('trainer.trainings.index'));
        $this->assertDatabaseMissing('trainings', ['id' => $created->id]);
    }

    public function test_admin_can_link_a_trainer_login_and_gets_grouped_navigation(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin);
        $this->get(route('admin.users.create'))->assertOk()->assertSee('Trainer (20)')->assertSee('Administrator (100)');
        $this->post(route('admin.users.store'), [
            'name' => 'Assigned Trainer',
            'email' => 'assigned-trainer@example.test',
            'password' => 'trainer-password',
            'password_confirmation' => 'trainer-password',
            'role_id' => User::ROLE_TRAINER,
        ])->assertRedirect(route('admin.users.index'));

        $trainerUser = User::where('email', 'assigned-trainer@example.test')->firstOrFail();
        $this->assertSame(User::ROLE_TRAINER, $trainerUser->role_id);
        $this->assertFalse($trainerUser->is_admin);
        $this->post(route('admin.trainers.store'), [
            'name' => 'Assigned Trainer',
            'slug' => 'assigned-trainer',
            'role' => 'Trainer',
            'email' => 'assigned-trainer@example.test',
            'user_id' => $trainerUser->id,
            'is_active' => 1,
        ])->assertRedirect(route('admin.trainers.index'));

        $trainer = Trainer::where('user_id', $trainerUser->id)->firstOrFail();
        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('data-admin-nav-group', false)
            ->assertSee('<svg class="nav-icon"', false)
            ->assertSee('Jobs and companies');

        $this->actingAs($trainerUser)
            ->get(route('account.dashboard'))
            ->assertRedirect(route('trainer.dashboard'));
    }

    public function test_admin_role_assignment_keeps_numeric_and_legacy_access_flags_in_sync(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));

        $this->post(route('admin.users.store'), [
            'name' => 'Portal Administrator',
            'email' => 'portal-admin@example.test',
            'password' => 'secure-password',
            'password_confirmation' => 'secure-password',
            'role_id' => User::ROLE_ADMIN,
        ])->assertRedirect(route('admin.users.index'));

        $admin = User::where('email', 'portal-admin@example.test')->firstOrFail();
        $this->assertSame(User::ROLE_ADMIN, $admin->role_id);
        $this->assertSame('admin', $admin->account_type);
        $this->assertTrue($admin->is_admin);
        $this->assertTrue($admin->isAdmin());

        $this->put(route('admin.users.update', $admin), [
            'name' => $admin->name,
            'email' => $admin->email,
            'password' => '',
            'password_confirmation' => '',
            'role_id' => User::ROLE_USER,
        ])->assertRedirect(route('admin.users.index'));

        $admin->refresh();
        $this->assertSame(User::ROLE_USER, $admin->role_id);
        $this->assertSame('candidate', $admin->account_type);
        $this->assertFalse($admin->is_admin);
        $this->assertFalse($admin->isAdmin());
    }

    private function company(string $name): Company
    {
        return Company::create([
            'name' => $name,
            'slug' => str($name)->slug(),
            'is_active' => true,
        ]);
    }

    private function job(Company $company, string $title, string $status = 'published', ?Carbon $deadline = null): Job
    {
        return Job::create($this->jobInput($company->id, [
            'title' => $title,
            'slug' => str($title)->slug(),
            'status' => $status,
            'application_deadline' => $deadline?->toDateString(),
        ]));
    }

    private function jobInput(int $companyId, array $overrides = []): array
    {
        return array_replace([
            'company_id' => $companyId,
            'title' => 'Feature test role',
            'slug' => 'feature-test-role',
            'employment_type' => 'full_time',
            'workplace_type' => 'onsite',
            'location' => 'Kathmandu',
            'description' => 'A role for testing access boundaries.',
            'salary_currency' => 'NPR',
            'openings' => 1,
            'status' => 'published',
            'published_at' => now(),
        ], $overrides);
    }

    private function trainerAccount(string $email): array
    {
        $user = User::factory()->create([
            'account_type' => 'trainer',
            'email' => $email,
        ]);
        $trainer = Trainer::create([
            'user_id' => $user->id,
            'name' => $user->name,
            'slug' => str_replace(['@', '.'], '-', $email),
            'role' => 'Trainer',
            'email' => $email,
            'is_active' => true,
        ]);

        return [$user, $trainer];
    }

    private function training(Trainer $trainer, string $title): Training
    {
        return Training::create($this->trainingInput([
            'trainer_id' => $trainer->id,
            'title' => $title,
            'slug' => str($title)->slug(),
        ]));
    }

    private function trainingInput(array $overrides = []): array
    {
        return array_replace([
            'title' => 'Trainer event',
            'slug' => 'trainer-event',
            'starts_on' => today()->addWeek()->toDateString(),
            'ends_on' => today()->addWeek()->addDay()->toDateString(),
            'session_count' => 2,
            'timing' => '10 AM to 12 PM',
            'venue' => 'Online',
            'duration_hours' => 4,
            'status' => 'draft',
        ], $overrides);
    }
}
