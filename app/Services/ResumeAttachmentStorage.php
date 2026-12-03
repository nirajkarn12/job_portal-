<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ResumeAttachmentStorage
{
    private const DISK = 'resumes';

    public function delete(?string $path, string $owner): void
    {
        if ($path === null || $path === '') {
            return;
        }

        abort_unless($this->belongsToOwner($path, $owner), 404);

        $disk = Storage::disk(self::DISK);
        if ($disk->exists($path) && ! $disk->delete($path)) {
            throw new \RuntimeException('The stored resume file could not be deleted.');
        }
    }

    public function download(string $path, string $owner, string $originalName): StreamedResponse
    {
        abort_unless($this->belongsToOwner($path, $owner), 404);

        $disk = Storage::disk(self::DISK);
        abort_unless($disk->exists($path), 404);

        return $disk->download($path, $originalName, [
            'Cache-Control' => 'private, no-store',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function copyToApplications(string $path, string $owner): string
    {
        abort_unless($this->belongsToOwner($path, $owner), 404);

        $disk = Storage::disk(self::DISK);
        abort_unless($disk->exists($path), 404);

        $extension = preg_replace('/[^a-zA-Z0-9]/', '', pathinfo($path, PATHINFO_EXTENSION));
        $destination = 'applications/'.Str::uuid().($extension !== '' ? '.'.$extension : '');
        if (! $disk->copy($path, $destination)) {
            throw new \RuntimeException('The resume could not be copied to the application.');
        }

        return $destination;
    }

    private function belongsToOwner(string $path, string $owner): bool
    {
        return in_array($owner, ['applications', 'users'], true)
            && str_starts_with($path, $owner.'/')
            && ! str_contains($path, '..')
            && ! str_contains($path, '\\');
    }
}
