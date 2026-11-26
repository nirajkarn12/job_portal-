<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Job;
use App\Models\JobApplication;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminResumeAttachmentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        Storage::fake('media');
    }

    public function test_application_resume_upload_can_be_downloaded_replaced_and_removed(): void
    {
        $job = $this->createJob();
        $candidate = User::factory()->create(['account_type' => 'candidate']);

        $this->post(route('admin.applications.store'), [
            'job_id' => $job->id,
            'user_id' => $candidate->id,
            'status' => 'pending',
            'resume_file' => UploadedFile::fake()->create('candidate-resume.pdf', 128, 'application/pdf'),
        ])->assertRedirect(route('admin.applications.index'));

        $application = JobApplication::where('job_id', $job->id)->firstOrFail();
        $originalMedia = $application->resumeMedia();

        $this->assertSame('candidate-resume.pdf', $originalMedia->name);
        $this->assertSame('private', $originalMedia->getCustomProperty('visibility'));
        Storage::disk('media')->assertExists($originalMedia->getPathRelativeToRoot());
        $this->get(route('admin.applications.resume', $application))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->put(route('admin.applications.update', $application), [
            'job_id' => $job->id,
            'user_id' => $candidate->id,
            'status' => 'reviewing',
            'resume_file' => UploadedFile::fake()->create('new-resume.docx', 128, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'),
        ])->assertRedirect(route('admin.applications.index'));

        $application->refresh();
        $replacementMedia = $application->resumeMedia();
        $this->assertNotSame($originalMedia->id, $replacementMedia->id);
        Storage::disk('media')->assertMissing($originalMedia->getPathRelativeToRoot());
        Storage::disk('media')->assertExists($replacementMedia->getPathRelativeToRoot());

        $this->delete(route('admin.applications.destroy', $application))
            ->assertRedirect(route('admin.applications.index'));
        Storage::disk('media')->assertMissing($replacementMedia->getPathRelativeToRoot());
    }

    public function test_user_resume_can_be_uploaded_and_removed(): void
    {
        $this->post(route('admin.users.store'), [
            'name' => 'Resume Candidate',
            'email' => 'resume@example.test',
            'password' => 'A-secure-password-123',
            'password_confirmation' => 'A-secure-password-123',
            'account_type' => 'candidate',
            'is_admin' => 0,
            'resume_file' => UploadedFile::fake()->image('portfolio.png'),
        ])->assertRedirect(route('admin.users.index'));

        $candidate = User::where('email', 'resume@example.test')->firstOrFail();
        $resumeMedia = $candidate->resumeMedia();
        $this->assertSame('portfolio.png', $resumeMedia->name);
        $this->assertSame('private', $resumeMedia->getCustomProperty('visibility'));
        Storage::disk('media')->assertExists($resumeMedia->getPathRelativeToRoot());

        $this->get(route('admin.users.resume', $candidate))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->put(route('admin.users.update', $candidate), [
            'name' => $candidate->name,
            'email' => $candidate->email,
            'password' => '',
            'password_confirmation' => '',
            'account_type' => 'candidate',
            'is_admin' => 0,
            'remove_resume' => 1,
        ])->assertRedirect(route('admin.users.index'));

        $candidate->refresh();
        $this->assertNull($candidate->resume_path);
        Storage::disk('media')->assertMissing($resumeMedia->getPathRelativeToRoot());
    }

    public function test_executable_files_are_rejected_as_resumes(): void
    {
        $job = $this->createJob();
        $candidate = User::factory()->create(['account_type' => 'candidate']);

        $this->from(route('admin.applications.create'))
            ->post(route('admin.applications.store'), [
                'job_id' => $job->id,
                'user_id' => $candidate->id,
                'status' => 'pending',
                'resume_file' => UploadedFile::fake()->create('resume.php', 10, 'application/x-php'),
            ])
            ->assertSessionHasErrors('resume_file');

        $this->assertDatabaseCount('job_applications', 0);

        $this->from(route('admin.applications.create'))
            ->post(route('admin.applications.store'), [
                'job_id' => $job->id,
                'user_id' => $candidate->id,
                'status' => 'pending',
                'resume_file' => UploadedFile::fake()->create('oversized-resume.pdf', 10241, 'application/pdf'),
            ])
            ->assertSessionHasErrors('resume_file');

        $this->assertDatabaseCount('job_applications', 0);
    }

    private function createJob(): Job
    {
        $company = Company::create(['name' => 'Attachment Company', 'slug' => 'attachment-company']);

        return Job::create([
            'company_id' => $company->id,
            'title' => 'Resume Tester',
            'slug' => 'resume-tester',
            'employment_type' => 'full_time',
            'workplace_type' => 'remote',
            'location' => 'Nepal',
            'description' => 'Test resume handling.',
            'salary_currency' => 'NPR',
            'openings' => 1,
            'status' => 'published',
        ]);
    }
}
