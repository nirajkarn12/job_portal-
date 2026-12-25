<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Job;
use App\Models\JobApplication;
use App\Models\JobCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountNotificationsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_candidate_and_employer_receive_notifications_when_candidate_applies(): void
    {
        [$company, $job, $employer, $candidate] = $this->createJobAndUsers();

        $this->actingAs($candidate)
            ->post(route('admin.jobs.apply', $job))
            ->assertRedirect();

        $candidateNotification = $candidate->notifications()->firstOrFail();
        $employerNotification = $employer->notifications()->firstOrFail();

        $this->assertSame('Application submitted', $candidateNotification->data['title']);
        $this->assertSame('New job application', $employerNotification->data['title']);
        $this->assertSame(route('admin.applications.show', $candidateNotification->data['application_id']), $candidateNotification->data['url']);

        $this->getJson(route('account.notifications.index'))
            ->assertOk()
            ->assertJsonPath('unread_count', 1)
            ->assertJsonPath('notifications.0.title', 'Application submitted');

        $this->postJson(route('account.notifications.read', $candidateNotification->id))
            ->assertOk()
            ->assertJsonPath('unread_count', 0);

        $this->assertNotNull($candidateNotification->fresh()->read_at);

        $this->actingAs($employer)
            ->postJson(route('account.notifications.read', $candidateNotification->id))
            ->assertNotFound();

        $this->assertSame(1, $employer->notifications()->count());
    }

    public function test_candidate_is_notified_when_application_status_changes(): void
    {
        [, $job, , $candidate] = $this->createJobAndUsers();
        $application = JobApplication::create([
            'job_id' => $job->id,
            'user_id' => $candidate->id,
            'status' => 'pending',
        ]);
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)
            ->put(route('admin.applications.update', $application), [
                'job_id' => $job->id,
                'user_id' => $candidate->id,
                'status' => 'shortlisted',
                'cover_letter' => 'Please consider my application.',
            ])
            ->assertRedirect(route('admin.applications.index'));

        $notification = $candidate->notifications()->firstOrFail();

        $this->assertSame('Application status updated', $notification->data['title']);
        $this->assertSame(
            "Your application for {$job->title} is now Shortlisted.",
            $notification->data['message'],
        );
    }

    private function createJobAndUsers(): array
    {
        $company = Company::create([
            'name' => 'Notification Company',
            'slug' => 'notification-company',
            'is_active' => true,
        ]);
        $category = JobCategory::create([
            'name' => 'Notification Jobs',
            'slug' => 'notification-jobs',
        ]);
        $job = Job::create([
            'company_id' => $company->id,
            'job_category_id' => $category->id,
            'title' => 'Notification Test Role',
            'slug' => 'notification-test-role',
            'employment_type' => 'full_time',
            'workplace_type' => 'onsite',
            'location' => 'Kathmandu',
            'description' => 'Test job description.',
            'salary_currency' => 'NPR',
            'openings' => 1,
            'status' => 'published',
            'published_at' => now(),
        ]);
        $employer = User::factory()->create([
            'account_type' => 'employer',
            'company_id' => $company->id,
        ]);
        $candidate = User::factory()->create(['account_type' => 'candidate']);

        return [$company, $job, $employer, $candidate];
    }
}
