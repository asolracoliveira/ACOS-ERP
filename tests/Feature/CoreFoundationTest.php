<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Core\Enums\CompanyRole;
use App\Modules\Core\Models\AuditLog;
use App\Modules\Core\Models\Company;
use App\Modules\Core\Services\AuditService;
use App\Modules\Estoque\Models\StockMovement;
use App\Modules\Estoque\Policies\ProductPolicy;
use App\Modules\Estoque\Policies\StockMovementPolicy;
use Filament\Facades\Filament;
use Illuminate\Auth\Events\Login;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class CoreFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_belong_to_multiple_companies_with_role_per_company(): void
    {
        $companyA = Company::factory()->create();
        $companyB = Company::factory()->create();
        $user = User::factory()->create();

        $user->companies()->attach($companyA, ['role' => CompanyRole::Admin->value]);
        $user->companies()->attach($companyB, ['role' => CompanyRole::Leitura->value]);

        $this->assertSame(2, $user->companies()->count());
        $this->assertSame(CompanyRole::Admin, $user->companyRole($companyA));
        $this->assertSame(CompanyRole::Leitura, $user->companyRole($companyB));
        $this->assertSame(CompanyRole::Admin, $companyA->roleFor($user));
        $this->assertSame(2, DB::table('company_user')->count());

        foreach (DB::table('company_user')->pluck('id') as $id) {
            $this->assertTrue(Str::isUuid($id));
        }
    }

    public function test_active_company_membership_controls_tenants_and_panel_access(): void
    {
        $active = Company::factory()->create(['trade_name' => 'Ativa']);
        $inactive = Company::factory()->create(['is_active' => false]);
        $other = Company::factory()->create();
        $user = User::factory()->create();

        $user->companies()->attach($active, ['role' => CompanyRole::Admin->value]);
        $user->companies()->attach($inactive, ['role' => CompanyRole::Admin->value]);

        $panel = Filament::getPanel('admin');
        $tenants = $user->getTenants($panel);

        $this->assertCount(1, $tenants);
        $this->assertTrue($tenants->first()->is($active));
        $this->assertTrue($user->canAccessTenant($active));
        $this->assertFalse($user->canAccessTenant($inactive));
        $this->assertFalse($user->canAccessTenant($other));
        $this->assertTrue($user->canAccessPanel($panel));

        $userWithoutCompany = User::factory()->create();
        $this->assertFalse($userWithoutCompany->canAccessPanel($panel));
    }

    public function test_user_cannot_access_another_company_tenant(): void
    {
        $companyA = Company::factory()->create();
        $companyB = Company::factory()->create();
        $user = User::factory()->withCompany($companyA)->create();

        $this->actingAs($user)
            ->get("/admin/{$companyB->id}/products")
            ->assertNotFound();

        $this->actingAs($user)
            ->get("/admin/{$companyA->id}/products")
            ->assertOk();
    }

    public function test_roles_are_enforced_by_policies_and_filament_pages(): void
    {
        $company = Company::factory()->create();
        $product = $company->products()->create(['sku' => 'SKU-1', 'name' => 'Produto']);
        $policy = new ProductPolicy;

        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $gestor = User::factory()->withCompany($company, CompanyRole::Gestor)->create();
        $tecnico = User::factory()->withCompany($company, CompanyRole::Tecnico)->create();
        $leitura = User::factory()->withCompany($company, CompanyRole::Leitura)->create();

        $this->assertTrue($policy->view($leitura, $product));
        $this->assertTrue($policy->update($admin, $product));
        $this->assertTrue($policy->update($gestor, $product));
        $this->assertFalse($policy->update($tecnico, $product));
        $this->assertFalse($policy->update($leitura, $product));
        $this->assertTrue($policy->forceDelete($admin, $product));
        $this->assertFalse($policy->forceDelete($gestor, $product));

        $this->actingAs($admin)->get("/admin/{$company->id}/products/create")->assertOk();
        $this->actingAs($gestor)->get("/admin/{$company->id}/products/create")->assertOk();
        $this->actingAs($tecnico)->get("/admin/{$company->id}/products/create")->assertForbidden();
        $this->actingAs($leitura)->get("/admin/{$company->id}/products/create")->assertForbidden();

        $this->actingAs($tecnico)->get("/admin/{$company->id}/stock-movements/create")->assertOk();
        $this->actingAs($leitura)->get("/admin/{$company->id}/stock-movements/create")->assertForbidden();

        $movementPolicy = new StockMovementPolicy;
        $movement = new StockMovement(['company_id' => $company->id]);

        $this->assertTrue($movementPolicy->delete($admin, $movement));
        $this->assertTrue($movementPolicy->delete($gestor, $movement));
        $this->assertFalse($movementPolicy->delete($leitura, $movement));
        $this->assertFalse($movementPolicy->forceDelete($gestor, $movement));
    }

    public function test_same_user_has_different_permissions_per_company(): void
    {
        $companyA = Company::factory()->create();
        $companyB = Company::factory()->create();
        $user = User::factory()->create();

        $user->companies()->attach($companyA, ['role' => CompanyRole::Admin->value]);
        $user->companies()->attach($companyB, ['role' => CompanyRole::Leitura->value]);

        $this->actingAs($user)->get("/admin/{$companyA->id}/products/create")->assertOk();
        $this->actingAs($user)->get("/admin/{$companyB->id}/products/create")->assertForbidden();
    }

    public function test_product_changes_are_audited_without_sensitive_data(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->withCompany($company)->create();
        $this->actingAs($user);

        $product = $company->products()->create([
            'sku' => 'SKU-1',
            'name' => 'Produto',
        ]);

        $created = AuditLog::query()
            ->where('action', 'created')
            ->where('auditable_id', $product->id)
            ->first();

        $this->assertNotNull($created);
        $this->assertSame($company->id, $created->company_id);
        $this->assertSame($user->id, $created->user_id);
        $this->assertSame('SKU-1', $created->changes['new']['sku']);

        $product->update(['name' => 'Produto Atualizado']);

        $updated = AuditLog::query()
            ->where('action', 'updated')
            ->where('auditable_id', $product->id)
            ->first();

        $this->assertNotNull($updated);
        $this->assertSame('Produto', $updated->changes['old']['name']);
        $this->assertSame('Produto Atualizado', $updated->changes['new']['name']);

        app(AuditService::class)->log('manual', $product, [
            'password' => 'segredo',
            'nested' => ['token' => 'abc', 'safe' => 'ok'],
        ], $company, $user);

        $manual = AuditLog::query()->where('action', 'manual')->firstOrFail();
        $this->assertArrayNotHasKey('password', $manual->changes);
        $this->assertArrayNotHasKey('token', $manual->changes['nested']);
        $this->assertSame('ok', $manual->changes['nested']['safe']);

        event(new Login('web', $user, false));

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'login',
            'user_id' => $user->id,
        ]);
    }
}
