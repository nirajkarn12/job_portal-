<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class Training extends Model implements HasMedia
{
    use HasFactory;
    use InteractsWithMedia;

    public const STATUSES = ['draft', 'published', 'closed'];

    protected $fillable = [
        'trainer_id',
        'title',
        'slug',
        'tagline',
        'summary_markdown',
        'starts_on',
        'ends_on',
        'session_count',
        'timing',
        'venue',
        'duration_hours',
        'registration_deadline',
        'seat_limit',
        'banner_url',
        'banner_path',
        'banner_original_name',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'registration_deadline' => 'date',
            'duration_hours' => 'decimal:2',
            'session_count' => 'integer',
            'seat_limit' => 'integer',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function trainer(): BelongsTo
    {
        return $this->belongsTo(Trainer::class);
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(TrainingRegistration::class);
    }

    public function activeRegistrations(): HasMany
    {
        return $this->registrations()->where('status', '!=', 'cancelled');
    }

    public function registrationIsOpen(): bool
    {
        if ($this->status !== 'published') {
            return false;
        }

        if ($this->registration_deadline && $this->registration_deadline->lt(today())) {
            return false;
        }

        $registrationCount = $this->active_registrations_count ?? $this->activeRegistrations()->count();

        return $this->seat_limit === null || $registrationCount < $this->seat_limit;
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('training_banner')->useDisk('media')->singleFile();
    }

    public function bannerMedia(): ?Media
    {
        return $this->getFirstMedia('training_banner');
    }
}
