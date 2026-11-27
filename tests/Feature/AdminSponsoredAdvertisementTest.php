<?php

namespace Tests\Feature;

use App\Models\SponsoredAdvertisement;
use App\Models\User;
use App\Services\MediaLibraryStorage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminSponsoredAdvertisementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        Storage::fake('media');
    }

    public function test_admin_can_create_update_and_delete_a_linked_sponsored_banner(): void
    {
        $this->post(route('admin.sponsored-advertisements.store'), [
            'title' => 'Career sponsor',
            'position' => 'home_company_marquee',
            'link_url' => 'https://sponsor.example.test/careers',
            'sort_order' => 2,
            'is_active' => 1,
            'image_file' => UploadedFile::fake()->image('sponsor.png'),
        ])->assertRedirect(route('admin.sponsored-advertisements.index'));

        $advertisement = SponsoredAdvertisement::firstOrFail();
        $this->assertNotNull($advertisement->imageMedia());
        Storage::disk('media')->assertExists($advertisement->imageMedia()->getPathRelativeToRoot());

        $imageUrl = route('sponsored-advertisements.image', $advertisement);
        $this->get($imageUrl)
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get(route('admin.sponsored-advertisements.edit', $advertisement))
            ->assertOk()
            ->assertSee('https://sponsor.example.test/careers')
            ->assertSee($imageUrl);
        $this->get(route('admin.sponsored-advertisements.index'))
            ->assertOk()
            ->assertSee('Career sponsor')
            ->assertSee('Homepage company marquee');

        auth()->logout();
        $this->get('/')
            ->assertOk()
            ->assertSee('sponsored-ad-home_company_marquee', false)
            ->assertSee('https://sponsor.example.test/careers')
            ->assertSee($imageUrl)
            ->assertDontSee('employer-marquee', false);
        $this->get(route('jobs.index'))
            ->assertOk()
            ->assertDontSee('sponsored-ad-jobs_title_sidebar', false);

        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->put(route('admin.sponsored-advertisements.update', $advertisement), [
            'title' => 'Updated career sponsor',
            'position' => 'before_next_step',
            'link_url' => 'https://sponsor.example.test/updated',
            'sort_order' => 1,
            'is_active' => 0,
        ])->assertRedirect(route('admin.sponsored-advertisements.index'));

        $advertisement->refresh();
        $this->assertSame('before_next_step', $advertisement->position);
        $this->assertFalse($advertisement->is_active);
        $imagePath = $advertisement->imageMedia()->getPathRelativeToRoot();
        $this->delete(route('admin.sponsored-advertisements.destroy', $advertisement))
            ->assertRedirect(route('admin.sponsored-advertisements.index'));
        $this->assertDatabaseMissing('sponsored_advertisements', ['id' => $advertisement->id]);
        Storage::disk('media')->assertMissing($imagePath);
    }

    public function test_sponsors_render_in_the_jobs_banner_and_around_the_next_step_block(): void
    {
        $this->createAdvertisement('Jobs side sponsor', 'jobs_title_sidebar');
        $before = $this->createAdvertisement('Before next step sponsor', 'before_next_step');
        $after = $this->createAdvertisement('After next step sponsor', 'after_next_step');

        auth()->logout();
        $this->get(route('jobs.index'))
            ->assertOk()
            ->assertSee('sponsored-ad-jobs_title_sidebar', false)
            ->assertSee(route('sponsored-advertisements.image', SponsoredAdvertisement::where('title', 'Jobs side sponsor')->firstOrFail()));

        $response = $this->get('/');
        $response->assertOk()
            ->assertSee('sponsored-ad-before_next_step', false)
            ->assertSee('sponsored-ad-after_next_step', false)
            ->assertSee($before->title)
            ->assertSee($after->title);

        $html = $response->getContent();
        $this->assertLessThan(strpos($html, 'YOUR NEXT STEP'), strpos($html, 'Before next step sponsor'));
        $this->assertGreaterThan(strpos($html, 'YOUR NEXT STEP'), strpos($html, 'After next step sponsor'));
    }

    public function test_invalid_links_and_positions_are_rejected(): void
    {
        $this->from(route('admin.sponsored-advertisements.create'))
            ->post(route('admin.sponsored-advertisements.store'), [
                'title' => 'Invalid sponsor',
                'position' => 'unknown-position',
                'link_url' => 'javascript:alert(1)',
                'sort_order' => 0,
                'is_active' => 1,
                'image_file' => UploadedFile::fake()->image('sponsor.png'),
            ])
            ->assertSessionHasErrors(['position', 'link_url']);
    }

    private function createAdvertisement(string $title, string $position): SponsoredAdvertisement
    {
        $advertisement = SponsoredAdvertisement::create([
            'title' => $title,
            'position' => $position,
            'link_url' => 'https://sponsor.example.test',
            'sort_order' => 0,
            'is_active' => true,
        ]);
        app(MediaLibraryStorage::class)->store(
            $advertisement,
            UploadedFile::fake()->image('sponsor.png'),
            'sponsored_advertisement',
            'public',
        );

        return $advertisement;
    }
}
