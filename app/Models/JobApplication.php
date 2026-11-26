<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class JobApplication extends Model implements HasMedia
{
    use HasFactory;
    use InteractsWithMedia;

    public const STATUSES = ['pending', 'reviewing', 'shortlisted', 'rejected', 'accepted'];

    protected $fillable = [
        'job_id',
        'user_id',
        'status',
        'cover_letter',
        'resume_url',
        'resume_path',
        'resume_original_name',
        'submitted_at',
    ];

    protected function casts(): array
    {
        return ['submitted_at' => 'datetime'];
    }

    public function job(): BelongsTo
    {
        return $this->belongsTo(Job::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('application_resume')->useDisk('media')->singleFile();
    }

    public function resumeMedia(): ?Media
    {
        return $this->getFirstMedia('application_resume');
    }
}
