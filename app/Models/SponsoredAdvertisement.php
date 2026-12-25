<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class SponsoredAdvertisement extends Model implements HasMedia
{
    use InteractsWithMedia;

    public const POSITIONS = [
        'home_company_marquee' => 'Homepage company marquee',
        'home_location_heading' => 'Homepage full-width location banner',
        'home_jobs_sidebar' => 'Homepage latest jobs right sidebar',
        'jobs_title_sidebar' => 'Jobs title banner side',
        'before_next_step' => 'Above Your Next Step',
        'after_next_step' => 'Below Your Next Step',
    ];

    protected $fillable = ['title', 'position', 'link_url', 'sort_order', 'is_active'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('sponsored_advertisement')->useDisk('media')->singleFile();
    }

    public function imageMedia(): ?Media
    {
        return $this->getFirstMedia('sponsored_advertisement');
    }

    public function getPositionLabelAttribute(): string
    {
        return self::POSITIONS[$this->position] ?? $this->position;
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
