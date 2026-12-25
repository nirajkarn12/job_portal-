<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AccountAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_candidate_can_register_view_dashboard_and_sign_out(): void
    {
        $this->get(route('account.register'))
            ->assertOk()
            ->assertSee('Create your account')
            ->assertSee('For employers');

        $this->post(route('account.register.store'), [
            'account_type' => 'candidate',
            'name' => 'Asha Candidate',
            'email' => 'asha@example.test',
            'phone' => '9800000000',
            'password' => 'secure-password',
            'password_confirmation' => 'secure-password',
        ])->assertRedirect(route('account.dashboard'));

        $this->assertDatabaseHas('users', [
            'name' => 'Asha Candidate',
            'email' => 'asha@example.test',
            'account_type' => 'candidate',
            'company_id' => null,
            'is_admin' => false,
            'role_id' => User::ROLE_USER,
        ]);

        $this->get(route('account.dashboard'))
            ->assertRedirect(route('admin.dashboard'));
        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('JOB SEEKER WORKSPACE')
            ->assertSee('action="'.route('account.logout').'"', false);

        $this->post(route('account.logout'))
            ->assertRedirect(route('account.login'));

        $this->assertGuest();
    }

    public function test_employer_registration_creates_an_inactive_company_pending_approval(): void
    {
        $this->post(route('account.register.store'), [
            'account_type' => 'employer',
            'name' => 'Employer Owner',
            'email' => 'owner@example.test',
            'password' => 'secure-password',
            'password_confirmation' => 'secure-password',
            'company_name' => 'Pending Company',
            'company_industry' => 'Technology',
            'company_location' => 'Kathmandu',
            'company_website' => 'https://pending.example.test',
        ])->assertRedirect(route('account.dashboard'));

        $company = Company::query()->where('name', 'Pending Company')->firstOrFail();
        $this->assertFalse($company->is_active);
        $this->assertDatabaseHas('users', [
            'email' => 'owner@example.test',
            'account_type' => 'employer',
            'company_id' => $company->id,
            'is_admin' => false,
            'role_id' => User::ROLE_EMPLOYER,
        ]);

        $this->get(route('account.dashboard'))
            ->assertRedirect(route('admin.dashboard'));
        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('EMPLOYER WORKSPACE')
            ->assertSee('Company pending approval')
            ->assertSee('action="'.route('account.logout').'"', false);

        $this->post(route('account.logout'))
            ->assertRedirect(route('account.login'));

        $this->assertGuest();
    }

    public function test_guest_is_sent_to_public_login_when_opening_account_dashboard(): void
    {
        $this->get(route('account.dashboard'))
            ->assertRedirect(route('account.login'));
    }

    public function test_guest_auth_forms_are_not_cached_and_include_csrf_fields(): void
    {
        foreach ([route('account.login'), route('account.register')] as $url) {
            $response = $this->get($url)
                ->assertOk()
                ->assertHeader('Pragma', 'no-cache')
                ->assertSee('name="_token"', false);

            $cacheControl = $response->headers->get('Cache-Control');
            $this->assertStringContainsString('no-store', $cacheControl);
            $this->assertStringContainsString('private', $cacheControl);
        }
    }

    public function test_guest_can_sign_in_after_loading_a_fresh_login_form(): void
    {
        $candidate = User::factory()->create([
            'account_type' => 'candidate',
            'email' => 'fresh-login@example.test',
            'password' => Hash::make('secure-password'),
        ]);

        $this->get(route('account.login'))->assertOk();

        $this->post(route('account.login.store'), [
            'email' => $candidate->email,
            'password' => 'secure-password',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($candidate);
    }

    public function test_existing_admin_login_still_redirects_to_admin_dashboard(): void
    {
        User::factory()->create([
            'email' => 'admin@example.test',
            'password' => Hash::make('admin-password'),
            'is_admin' => true,
        ]);

        $this->post(route('login'), [
            'email' => 'admin@example.test',
            'password' => 'admin-password',
        ])->assertRedirect(route('admin.dashboard'));

        $this->get(route('admin.dashboard'))->assertOk();
    }
}
