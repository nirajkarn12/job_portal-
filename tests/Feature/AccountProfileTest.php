<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AccountProfileTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake('media');
    }

    public function test_member_can_update_profile_photo_and_change_password(): void
    {
        $account = User::factory()->create([
            'password' => Hash::make('current-password'),
        ]);

        $this->actingAs($account)
            ->get(route('account.profile.edit'))
            ->assertOk()
            ->assertSee('Profile photo')
            ->assertSee('Change password');

        $this->put(route('account.profile.update'), [
            'name' => 'Updated Member',
            'email' => $account->email,
            'current_password' => 'current-password',
            'password' => 'new-secure-password',
            'password_confirmation' => 'new-secure-password',
            'profile_photo_file' => UploadedFile::fake()->image('profile.png'),
        ])->assertRedirect(route('account.profile.edit'));

        $account->refresh();
        $this->assertSame('Updated Member', $account->name);
        $this->assertTrue(Hash::check('new-secure-password', $account->password));
        $this->assertSame('profile.png', $account->profilePhoto()?->name);

        $this->get(route('account.profile.photo'))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');
    }

    public function test_password_change_requires_the_correct_current_password(): void
    {
        $account = User::factory()->create([
            'password' => Hash::make('current-password'),
        ]);
        $originalName = $account->name;

        $this->actingAs($account)
            ->put(route('account.profile.update'), [
                'name' => 'Must Not Be Saved',
                'email' => $account->email,
                'current_password' => 'incorrect-password',
                'password' => 'new-secure-password',
                'password_confirmation' => 'new-secure-password',
            ])
            ->assertSessionHasErrors('current_password');

        $this->assertSame($originalName, $account->fresh()->name);
        $this->assertTrue(Hash::check('current-password', $account->fresh()->password));
    }

    public function test_current_password_is_ignored_when_no_new_password_is_provided(): void
    {
        $account = User::factory()->create([
            'password' => Hash::make('current-password'),
        ]);

        $this->actingAs($account)
            ->put(route('account.profile.update'), [
                'name' => 'Updated Without Password Change',
                'email' => $account->email,
                'current_password' => 'current-password',
            ])
            ->assertRedirect(route('account.profile.edit'))
            ->assertSessionHasNoErrors();

        $this->assertSame('Updated Without Password Change', $account->fresh()->name);
        $this->assertTrue(Hash::check('current-password', $account->fresh()->password));
    }

    public function test_candidate_can_save_career_details_and_revoke_ai_processing_consent(): void
    {
        $candidate = User::factory()->create(['account_type' => 'candidate']);
        $profileData = [
            'skills' => ['Laravel', 'SQL'],
            'education' => [[
                'institution' => 'Tribhuvan University',
                'qualification' => 'Bachelor',
                'field_of_study' => 'Computer Science',
                'start_year' => '2020',
                'end_year' => '2024',
            ]],
            'experience' => [[
                'job_title' => 'Developer',
                'employer' => 'Example Company',
                'location' => 'Kathmandu',
                'started_on' => '2024-01-01',
                'ended_on' => '',
                'current' => '1',
                'description' => 'Builds web applications.',
            ]],
            'career_interests' => 'Backend engineering',
            'ai_processing_consent' => '1',
        ];
        $baseData = ['name' => $candidate->name, 'email' => $candidate->email];

        $this->actingAs($candidate)
            ->put(route('account.profile.update'), $baseData + ['candidate_profile' => $profileData])
            ->assertRedirect(route('account.profile.edit'));

        $profile = $candidate->fresh()->candidateProfile;
        $this->assertSame(['Laravel', 'SQL'], $profile->skills);
        $this->assertSame('Tribhuvan University', $profile->education[0]['institution']);
        $this->assertSame('Developer', $profile->experience[0]['job_title']);
        $this->assertSame('Backend engineering', $profile->career_interests);
        $this->assertTrue($profile->hasCurrentAiProcessingConsent());
        $consentedAt = $profile->ai_processing_consent_at;

        $profileData['ai_processing_consent'] = '0';
        $this->put(route('account.profile.update'), $baseData + ['candidate_profile' => $profileData])
            ->assertRedirect(route('account.profile.edit'));

        $profile = $candidate->fresh()->candidateProfile;
        $this->assertNull($profile->ai_processing_consent_at);
        $this->assertNull($profile->ai_processing_consent_version);
        $this->assertNotNull($consentedAt);
    }

    public function test_employer_cannot_save_candidate_career_details_or_ai_consent(): void
    {
        $employer = User::factory()->create(['account_type' => 'employer']);

        $this->actingAs($employer)
            ->put(route('account.profile.update'), [
                'name' => $employer->name,
                'email' => $employer->email,
                'candidate_profile' => [
                    'skills' => ['Laravel'],
                    'ai_processing_consent' => '1',
                ],
            ])
            ->assertRedirect(route('account.profile.edit'));

        $this->assertDatabaseMissing('candidate_profiles', ['user_id' => $employer->id]);
    }

    public function test_admin_can_edit_their_own_profile_without_changing_admin_access(): void
    {
        $admin = User::factory()->create([
            'is_admin' => true,
            'password' => Hash::make('admin-current-password'),
        ]);

        $this->actingAs($admin)
            ->get(route('account.profile.edit'))
            ->assertOk()
            ->assertSee('Administrator profile')
            ->assertSee('Edit profile');

        $this->put(route('account.profile.update'), [
            'name' => 'Updated Admin',
            'email' => $admin->email,
            'current_password' => 'admin-current-password',
            'password' => 'admin-new-password',
            'password_confirmation' => 'admin-new-password',
            'profile_photo_file' => UploadedFile::fake()->image('admin.png'),
        ])->assertRedirect(route('account.profile.edit'));

        $admin->refresh();
        $this->assertTrue($admin->is_admin);
        $this->assertSame('Updated Admin', $admin->name);
        $this->assertTrue(Hash::check('admin-new-password', $admin->password));
        $this->assertSame('admin.png', $admin->profilePhoto()?->name);
    }
}
