<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Job extends Model
{
    use HasFactory;

    protected $table = 'job_listings';

    public const EMPLOYMENT_TYPES = ['full_time', 'part_time', 'contract', 'internship', 'temporary'];

    public const WORKPLACE_TYPES = ['onsite', 'hybrid', 'remote'];

    public const SENIORITY_LEVELS = ['entry_level', 'junior', 'mid_level', 'senior', 'executive'];

    public const SALARY_PERIODS = ['hourly', 'daily', 'weekly', 'monthly', 'yearly'];

    public const STATUSES = ['draft', 'published', 'closed'];

    protected $fillable = [
        'company_id',
        'job_category_id',
        'title',
        'slug',
        'employment_type',
        'workplace_type',
        'location',
        'seniority_level',
        'experience_required',
        'salary_period',
        'description',
        'requirements',
        'responsibilities',
        'salary_min',
        'salary_max',
        'salary_currency',
        'openings',
        'status',
        'application_deadline',
        'published_at',
        'view_count',
    ];

    protected function casts(): array
    {
        return [
            'salary_min' => 'decimal:2',
            'salary_max' => 'decimal:2',
            'application_deadline' => 'date',
            'published_at' => 'datetime',
            'view_count' => 'integer',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(JobCategory::class, 'job_category_id');
    }

    public function applications(): HasMany
    {
        return $this->hasMany(JobApplication::class);
    }

    public function savedBy(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'saved_jobs')->withTimestamps();
    }
}
