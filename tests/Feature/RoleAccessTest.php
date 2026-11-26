<?php

namespace Tests\Feature;

use App\Models\Trainer;
use App\Models\Training;
use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_candidate_can_edit_only_their_own_profile_and_cannot_open_admin_or_trainer_workspaces(): void
    {
        $candidate = User::factory()->create(['account_type' => 'candidate']);
        $this->actingAs($candidate);

        $this->get(route('account.profile.edit'))->assertOk()->assertSee('Edit your profile');
        $this->get(route('admin.dashboard'))->assertForbidden();
        $this->get(route('trainer.dashboard'))->assertForbidden();

        $this->put(route('account.profile.update'), [
            'name' => 'Updated Candidate',
            'email' => $candidate->email,
            'account_type' => 'trainer',
            'is_admin' => 1,
        ])->assertRedirect(route('account.profile.edit'));

        $candidate->refresh();
        $this->assertSame('Updated Candidate', $candidate->name);
        $this->assertSame('candidate', $candidate->account_type);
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
            ->get(route('admin.jobs.index'))
            ->assertForbidden();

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
        $this->get(route('admin.users.create'))->assertOk()->assertSee('Trainer');
        $this->post(route('admin.users.store'), [
            'name' => 'Assigned Trainer',
            'email' => 'assigned-trainer@example.test',
            'password' => 'trainer-password',
            'password_confirmation' => 'trainer-password',
            'account_type' => 'trainer',
            'is_admin' => 0,
        ])->assertRedirect(route('admin.users.index'));

        $trainerUser = User::where('email', 'assigned-trainer@example.test')->firstOrFail();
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
