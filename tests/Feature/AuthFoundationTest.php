<?php

namespace Tests\Feature;

use App\Filament\Auth\Login;
use App\Models\User;
use App\Modules\Core\Models\AuditLog;
use App\Modules\Core\Models\Company;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use Tests\TestCase;

class AuthFoundationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_guest_is_redirected_to_login_on_protected_routes(): void
    {
        $company = Company::factory()->create();

        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get("/admin/{$company->id}")->assertRedirect('/admin/login');
        $this->get("/admin/{$company->id}/products")->assertRedirect('/admin/login');
        $this->get("/admin/{$company->id}/products/create")->assertRedirect('/admin/login');
    }

    public function test_user_can_login_with_valid_credentials(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->withCompany($company)->create([
            'email' => 'admin@example.com',
            'password' => 'segredo-forte',
        ]);

        $this->assertTrue(Hash::check('segredo-forte', $user->getAuthPassword()));
        $this->assertNotSame('segredo-forte', $user->getAuthPassword());

        Livewire::test(Login::class)
            ->set('data.email', 'admin@example.com')
            ->set('data.password', 'segredo-forte')
            ->call('authenticate')
            ->assertHasNoErrors();

        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'login',
            'user_id' => $user->id,
        ]);
    }

    public function test_user_cannot_login_with_invalid_credentials(): void
    {
        $company = Company::factory()->create();
        User::factory()->withCompany($company)->create([
            'email' => 'admin@example.com',
        ]);

        Livewire::test(Login::class)
            ->set('data.email', 'admin@example.com')
            ->set('data.password', 'senha-errada')
            ->call('authenticate')
            ->assertHasErrors('data.email');

        $this->assertGuest();
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'login_failed',
        ]);
    }

    public function test_login_is_rate_limited_after_five_attempts(): void
    {
        $company = Company::factory()->create();
        User::factory()->withCompany($company)->create([
            'email' => 'admin@example.com',
            'password' => 'segredo-forte',
        ]);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            Livewire::test(Login::class)
                ->set('data.email', 'admin@example.com')
                ->set('data.password', 'senha-errada')
                ->call('authenticate')
                ->assertHasErrors('data.email');
        }

        $this->assertSame(5, AuditLog::query()->where('action', 'login_failed')->count());

        Livewire::test(Login::class)
            ->set('data.email', 'admin@example.com')
            ->set('data.password', 'segredo-forte')
            ->call('authenticate');

        $this->assertGuest();
        $this->assertSame(5, AuditLog::query()->where('action', 'login_failed')->count());
        $this->assertDatabaseMissing('audit_logs', [
            'action' => 'login',
        ]);
    }

    public function test_user_without_active_company_cannot_login(): void
    {
        $company = Company::factory()->create(['is_active' => false]);
        User::factory()->withCompany($company)->create([
            'email' => 'inativo@example.com',
            'password' => 'segredo-forte',
        ]);

        Livewire::test(Login::class)
            ->set('data.email', 'inativo@example.com')
            ->set('data.password', 'segredo-forte')
            ->call('authenticate')
            ->assertHasErrors('data.email');

        $this->assertGuest();
    }

    public function test_user_can_logout_and_session_is_invalidated(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->withCompany($company)->create();

        $this->actingAs($user)
            ->post('/admin/logout')
            ->assertRedirect('/admin/login');

        $this->assertGuest();
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'logout',
            'user_id' => $user->id,
        ]);

        $this->get("/admin/{$company->id}/products")->assertRedirect('/admin/login');
    }

    public function test_login_page_uses_acos_brand(): void
    {
        $this->get('/admin/login')
            ->assertOk()
            ->assertSeeText('Entrar no ACOS-ERP')
            ->assertSeeText('Sua empresa inteira');
    }

    public function test_public_registration_is_disabled(): void
    {
        $this->assertFalse(Route::has('filament.admin.auth.register'));

        // Sem rota de cadastro, o endereço cai na regra de tenant e redireciona para o login.
        $this->get('/admin/register')->assertRedirect('/admin/login');
    }
}
