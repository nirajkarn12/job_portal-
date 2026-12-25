<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminCompanyLogoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        Storage::fake('media');
    }

    public function test_company_logo_can_be_uploaded_previewed_replaced_and_removed(): void
    {
        $this->post(route('admin.companies.store'), [
            'name' => 'Logo Company',
            'is_active' => 1,
            'logo_file' => UploadedFile::fake()->image('logo.png'),
        ])->assertRedirect(route('admin.companies.index'));

        $company = Company::where('slug', 'logo-company')->firstOrFail();
        $oldMedia = $company->logoMedia();

        $this->assertSame('logo.png', $oldMedia->name);
        Storage::disk('media')->assertExists($oldMedia->getPathRelativeToRoot());
        $this->get(route('admin.companies.index'))->assertOk();
        $this->get(route('admin.companies.show', $company))
            ->assertOk()
            ->assertSee('src="'.route('admin.companies.logo', ['company' => $company, 'v' => $oldMedia->id]).'"', false);
        $this->get(route('admin.companies.edit', $company))
            ->assertOk()
            ->assertSee('logo.png');
        $this->get(route('admin.companies.logo', $company))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png')
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->put(route('admin.companies.update', $company), [
            'name' => $company->name,
            'is_active' => 1,
            'logo_file' => UploadedFile::fake()->image('new-logo.jpg'),
        ])->assertRedirect(route('admin.companies.index'));

        $company->refresh();
        $newMedia = $company->logoMedia();
        $this->assertNotSame($oldMedia->id, $newMedia->id);
        Storage::disk('media')->assertMissing($oldMedia->getPathRelativeToRoot());
        Storage::disk('media')->assertExists($newMedia->getPathRelativeToRoot());
        $this->get(route('admin.companies.edit', $company))
            ->assertOk()
            ->assertSee('src="'.route('admin.companies.logo', ['company' => $company, 'v' => $newMedia->id]).'"', false);

        $this->put(route('admin.companies.update', $company), [
            'name' => $company->name,
            'is_active' => 1,
            'remove_logo' => 1,
        ])->assertRedirect(route('admin.companies.index'));

        $company->refresh();
        $this->assertNull($company->logo_path);
        Storage::disk('media')->assertMissing($newMedia->getPathRelativeToRoot());

        $this->post(route('admin.companies.store'), [
            'name' => 'Delete Logo Company',
            'is_active' => 1,
            'logo_file' => UploadedFile::fake()->image('delete-logo.png'),
        ])->assertRedirect(route('admin.companies.index'));

        $companyWithLogo = Company::where('slug', 'delete-logo-company')->firstOrFail();
        $deleteMedia = $companyWithLogo->logoMedia();
        $this->delete(route('admin.companies.destroy', $companyWithLogo))
            ->assertRedirect(route('admin.companies.index'));
        Storage::disk('media')->assertMissing($deleteMedia->getPathRelativeToRoot());
    }

    public function test_company_logo_is_private_and_only_image_files_are_accepted(): void
    {
        auth()->logout();
        $this->get(route('admin.companies.logo', 1))->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->from(route('admin.companies.create'))
            ->post(route('admin.companies.store'), [
                'name' => 'Invalid Logo Company',
                'is_active' => 1,
                'logo_file' => UploadedFile::fake()->create('logo.php', 20, 'application/x-php'),
            ])
            ->assertSessionHasErrors('logo_file');

        $this->assertDatabaseCount('companies', 0);
    }
}
