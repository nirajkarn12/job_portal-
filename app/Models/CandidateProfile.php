<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CandidateProfile extends Model
{
    protected $fillable = [
        'skills',
        'education',
        'experience',
        'career_interests',
        'ai_processing_consent_at',
        'ai_processing_consent_version',
    ];

    protected function casts(): array
    {
        return [
            'skills' => 'array',
            'education' => 'array',
            'experience' => 'array',
            'ai_processing_consent_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function hasCurrentAiProcessingConsent(): bool
    {
        return $this->ai_processing_consent_at !== null
            && $this->ai_processing_consent_version === config('ai.consent_version');
    }
}
