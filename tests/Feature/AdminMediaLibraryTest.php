<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\User;
use App\Models\WebsiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminMediaLibraryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        Storage::fake('media');
    }

    public function test_public_library_image_can_be_reused_for_a_company(): void
    {
        $this->post(route('admin.media.store'), [
            'file' => UploadedFile::fake()->image('shared-logo.png'),
            'visibility' => 'public',
            'alt_text' => 'Shared company mark',
        ])->assertRedirect(route('admin.media.index'));

        $source = auth()->user()->getFirstMedia('library');
        Storage::disk('media')->assertExists($source->getPathRelativeToRoot());
        $this->get(route('admin.media.index'))->assertOk()->assertSee('shared-logo.png');

        $this->post(route('admin.companies.store'), [
            'name' => 'Library Company',
            'is_active' => 1,
            'logo_media_id' => $source->id,
        ])->assertRedirect(route('admin.companies.index'));

        $company = Company::where('slug', 'library-company')->firstOrFail();
        $logo = $company->logoMedia();
        $this->assertNotNull($logo);
        $this->assertNotSame($source->id, $logo->id);
        $this->get(route('companies.logo', ['company' => $company->slug]))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');

        $this->delete(route('admin.media.destroy', $source))
            ->assertRedirect(route('admin.media.index'));
        Storage::disk('media')->assertExists($logo->getPathRelativeToRoot());
    }

    public function test_private_documents_cannot_be_assigned_as_public_logos_or_served_to_guests(): void
    {
        $this->post(route('admin.media.store'), [
            'file' => UploadedFile::fake()->create('candidate.pdf', 128, 'application/pdf'),
            'visibility' => 'private',
        ])->assertRedirect(route('admin.media.index'));

        $document = auth()->user()->getFirstMedia('library');
        $this->assertSame('private', $document->getCustomProperty('visibility'));
        $this->get(route('admin.media.download', $document))->assertOk();

        $this->from(route('admin.companies.create'))
            ->post(route('admin.companies.store'), [
                'name' => 'Private File Company',
                'is_active' => 1,
                'logo_media_id' => $document->id,
            ])
            ->assertSessionHasErrors('logo_media_id');
        $this->assertDatabaseMissing('companies', ['slug' => 'private-file-company']);

        auth()->logout();
        $this->get(route('admin.media.download', $document))->assertRedirect(route('login'));
    }

    public function test_library_image_can_be_assigned_as_the_public_website_logo(): void
    {
        $this->post(route('admin.media.store'), [
            'file' => UploadedFile::fake()->image('portal-mark.webp'),
            'visibility' => 'public',
        ])->assertRedirect(route('admin.media.index'));

        $source = auth()->user()->getFirstMedia('library');
        $this->put(route('admin.website-settings.update'), [
            'site_name' => 'Media Portal',
            'logo_media_id' => $source->id,
        ])->assertRedirect(route('admin.website-settings.edit'));

        $settings = WebsiteSetting::findOrFail(1);
        $this->assertNotNull($settings->logoMedia());
        $this->assertNull($settings->logo_path);

        auth()->logout();
        $this->get(route('website.logo'))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/webp');
    }

    public function test_record_media_cannot_be_deleted_from_the_library_manager(): void
    {
        $this->post(route('admin.companies.store'), [
            'name' => 'Attached Logo Company',
            'is_active' => 1,
            'logo_file' => UploadedFile::fake()->image('attached-logo.png'),
        ])->assertRedirect(route('admin.companies.index'));
        $media = Company::where('slug', 'attached-logo-company')->firstOrFail()->logoMedia();

        $this->from(route('admin.media.index'))
            ->delete(route('admin.media.destroy', $media))
            ->assertSessionHasErrors('resource');
        Storage::disk('media')->assertExists($media->getPathRelativeToRoot());
    }

    public function test_public_visibility_is_rejected_for_non_image_uploads(): void
    {
        $this->from(route('admin.media.index'))
            ->post(route('admin.media.store'), [
                'file' => UploadedFile::fake()->create('not-an-image.pdf', 32, 'application/pdf'),
                'visibility' => 'public',
            ])
            ->assertSessionHasErrors('visibility');

        $this->assertDatabaseCount('media', 0);
    }

    public function test_invalid_php_upload_is_returned_as_a_validation_error(): void
    {
        $tempPath = tempnam(sys_get_temp_dir(), 'invalid-upload-');
        $this->assertNotFalse($tempPath);

        try {
            $upload = new \Symfony\Component\HttpFoundation\File\UploadedFile(
                $tempPath,
                'too-large.png',
                'image/png',
                UPLOAD_ERR_INI_SIZE,
                true,
            );

            $this->from(route('admin.media.index'))
                ->post(route('admin.media.store'), [
                    'file' => $upload,
                    'visibility' => 'public',
                ])
                ->assertSessionHasErrors('file');
        } finally {
            if (is_file($tempPath)) {
                unlink($tempPath);
            }
        }

        $this->assertDatabaseCount('media', 0);
    }
}
