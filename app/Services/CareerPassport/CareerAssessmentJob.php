<?php

namespace App\Services\CareerPassport;

use App\Models\CareerAssessment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

class CareerAssessmentJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;

    public int $timeout = 60;

    public int $backoff = 20;

    public function __construct(public readonly int $assessmentId) {}

    public function handle(CareerAssessmentProvider $provider): void
    {
        $assessment = CareerAssessment::query()->with('user.candidateProfile')->find($this->assessmentId);
        if (! $assessment || in_array($assessment->status, [
            CareerAssessment::STATUS_COMPLETED,
            CareerAssessment::STATUS_FAILED,
            CareerAssessment::STATUS_CANCELLED,
        ], true)) {
            return;
        }

        if (! $assessment->user?->candidateProfile?->hasCurrentAiProcessingConsent()) {
            $this->cancel($assessment);

            return;
        }

        if (! $provider->isConfigured()) {
            $assessment->forceFill([
                'status' => CareerAssessment::STATUS_FAILED,
                'failure_code' => 'provider_not_configured',
                'completed_at' => now(),
            ])->save();

            return;
        }

        $assessment->forceFill([
            'status' => CareerAssessment::STATUS_PROCESSING,
            'processing_started_at' => now(),
            'failure_code' => null,
        ])->save();

        $result = $provider->analyze($assessment);

        $assessment->refresh()->load('user.candidateProfile');
        if ($assessment->status === CareerAssessment::STATUS_CANCELLED
            || ! $assessment->user?->candidateProfile?->hasCurrentAiProcessingConsent()) {
            $this->cancel($assessment);

            return;
        }

        $assessment->forceFill([
            'status' => CareerAssessment::STATUS_COMPLETED,
            'result' => $result,
            'failure_code' => null,
            'completed_at' => now(),
        ])->save();
    }

    public function failed(Throwable $exception): void
    {
        $assessment = CareerAssessment::query()->find($this->assessmentId);
        if (! $assessment || $assessment->status === CareerAssessment::STATUS_CANCELLED) {
            return;
        }

        $assessment->forceFill([
            'status' => CareerAssessment::STATUS_FAILED,
            'failure_code' => 'analysis_failed',
            'completed_at' => now(),
        ])->save();

        Log::warning('Career assessment processing failed.', [
            'career_assessment_id' => $assessment->id,
            'exception' => $exception::class,
        ]);
    }

    private function cancel(CareerAssessment $assessment): void
    {
        $assessment->forceFill([
            'status' => CareerAssessment::STATUS_CANCELLED,
            'failure_code' => 'consent_withdrawn',
            'completed_at' => now(),
        ])->save();
    }
}
