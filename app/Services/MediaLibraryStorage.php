<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MediaLibraryStorage
{
    private const IMAGE_MIME_TYPES = [
        'image/jpeg',
        'image/png',
        'image/gif',
        'image/webp',
        'image/bmp',
    ];

    public function publicImages(): Collection
    {
        return Media::query()
            ->where('collection_name', 'library')
            ->where('custom_properties->visibility', 'public')
            ->whereIn('mime_type', self::IMAGE_MIME_TYPES)
            ->latest()
            ->limit(100)
            ->get();
    }

    public function store(
        HasMedia $model,
        UploadedFile $file,
        string $collection,
        string $visibility,
        ?string $altText = null,
    ): Media {
        $this->clear($model, $collection);

        return $model->addMedia($file)
            ->usingName($this->safeOriginalName($file))
            ->withCustomProperties([
                'visibility' => $visibility,
                'alt_text' => $altText,
            ])
            ->toMediaCollection($collection, 'media');
    }

    public function storeInLibrary(
        HasMedia $model,
        UploadedFile $file,
        string $visibility,
        ?string $altText = null,
    ): Media {
        return $model->addMedia($file)
            ->usingName($this->safeOriginalName($file))
            ->withCustomProperties([
                'visibility' => $visibility,
                'alt_text' => $altText,
            ])
            ->toMediaCollection('library', 'media');
    }

    public function copyLibraryImage(Media $source, HasMedia $model, string $collection): Media
    {
        abort_unless(
            $source->collection_name === 'library' && $this->isPublicImage($source),
            404,
        );
        $this->clear($model, $collection);

        return $source->copy($model, $collection, 'media');
    }

    public function clear(HasMedia $model, string $collection): void
    {
        foreach ($model->getMedia($collection) as $media) {
            $legacyPath = $media->getCustomProperty('legacy_path');
            if (is_string($legacyPath) && $legacyPath !== '') {
                $this->deleteLegacyFile($media, $legacyPath);
            }
        }

        $model->clearMediaCollection($collection);
    }

    public function preview(Media $media, bool $public = false, ?string $conversionName = null): StreamedResponse
    {
        abort_unless($this->isSafeImage($media), 404);
        if ($public) {
            abort_unless($this->isPublicImage($media), 404);
        }

        $disk = Storage::disk($media->disk);
        $path = $this->pathFor($media);
        $contentType = $media->mime_type;

        if ($conversionName && $media->hasGeneratedConversion($conversionName)) {
            $conversionPath = $media->getPathRelativeToRoot($conversionName);
            if ($disk->exists($conversionPath)) {
                $path = $conversionPath;
                $contentType = 'image/webp';
            }
        }

        abort_unless($disk->exists($path), 404);

        return $disk->response($path, $media->name, [
            'Cache-Control' => $public ? 'public, max-age=86400' : 'private, no-store',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
            'Content-Type' => $contentType,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function download(Media $media): StreamedResponse
    {
        abort_unless(in_array($media->disk, $this->allowedDisks(), true), 404);

        $disk = Storage::disk($media->disk);
        $path = $this->pathFor($media);
        abort_unless($disk->exists($path), 404);

        return $disk->download($path, $media->name, [
            'Cache-Control' => 'private, no-store',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function delete(Media $media): void
    {
        $legacyPath = $media->getCustomProperty('legacy_path');
        if (is_string($legacyPath) && $legacyPath !== '') {
            $this->deleteLegacyFile($media, $legacyPath);
        }

        $media->delete();
    }

    public function isPublicImage(Media $media): bool
    {
        return $media->getCustomProperty('visibility') === 'public'
            && in_array($media->mime_type, self::IMAGE_MIME_TYPES, true);
    }

    public function safeOriginalName(UploadedFile $file): string
    {
        $name = basename(str_replace('\\', '/', $file->getClientOriginalName()));
        $name = preg_replace('/[\x00-\x1F\x7F]/u', '_', $name) ?: 'media-file';

        return Str::limit($name, 255, '');
    }

    private function isSafeImage(Media $media): bool
    {
        return in_array($media->disk, $this->allowedDisks(), true)
            && in_array($media->mime_type, self::IMAGE_MIME_TYPES, true);
    }

    private function pathFor(Media $media): string
    {
        $legacyPath = $media->getCustomProperty('legacy_path');

        return is_string($legacyPath) && $legacyPath !== ''
            ? $legacyPath
            : $media->getPathRelativeToRoot();
    }

    private function deleteLegacyFile(Media $media, string $path): void
    {
        abort_unless(in_array($media->disk, $this->allowedDisks(), true) && $this->isSafePath($path), 404);

        if (Media::query()
            ->where('disk', $media->disk)
            ->where('custom_properties->legacy_path', $path)
            ->where('id', '!=', $media->id)
            ->exists()) {
            return;
        }

        $disk = Storage::disk($media->disk);
        if ($disk->exists($path) && ! $disk->delete($path)) {
            throw new \RuntimeException('The legacy media file could not be deleted.');
        }
    }

    private function isSafePath(string $path): bool
    {
        return $path !== ''
            && ! str_contains($path, '..')
            && ! str_contains($path, '\\')
            && ! str_starts_with($path, '/');
    }

    private function allowedDisks(): array
    {
        return ['media', 'company_logos', 'training_media', 'website_logos', 'resumes'];
    }
}
