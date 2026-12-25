<?php

namespace Tests\Feature;

use App\Models\Trainer;
use App\Models\Training;
use App\Models\TrainingRegistration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TrainingManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        Storage::fake('media');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_admin_can_manage_trainers_and_training_banners(): void
    {
        $this->get(route('admin.trainers.create'))->assertOk()->assertSee('Trainer profile');
        $this->post(route('admin.trainers.store'), [
            'name' => 'Shweta Sherchan',
            'role' => 'Trainer',
            'is_active' => 1,
            'photo_file' => UploadedFile::fake()->image('trainer.png'),
        ])->assertRedirect(route('admin.trainers.index'));

        $trainer = Trainer::where('slug', 'shweta-sherchan')->firstOrFail();
        $trainerPhoto = $trainer->photoMedia();
        Storage::disk('media')->assertExists($trainerPhoto->getPathRelativeToRoot());
        $this->get(route('admin.trainers.photo', $trainer))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');
        $this->get(route('admin.trainers.show', $trainer))
            ->assertOk()
            ->assertSee('src="'.route('admin.trainers.photo', ['trainer' => $trainer, 'v' => $trainerPhoto->id]).'"', false);

        $this->get(route('admin.trainings.create'))->assertOk()->assertSee('Training details');
        $this->post(route('admin.trainings.store'), $this->trainingInput($trainer, [
            'banner_file' => UploadedFile::fake()->image('banner.jpg'),
        ]))->assertRedirect(route('admin.trainings.index'));

        $training = Training::where('slug', 'ai-tools-for-professionals')->firstOrFail();
        $banner = $training->bannerMedia();
        Storage::disk('media')->assertExists($banner->getPathRelativeToRoot());
        $this->get(route('admin.trainings.banner', $training))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/jpeg');
        $this->get(route('admin.trainings.show', $training))
            ->assertOk()
            ->assertSee('src="'.route('admin.trainings.banner', ['training' => $training, 'v' => $banner->id]).'"', false);

        $this->get(route('trainings.banner', $training))->assertOk();
        $this->get(route('trainers.photo', $trainer))->assertOk();

        $this->put(route('admin.trainings.update', $training), $this->trainingInput($trainer, [
            'title' => 'Updated AI tools training',
            'banner_file' => UploadedFile::fake()->image('replacement.png'),
        ]))->assertRedirect(route('admin.trainings.index'));

        $training->refresh();
        $this->assertSame('Updated AI tools training', $training->title);
        Storage::disk('media')->assertMissing($banner->getPathRelativeToRoot());
        Storage::disk('media')->assertExists($training->bannerMedia()->getPathRelativeToRoot());

        TrainingRegistration::create([
            'training_id' => $training->id,
            'name' => 'Registered Student',
            'email' => 'registered@example.test',
        ]);
        $this->from(route('admin.trainings.index'))
            ->delete(route('admin.trainings.destroy', $training))
            ->assertSessionHasErrors('resource');
        $this->from(route('admin.trainers.index'))
            ->delete(route('admin.trainers.destroy', $trainer))
            ->assertSessionHasErrors('resource');
    }

    public function test_public_media_can_be_reused_for_a_trainer_photo_and_training_banner(): void
    {
        $this->post(route('admin.media.store'), [
            'file' => UploadedFile::fake()->image('shared-training-image.png'),
            'visibility' => 'public',
        ])->assertRedirect(route('admin.media.index'));
        $media = auth()->user()->getFirstMedia('library');

        $this->post(route('admin.trainers.store'), [
            'name' => 'Library Trainer',
            'role' => 'Trainer',
            'is_active' => 1,
            'photo_media_id' => $media->id,
        ])->assertRedirect(route('admin.trainers.index'));
        $trainer = Trainer::where('slug', 'library-trainer')->firstOrFail();

        $this->post(route('admin.trainings.store'), $this->trainingInput($trainer, [
            'title' => 'Library Media Training',
            'slug' => 'library-media-training',
            'banner_media_id' => $media->id,
        ]))->assertRedirect(route('admin.trainings.index'));
        $training = Training::where('slug', 'library-media-training')->firstOrFail();

        $this->assertNotNull($trainer->photoMedia());
        $this->assertNotNull($training->bannerMedia());
        $this->assertNotSame($media->id, $trainer->photoMedia()->id);
        $this->assertNotSame($media->id, $training->bannerMedia()->id);
        $this->get(route('trainers.photo', $trainer))->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->get(route('trainings.banner', $training))->assertOk()->assertHeader('Content-Type', 'image/png');
    }

    public function test_training_edit_keeps_its_inactive_trainer_available(): void
    {
        $trainer = $this->createTrainer();
        $trainer->update(['is_active' => false]);
        $training = Training::create($this->trainingInput($trainer));

        $this->get(route('admin.trainings.edit', $training))
            ->assertOk()
            ->assertSee($trainer->name);
    }

    public function test_students_can_register_once_until_deadline_or_capacity_is_reached(): void
    {
        Carbon::setTestNow('2026-11-23 12:00:00');
        $trainer = $this->createTrainer();
        $training = Training::create($this->trainingInput($trainer, ['seat_limit' => 1]));

        $this->get(route('trainings.index'))->assertOk()->assertSee($training->title);
        $this->get(route('trainings.show', $training))
            ->assertOk()
            ->assertSee('Register for this training')
            ->assertSee('Training summary');

        $this->post(route('trainings.register', $training), [
            'name' => 'First Student',
            'email' => 'student@example.test',
            'phone' => '9800000000',
            'organization' => 'Example College',
        ])->assertRedirect(route('trainings.show', $training));

        $this->assertDatabaseHas('training_registrations', [
            'training_id' => $training->id,
            'email' => 'student@example.test',
            'status' => 'registered',
        ]);

        $this->from(route('trainings.show', $training))
            ->post(route('trainings.register', $training), [
                'name' => 'Duplicate Student',
                'email' => 'STUDENT@example.test',
            ])
            ->assertSessionHasErrors('email');

        $this->from(route('trainings.show', $training))
            ->post(route('trainings.register', $training), [
                'name' => 'Second Student',
                'email' => 'second@example.test',
            ])
            ->assertSessionHasErrors('registration');

        $training->registrations()->firstOrFail()->update(['status' => 'cancelled']);
        $this->post(route('trainings.register', $training), [
            'name' => 'Second Student',
            'email' => 'second@example.test',
        ])->assertRedirect(route('trainings.show', $training));

        $training->update(['registration_deadline' => '2026-11-22']);
        $this->from(route('trainings.show', $training))
            ->post(route('trainings.register', $training), [
                'name' => 'Late Student',
                'email' => 'late@example.test',
            ])
            ->assertSessionHasErrors('registration');

        Carbon::setTestNow();
    }

    public function test_public_training_hides_drafts_and_renders_markdown_without_raw_html(): void
    {
        $trainer = $this->createTrainer();
        $training = Training::create($this->trainingInput($trainer, [
            'summary_markdown' => "A **useful** course.\n\n<script>alert('unsafe')</script>\n\n[bad link](javascript:alert(1))",
        ]));

        $this->get(route('trainings.show', $training))
            ->assertOk()
            ->assertSee('<strong>useful</strong>', false)
            ->assertDontSee('<script>', false)
            ->assertDontSee('href="javascript:alert(1)"', false);

        $draft = Training::create($this->trainingInput($trainer, [
            'title' => 'Unpublished training',
            'slug' => 'unpublished-training',
            'status' => 'draft',
        ]));
        $this->get(route('trainings.show', $draft))->assertNotFound();
        $this->get(route('trainings.index'))->assertDontSee('Unpublished training');
    }

    public function test_admin_can_review_and_update_student_registrations(): void
    {
        $trainer = $this->createTrainer();
        $training = Training::create($this->trainingInput($trainer));
        $registration = TrainingRegistration::create([
            'training_id' => $training->id,
            'name' => 'Jordan Student',
            'email' => 'jordan@example.test',
        ]);

        $this->get(route('admin.training-registrations.index'))
            ->assertOk()
            ->assertSee('Jordan Student');
        $this->get(route('admin.training-registrations.edit', $registration))
            ->assertOk()
            ->assertSee('Student registration');
        $this->put(route('admin.training-registrations.update', $registration), [
            'training_id' => $training->id,
            'name' => 'Jordan Student',
            'email' => 'jordan@example.test',
            'status' => 'confirmed',
        ])->assertRedirect(route('admin.training-registrations.index'));
        $this->assertDatabaseHas('training_registrations', [
            'id' => $registration->id,
            'status' => 'confirmed',
        ]);
        $this->delete(route('admin.training-registrations.destroy', $registration))
            ->assertRedirect(route('admin.training-registrations.index'));
    }

    private function createTrainer(): Trainer
    {
        return Trainer::create([
            'name' => 'Shweta Sherchan',
            'slug' => 'shweta-sherchan',
            'role' => 'Trainer',
            'is_active' => true,
        ]);
    }

    private function trainingInput(Trainer $trainer, array $overrides = []): array
    {
        return array_replace([
            'trainer_id' => $trainer->id,
            'title' => 'AI Tools for Professionals',
            'slug' => 'ai-tools-for-professionals',
            'tagline' => 'Boost your productivity',
            'summary_markdown' => 'Training summary',
            'starts_on' => '2026-11-24',
            'ends_on' => '2026-11-26',
            'session_count' => 3,
            'timing' => '7:00 PM to 9:00 PM',
            'venue' => 'Virtually via Zoom',
            'duration_hours' => 6,
            'registration_deadline' => '2026-11-24',
            'status' => 'published',
        ], $overrides);
    }
}
