<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class BlogPost extends Model implements HasMedia
{
    use InteractsWithMedia;

    public const STATUSES = ['draft', 'published'];

    protected $attributes = [
        'category_name' => 'HR Insider',
        'category_url' => 'https://merojob.com/blog/category/hr-insider',
        'view_count' => 0,
    ];

    protected $fillable = [
        'title',
        'slug',
        'excerpt',
        'body_markdown',
        'status',
        'published_at',
        'banner_url',
        'category_name',
        'category_url',
        'view_count',
    ];

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
            'view_count' => 'integer',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published')
            ->where(fn (Builder $dates) => $dates->whereNull('published_at')
                ->orWhere('published_at', '<=', now()));
    }

    public function isPubliclyVisible(): bool
    {
        return $this->status === 'published'
            && (! $this->published_at || $this->published_at->lte(now()));
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('blog_banner')->useDisk('media')->singleFile();
    }

    public function bannerMedia(): ?Media
    {
        return $this->getFirstMedia('blog_banner');
    }
}
