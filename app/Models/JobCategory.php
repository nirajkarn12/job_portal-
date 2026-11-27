<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class JobCategory extends Model implements HasMedia
{
    use HasFactory;
    use InteractsWithMedia;

    protected $fillable = ['name', 'slug', 'description'];

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('category_image')->useDisk('media')->singleFile();
    }

    public function imageMedia(): ?Media
    {
        return $this->getFirstMedia('category_image');
    }

    public function jobs(): HasMany
    {
        return $this->hasMany(Job::class);
    }
}
