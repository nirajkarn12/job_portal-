<?php

namespace Tests\Feature;

use App\Models\CareerAssessment;
use App\Models\User;
use App\Services\CareerPassport\CareerAssessmentJob;
use App\Services\CareerPassport\CareerAssessmentProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CareerPassportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake('media');
    }

    public function test_candidate_can_view_career_passport_with_an_unconfigured_provider(): void
    {
        $candidate = User::factory()->create(['account_type' => 'candidate']);

        $this->actingAs($candidate)
            ->get(route('account.career-passport'))
            ->assertOk()
            ->assertSee('Career Passport')
            ->assertSee('OpenAI analysis is not configured yet');
    }

    public function test_assessment_requires_current_consent(): void
    {
        $candidate = User::factory()->create(['account_type' => 'candidate']);

        $this->actingAs($candidate)
            ->post(route('account.career-passport.assessments.store'), [
                'source' => 'upload',
                'resume_file' => UploadedFile::fake()->createWithContent(
                    'resume.pdf',
                    "%PDF-1.4\n%%EOF",
                ),
            ])
            ->assertSessionHasErrors('source');

        $this->assertDatabaseMissing('career_assessments', ['user_id' => $candidate->id]);
    }

    public function test_candidate_can_queue_a_pdf_assessment_and_delete_it(): void
    {
        Queue::fake();

        $candidate = User::factory()->create([
            'account_type' => 'candidate',
            'headline' => 'Laravel Developer',
        ]);
        $candidate->candidateProfile()->create([
            'skills' => ['Laravel'],
            'education' => [],
            'experience' => [],
            'career_interests' => 'Backend development',
            'ai_processing_consent_at' => now(),
            'ai_processing_consent_version' => (string) config('ai.consent_version'),
        ]);

        $provider = $this->mock(CareerAssessmentProvider::class);
        $provider->shouldReceive('isConfigured')->andReturn(true);

        $this->actingAs($candidate)
            ->post(route('account.career-passport.assessments.store'), [
                'source' => 'upload',
                'resume_file' => UploadedFile::fake()->createWithContent(
                    'resume.pdf',
                    "%PDF-1.4\n%%EOF",
                ),
            ])
            ->assertRedirect(route('account.career-passport'))
            ->assertSessionHas('status');

        $assessment = CareerAssessment::query()->where('user_id', $candidate->id)->firstOrFail();
        $this->assertSame(CareerAssessment::STATUS_PENDING, $assessment->status);
        $this->assertNotNull($assessment->resumeMedia());
        Queue::assertPushed(CareerAssessmentJob::class, fn (CareerAssessmentJob $job): bool =>
            $job->assessmentId === $assessment->id
        );

        $this->delete(route('account.career-passport.assessments.destroy', $assessment))
            ->assertRedirect(route('account.career-passport'));

        $this->assertDatabaseMissing('career_assessments', ['id' => $assessment->id]);
    }

    public function test_candidate_cannot_delete_another_candidates_assessment(): void
    {
        $owner = User::factory()->create(['account_type' => 'candidate']);
        $otherCandidate = User::factory()->create(['account_type' => 'candidate']);
        $assessment = $owner->careerAssessments()->create([
            'status' => CareerAssessment::STATUS_PENDING,
            'resume_sha256' => str_repeat('a', 64),
            'provider' => 'openai',
            'model' => 'test-model',
        ]);

        $this->actingAs($otherCandidate)
            ->delete(route('account.career-passport.assessments.destroy', $assessment))
            ->assertNotFound();

        $this->assertDatabaseHas('career_assessments', ['id' => $assessment->id]);
    }

    public function test_withdrawing_consent_cancels_pending_assessments(): void
    {
        $candidate = User::factory()->create(['account_type' => 'candidate']);
        $candidate->candidateProfile()->create([
            'skills' => [],
            'education' => [],
            'experience' => [],
            'career_interests' => null,
            'ai_processing_consent_at' => now(),
            'ai_processing_consent_version' => (string) config('ai.consent_version'),
        ]);
        $assessment = $candidate->careerAssessments()->create([
            'status' => CareerAssessment::STATUS_PENDING,
            'resume_sha256' => str_repeat('b', 64),
            'provider' => 'openai',
            'model' => 'test-model',
        ]);

        $this->actingAs($candidate)
            ->post(route('account.career-passport.consent'), ['enabled' => false])
            ->assertRedirect(route('account.career-passport'));

        $assessment->refresh();
        $this->assertSame(CareerAssessment::STATUS_CANCELLED, $assessment->status);
        $this->assertSame('consent_withdrawn', $assessment->failure_code);
    }
}
