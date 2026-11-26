<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TrainingMediaStorage
{
    private const DISK = 'training_media';

    public function delete(?string $path, string $owner): void
    {
        if (! $path) {
            return;
        }

        abort_unless($this->isOwnedBy($path, $owner), 404);

        $disk = Storage::disk(self::DISK);
        if ($disk->exists($path) && ! $disk->delete($path)) {
            throw new \RuntimeException('The training image could not be deleted.');
        }
    }

    public function preview(string $path, string $owner, string $originalName): StreamedResponse
    {
        abort_unless($this->isOwnedBy($path, $owner), 404);

        $disk = Storage::disk(self::DISK);
        abort_unless($disk->exists($path), 404);

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $contentType = match ($extension) {
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'gif' => 'image/gif',
            'webp' => 'image/webp',
            'bmp' => 'image/bmp',
            default => abort(404),
        };

        return $disk->response($path, $originalName, [
            'Cache-Control' => 'private, no-store',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
            'Content-Type' => $contentType,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function isOwnedBy(string $path, string $owner): bool
    {
        return in_array($owner, ['banners', 'trainers'], true)
            && str_starts_with($path, $owner.'/')
            && ! str_contains($path, '..')
            && ! str_contains($path, '\\');
    }
}
