<?php

namespace App\Services\CareerPassport;

use App\Models\CareerAssessment;

interface CareerAssessmentProvider
{
    public function isConfigured(): bool;

    /**
     * @return array<string, mixed>
     */
    public function analyze(CareerAssessment $assessment): array;
}
