<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class WebsiteLogoStorage
{
    private const DISK = 'website_logos';

    public function delete(?string $path): void
    {
        if (! $path) {
            return;
        }

        abort_unless($this->isWebsiteLogo($path), 404);

        $disk = Storage::disk(self::DISK);
        if ($disk->exists($path) && ! $disk->delete($path)) {
            throw new \RuntimeException('The website logo could not be deleted.');
        }
    }

    public function preview(string $path, string $originalName, bool $public = false): StreamedResponse
    {
        abort_unless($this->isWebsiteLogo($path), 404);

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
            'Cache-Control' => $public ? 'public, max-age=86400' : 'private, no-store',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
            'Content-Type' => $contentType,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function isWebsiteLogo(string $path): bool
    {
        return str_starts_with($path, 'website/')
            && ! str_contains($path, '..')
            && ! str_contains($path, '\\');
    }
}
