<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Job;
use App\Models\JobCategory;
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
        $originalImageId = $advertisement->imageMedia()->id;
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
            'image_file' => UploadedFile::fake()->image('updated-sponsor.png'),
        ])->assertRedirect(route('admin.sponsored-advertisements.index'));

        $advertisement->refresh();
        $this->assertSame('before_next_step', $advertisement->position);
        $this->assertFalse($advertisement->is_active);
        $this->assertNotSame($originalImageId, $advertisement->imageMedia()->id);
        $this->get(route('admin.sponsored-advertisements.edit', $advertisement))
            ->assertOk()
            ->assertSee('src="'.route('sponsored-advertisements.image', [
                'sponsoredAdvertisement' => $advertisement,
                'v' => $advertisement->imageMedia()->id,
            ]).'"', false);
        $imagePath = $advertisement->imageMedia()->getPathRelativeToRoot();
        $this->delete(route('admin.sponsored-advertisements.destroy', $advertisement))
            ->assertRedirect(route('admin.sponsored-advertisements.index'));
        $this->assertDatabaseMissing('sponsored_advertisements', ['id' => $advertisement->id]);
        Storage::disk('media')->assertMissing($imagePath);
    }

    public function test_sponsors_render_in_jobs_banner_and_around_home_training_carousel(): void
    {
        $this->createAdvertisement('Jobs side sponsor', 'jobs_title_sidebar');
        $before = $this->createAdvertisement('Before next step sponsor', 'before_next_step');
        $after = $this->createAdvertisement('After next step sponsor', 'after_next_step');

        $this->get('/')
            ->assertOk()
            ->assertSee('sponsored-ad-before_next_step', false)
            ->assertSee('sponsored-ad-after_next_step', false);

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
        $trainingCarouselPosition = strpos($html, 'id="upcoming-trainings-heading"');
        $this->assertLessThan($trainingCarouselPosition, strpos($html, 'Before next step sponsor'));
        $this->assertGreaterThan($trainingCarouselPosition, strpos($html, 'After next step sponsor'));
    }

    public function test_homepage_location_and_latest_jobs_sidebar_positions_render(): void
    {
        $this->get(route('admin.sponsored-advertisements.create'))
            ->assertOk()
            ->assertSee('Homepage full-width location banner')
            ->assertSee('Homepage latest jobs right sidebar');

        $this->createAdvertisement('Location heading sponsor', 'home_location_heading');
        $this->createAdvertisement('Latest jobs sidebar sponsor', 'home_jobs_sidebar');

        $company = Company::create([
            'name' => 'Homepage Sponsor Test',
            'slug' => 'homepage-sponsor-test',
            'location' => 'Kathmandu',
            'is_active' => true,
        ]);
        $category = JobCategory::create([
            'name' => 'Sponsor Test Jobs',
            'slug' => 'sponsor-test-jobs',
        ]);
        Job::create([
            'company_id' => $company->id,
            'job_category_id' => $category->id,
            'title' => 'Homepage sponsor test job',
            'slug' => 'homepage-sponsor-test-job',
            'employment_type' => 'full_time',
            'workplace_type' => 'hybrid',
            'location' => 'Kathmandu',
            'description' => 'A published job used to display the location section.',
            'salary_currency' => 'NPR',
            'openings' => 1,
            'status' => 'published',
            'published_at' => now()->subHour(),
            'application_deadline' => now()->addMonth()->toDateString(),
        ]);

        auth()->logout();
        $response = $this->get('/');
        $response
            ->assertOk()
            ->assertSee('home-location-sponsored-slot', false)
            ->assertSee('sponsored-ad-home_location_heading', false)
            ->assertSee('Location heading sponsor')
            ->assertSee('home-sponsored-ad-sidebar', false)
            ->assertSee('sponsored-ad-home_jobs_sidebar', false)
            ->assertSee('Latest jobs sidebar sponsor');

        $html = $response->getContent();
        $sponsoredAdvertisementPosition = strpos($html, 'sponsored-ad-home_location_heading');
        $latestJobsPosition = strpos($html, '<h2 id="latest-jobs-heading">');
        $latestJobsLayoutPosition = strpos($html, '<section class="latest-opportunity-layout');
        $latestJobsLayoutEnd = strpos($html, '</section>', $latestJobsLayoutPosition);
        $sidebarAdvertisementPosition = strpos($html, 'class="home-sponsored-ad-sidebar"');
        $companySectionPosition = strpos($html, '<section class="portal-section home-company-section"');
        $this->assertNotFalse($sponsoredAdvertisementPosition);
        $this->assertNotFalse($latestJobsPosition);
        $this->assertNotFalse($latestJobsLayoutPosition);
        $this->assertNotFalse($latestJobsLayoutEnd);
        $this->assertNotFalse($sidebarAdvertisementPosition);
        $this->assertNotFalse($companySectionPosition);
        $this->assertLessThan($latestJobsPosition, $sponsoredAdvertisementPosition);
        $this->assertGreaterThan($latestJobsLayoutPosition, $sidebarAdvertisementPosition);
        $this->assertLessThan($latestJobsLayoutEnd, $sidebarAdvertisementPosition);
        $this->assertLessThan($companySectionPosition, $latestJobsLayoutEnd);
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
