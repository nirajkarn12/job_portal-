<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class User extends Authenticatable implements HasMedia
{
    public const ROLE_USER = 10;

    public const ROLE_TRAINER = 20;

    public const ROLE_EMPLOYER = 30;

    public const ROLE_ADMIN = 100;

    /** @use HasFactory<UserFactory> */
    use HasFactory, InteractsWithMedia, Notifiable;

    protected static function booted(): void
    {
        static::deleting(function (User $user): void {
            foreach ($user->careerAssessments as $assessment) {
                $assessment->delete();
            }
        });
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role_id',
        'account_type',
        'company_id',
        'phone',
        'headline',
        'location',
        'bio',
        'resume_url',
        'resume_path',
        'resume_original_name',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
            'role_id' => 'integer',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->is_admin || $this->role_id === self::ROLE_ADMIN;
    }

    public function isEmployer(): bool
    {
        return ! $this->isAdmin()
            && ($this->role_id === self::ROLE_EMPLOYER || $this->account_type === 'employer');
    }

    public function isCandidate(): bool
    {
        return ! $this->isAdmin()
            && ! $this->isEmployer()
            && ! $this->isTrainer()
            && ($this->role_id === self::ROLE_USER || $this->account_type === 'candidate');
    }

    public function isTrainer(): bool
    {
        return ! $this->isAdmin()
            && ($this->role_id === self::ROLE_TRAINER || $this->account_type === 'trainer');
    }

    public function getRoleLabelAttribute(): string
    {
        return match (true) {
            $this->isAdmin() => 'Administrator',
            $this->isEmployer() => 'Employer',
            $this->isTrainer() => 'Trainer',
            default => 'Candidate',
        };
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('profile_photo')->useDisk('media')->singleFile();
        $this->addMediaCollection('resume')->useDisk('media')->singleFile();
        $this->addMediaCollection('library')->useDisk('media');
    }

    public function profilePhoto(): ?Media
    {
        return $this->getFirstMedia('profile_photo');
    }

    public function resumeMedia(): ?Media
    {
        return $this->getFirstMedia('resume');
    }

    public function applications(): HasMany
    {
        return $this->hasMany(JobApplication::class);
    }

    public function savedJobs(): BelongsToMany
    {
        return $this->belongsToMany(Job::class, 'saved_jobs')->withTimestamps();
    }

    public function trainingRegistrations(): HasMany
    {
        return $this->hasMany(TrainingRegistration::class);
    }

    public function trainer(): HasOne
    {
        return $this->hasOne(Trainer::class);
    }

    public function candidateProfile(): HasOne
    {
        return $this->hasOne(CandidateProfile::class);
    }

    public function careerAssessments(): HasMany
    {
        return $this->hasMany(CareerAssessment::class);
    }
}
