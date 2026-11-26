<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class Company extends Model implements HasMedia
{
    use HasFactory;
    use InteractsWithMedia;

    protected $fillable = [
        'name',
        'slug',
        'email',
        'phone',
        'website',
        'industry',
        'company_size',
        'location',
        'address',
        'logo_url',
        'logo_path',
        'logo_original_name',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function jobs(): HasMany
    {
        return $this->hasMany(Job::class);
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('company_logo')->useDisk('media')->singleFile();
    }

    public function logoMedia(): ?Media
    {
        return $this->getFirstMedia('company_logo');
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
