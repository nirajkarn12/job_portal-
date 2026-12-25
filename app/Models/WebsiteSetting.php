<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class WebsiteSetting extends Model implements HasMedia
{
    use InteractsWithMedia;

    protected $fillable = [
        'site_name',
        'tagline',
        'hero_eyebrow',
        'hero_title',
        'logo_url',
        'logo_path',
        'logo_original_name',
        'meta_title',
        'meta_description',
        'meta_keywords',
        'contact_email',
        'contact_phone',
        'contact_address',
        'contact_map_location',
        'facebook_url',
        'instagram_url',
        'linkedin_url',
        'youtube_url',
        'x_url',
        'footer_text',
    ];

    public static function current(): static
    {
        return static::query()->find(1) ?? new static([
            'site_name' => 'Nepal Job Portal',
            'tagline' => 'Find the right opportunity for your next step.',
            'hero_eyebrow' => 'YOUR NEXT OPPORTUNITY STARTS HERE',
            'hero_title' => 'Find work that moves you forward.',
            'meta_title' => 'Find Jobs in Nepal',
            'meta_description' => 'Explore job opportunities across Nepal and connect with employers.',
            'contact_map_location' => 'Nepal',
        ]);
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('website_logo')->useDisk('media')->singleFile();
        $this->addMediaCollection('homepage_hero')->useDisk('media')->singleFile();
        $this->addMediaCollection('homepage_hero_foreground')->useDisk('media')->singleFile();
        $this->addMediaCollection('contact_page_banner')->useDisk('media')->singleFile();
        $this->addMediaCollection('blog_index_banner')->useDisk('media')->singleFile();
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        if (! function_exists('imagewebp')) {
            return;
        }

        $this->addMediaConversion('homepage-hero-webp')
            ->format('webp')
            ->quality(82)
            ->performOnCollections('homepage_hero')
            ->nonQueued();

        if ($media?->collection_name !== 'homepage_hero_foreground' || $media->mime_type !== 'image/gif') {
            $this->addMediaConversion('homepage-hero-foreground-webp')
                ->format('webp')
                ->quality(82)
                ->performOnCollections('homepage_hero_foreground')
                ->nonQueued();
        }
    }

    public function logoMedia(): ?Media
    {
        return $this->getFirstMedia('website_logo');
    }

    public function heroBannerMedia(): ?Media
    {
        return $this->getFirstMedia('homepage_hero');
    }

    public function heroForegroundMedia(): ?Media
    {
        return $this->getFirstMedia('homepage_hero_foreground');
    }

    public function contactPageBannerMedia(): ?Media
    {
        return $this->getFirstMedia('contact_page_banner') ?: $this->heroBannerMedia();
    }

    public function blogIndexBannerMedia(): ?Media
    {
        return $this->getFirstMedia('blog_index_banner') ?: $this->heroBannerMedia();
    }
}
