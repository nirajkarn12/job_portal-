<?php

namespace Tests\Feature;

use App\Models\JobCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminJobCategoryImageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        Storage::fake('media');
    }

    public function test_category_image_can_be_uploaded_displayed_and_removed(): void
    {
        $this->post(route('admin.job-categories.store'), [
            'name' => 'Healthcare',
            'image_file' => UploadedFile::fake()->image('healthcare.png'),
        ])->assertRedirect(route('admin.job-categories.index'));

        $category = JobCategory::where('slug', 'healthcare')->firstOrFail();
        $image = $category->imageMedia();
        $this->assertNotNull($image);
        Storage::disk('media')->assertExists($image->getPathRelativeToRoot());

        $imageUrl = route('job-categories.image', $category);
        $this->get($imageUrl)
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get(route('admin.job-categories.edit', $category))
            ->assertOk()
            ->assertSee($imageUrl)
            ->assertSee('Remove current image');
        $this->get(route('admin.job-categories.index'))
            ->assertOk()
            ->assertSee('Image for Healthcare')
            ->assertSee($imageUrl);
        $this->get(route('admin.job-categories.show', $category))
            ->assertOk()
            ->assertSee('resource-detail-category', false)
            ->assertSee($imageUrl);

        auth()->logout();
        $this->get('/')
            ->assertOk()
            ->assertSee('category-tile-image', false)
            ->assertSee($imageUrl);
        $this->get(route('jobs.index'))
            ->assertOk()
            ->assertSee('Healthcare')
            ->assertDontSee('filter-category-image', false)
            ->assertDontSee($imageUrl);

        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->put(route('admin.job-categories.update', $category), [
            'name' => $category->name,
            'slug' => $category->slug,
            'remove_image' => 1,
        ])->assertRedirect(route('admin.job-categories.index'));

        $category->refresh();
        $this->assertNull($category->imageMedia());
        Storage::disk('media')->assertMissing($image->getPathRelativeToRoot());
        $this->get($imageUrl)->assertNotFound();
        auth()->logout();
        $this->get('/')
            ->assertOk()
            ->assertSee('category-tile-icon', false)
            ->assertDontSee($imageUrl);
    }

    public function test_category_can_use_a_public_image_from_the_media_library(): void
    {
        $this->post(route('admin.media.store'), [
            'file' => UploadedFile::fake()->image('shared-category.png'),
            'visibility' => 'public',
        ])->assertRedirect(route('admin.media.index'));

        $source = auth()->user()->getFirstMedia('library');
        $this->post(route('admin.job-categories.store'), [
            'name' => 'Technology',
            'image_media_id' => $source->id,
        ])->assertRedirect(route('admin.job-categories.index'));

        $category = JobCategory::where('slug', 'technology')->firstOrFail();
        $image = $category->imageMedia();
        $this->assertNotNull($image);
        $this->assertNotSame($source->id, $image->id);
        $this->get(route('job-categories.image', $category))->assertOk();
    }
}
