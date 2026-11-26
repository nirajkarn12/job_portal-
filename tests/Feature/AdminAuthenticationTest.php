<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_guests_are_redirected_to_admin_login(): void
    {
        $this->get('/admin')->assertRedirect(route('login'));
    }

    public function test_root_sends_an_authenticated_admin_to_the_dashboard(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)
            ->get('/')
            ->assertRedirect(route('admin.dashboard'));
    }

    public function test_admin_login_page_is_available_to_guests(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Admin sign in')
            ->assertSee('Sign in to dashboard');
    }

    public function test_admin_can_sign_in_and_view_the_dashboard(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin@example.com',
            'is_admin' => true,
        ]);

        $this->post(route('admin.login.store'), [
            'email' => 'admin@example.com',
            'password' => 'password',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);
        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Recent accounts')
            ->assertSee('admin@example.com')
            ->assertSee('class="brand-mark brand-mark-small brand-mark-image" src="'.route('website.favicon').'" alt="" aria-hidden="true"', false);
    }

    public function test_regular_users_cannot_sign_in_to_the_admin_panel(): void
    {
        $user = User::factory()->create([
            'email' => 'user@example.com',
            'is_admin' => false,
        ]);

        $this->actingAs($user)->get('/admin')->assertForbidden();

        auth()->logout();

        $this->post(route('admin.login.store'), [
            'email' => 'user@example.com',
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_admin_seeder_creates_a_privileged_account_from_configuration(): void
    {
        config([
            'admin.name' => 'Configured Admin',
            'admin.email' => 'configured-admin@example.com',
            'admin.password' => 'secure-password',
        ]);

        app(AdminUserSeeder::class)->run();

        $admin = User::where('email', 'configured-admin@example.com')->firstOrFail();

        $this->assertSame('Configured Admin', $admin->name);
        $this->assertTrue($admin->is_admin);
        $this->assertTrue(Hash::check('secure-password', $admin->password));
    }
}
