<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Job;
use App\Models\JobCategory;
use App\Models\LocationImage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminLocationImageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        Storage::fake('media');
    }

    public function test_admin_can_upload_and_remove_a_homepage_location_image(): void
    {
        $company = Company::create([
            'name' => 'Location Image Employer',
            'slug' => 'location-image-employer',
            'location' => 'Kathmandu',
            'is_active' => true,
        ]);
        $category = JobCategory::create(['name' => 'Location Image Jobs', 'slug' => 'location-image-jobs']);
        Job::create([
            'company_id' => $company->id,
            'job_category_id' => $category->id,
            'title' => 'Kathmandu Vacancy',
            'slug' => 'kathmandu-vacancy',
            'employment_type' => 'full_time',
            'workplace_type' => 'hybrid',
            'location' => 'Kathmandu',
            'description' => 'A role based in Kathmandu.',
            'openings' => 1,
            'status' => 'published',
            'published_at' => now()->subHour(),
            'application_deadline' => now()->addMonth()->toDateString(),
        ]);

        $this->post(route('admin.location-images.store'), [
            'name' => ' Kathmandu ',
            'image_file' => UploadedFile::fake()->image('kathmandu.png'),
        ])->assertRedirect(route('admin.location-images.index'));

        $locationImage = LocationImage::where('name', 'Kathmandu')->firstOrFail();
        $image = $locationImage->imageMedia();
        $this->assertNotNull($image);
        Storage::disk('media')->assertExists($image->getPathRelativeToRoot());

        $imageUrl = route('location-images.image', $locationImage);
        $this->get($imageUrl)
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get(route('admin.location-images.edit', $locationImage))
            ->assertOk()
            ->assertSee($imageUrl)
            ->assertSee('Remove current image');
        $this->get(route('admin.location-images.index'))
            ->assertOk()
            ->assertSee('Image for Kathmandu')
            ->assertSee($imageUrl);

        auth()->logout();
        $this->get('/')
            ->assertOk()
            ->assertSee('home-location-image', false)
            ->assertSee($imageUrl);

        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->put(route('admin.location-images.update', $locationImage), [
            'name' => $locationImage->name,
            'remove_image' => 1,
        ])->assertRedirect(route('admin.location-images.index'));

        $locationImage->refresh();
        $this->assertNull($locationImage->imageMedia());
        Storage::disk('media')->assertMissing($image->getPathRelativeToRoot());
        $this->get($imageUrl)->assertNotFound();

        auth()->logout();
        $this->get('/')
            ->assertOk()
            ->assertSee('home-location-image-fallback', false)
            ->assertDontSee($imageUrl);
    }
}
