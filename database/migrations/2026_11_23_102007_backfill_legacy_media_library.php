<?php

use App\Models\Company;
use App\Models\JobApplication;
use App\Models\Trainer;
use App\Models\Training;
use App\Models\User;
use App\Models\WebsiteSetting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        foreach ($this->legacyCollections() as $legacy) {
            DB::table($legacy['table'])
                ->whereNotNull($legacy['path_column'])
                ->orderBy('id')
                ->get(['id', $legacy['path_column'], $legacy['name_column']])
                ->each(function (object $record) use ($legacy): void {
                    $path = $record->{$legacy['path_column']};
                    $disk = Storage::disk($legacy['disk']);
                    $mimeType = $this->mimeTypeForPath($path);
                    $originalName = $record->{$legacy['name_column']} ?: basename($path);

                    DB::table('media')->insert([
                        'model_type' => $legacy['model_type'],
                        'model_id' => $record->id,
                        'uuid' => (string) Str::uuid(),
                        'collection_name' => $legacy['collection'],
                        'name' => $originalName,
                        'file_name' => basename($path),
                        'mime_type' => $mimeType,
                        'disk' => $legacy['disk'],
                        'conversions_disk' => $legacy['disk'],
                        'size' => $disk->exists($path) ? $disk->size($path) : 0,
                        'manipulations' => '[]',
                        'custom_properties' => json_encode([
                            'visibility' => $legacy['visibility'],
                            'alt_text' => null,
                            'legacy_path' => $path,
                        ], JSON_THROW_ON_ERROR),
                        'generated_conversions' => '[]',
                        'responsive_images' => '[]',
                        'order_column' => 1,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                });
        }
    }

    public function down(): void
    {
        foreach ($this->legacyCollections() as $legacy) {
            $mediaRows = DB::table('media')
                ->where('model_type', $legacy['model_type'])
                ->where('collection_name', $legacy['collection'])
                ->get(['id', 'model_id', 'custom_properties']);

            foreach ($mediaRows as $media) {
                if (isset(json_decode($media->custom_properties, true)['legacy_path'])) {
                    DB::table('media')->where('id', $media->id)->delete();
                }
            }
        }
    }

    /**
     * @return array<int, array{
     *     table: string,
     *     path_column: string,
     *     name_column: string,
     *     model_type: class-string,
     *     collection: string,
     *     disk: string,
     *     visibility: string
     * }>
     */
    private function legacyCollections(): array
    {
        return [
            [
                'table' => 'companies',
                'path_column' => 'logo_path',
                'name_column' => 'logo_original_name',
                'model_type' => Company::class,
                'collection' => 'company_logo',
                'disk' => 'company_logos',
                'visibility' => 'public',
            ],
            [
                'table' => 'website_settings',
                'path_column' => 'logo_path',
                'name_column' => 'logo_original_name',
                'model_type' => WebsiteSetting::class,
                'collection' => 'website_logo',
                'disk' => 'website_logos',
                'visibility' => 'public',
            ],
            [
                'table' => 'trainers',
                'path_column' => 'photo_path',
                'name_column' => 'photo_original_name',
                'model_type' => Trainer::class,
                'collection' => 'trainer_photo',
                'disk' => 'training_media',
                'visibility' => 'public',
            ],
            [
                'table' => 'trainings',
                'path_column' => 'banner_path',
                'name_column' => 'banner_original_name',
                'model_type' => Training::class,
                'collection' => 'training_banner',
                'disk' => 'training_media',
                'visibility' => 'public',
            ],
            [
                'table' => 'users',
                'path_column' => 'resume_path',
                'name_column' => 'resume_original_name',
                'model_type' => User::class,
                'collection' => 'resume',
                'disk' => 'resumes',
                'visibility' => 'private',
            ],
            [
                'table' => 'job_applications',
                'path_column' => 'resume_path',
                'name_column' => 'resume_original_name',
                'model_type' => JobApplication::class,
                'collection' => 'application_resume',
                'disk' => 'resumes',
                'visibility' => 'private',
            ],
        ];
    }

    private function mimeTypeForPath(string $path): string
    {
        return match (strtolower(pathinfo($path, PATHINFO_EXTENSION))) {
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'gif' => 'image/gif',
            'webp' => 'image/webp',
            'bmp' => 'image/bmp',
            'pdf' => 'application/pdf',
            'doc' => 'application/msword',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'rtf' => 'application/rtf',
            'odt' => 'application/vnd.oasis.opendocument.text',
            'txt' => 'text/plain',
            default => 'application/octet-stream',
        };
    }
};
