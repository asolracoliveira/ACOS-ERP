<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Core\Enums\CompanyRole;
use App\Modules\Core\Enums\PersonType;
use App\Modules\Core\Models\Company;
use App\Modules\Core\Models\Customer;
use App\Modules\Core\Models\Supplier;
use App\Modules\Core\Policies\CustomerPolicy;
use App\Modules\Core\Policies\SupplierPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CadastrosTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_and_supplier_normalize_document_and_email(): void
    {
        $company = Company::factory()->create();

        $customer = $company->customers()->create([
            'person_type' => PersonType::LegalEntity->value,
            'name' => 'Cliente PJ Ltda',
            'document' => '12.345.678/0001-99',
            'email' => '  FINANCEIRO@CLIENTE.COM ',
        ]);

        $supplier = $company->suppliers()->create([
            'person_type' => PersonType::Individual->value,
            'name' => 'Fornecedor PF',
            'document' => '123.456.789-01',
            'email' => 'COMPRAS@FORNECEDOR.COM',
        ]);

        $this->assertSame('12345678000199', $customer->fresh()->document);
        $this->assertSame('financeiro@cliente.com', $customer->fresh()->email);
        $this->assertSame(PersonType::LegalEntity, $customer->fresh()->person_type);
        $this->assertSame('12345678901', $supplier->fresh()->document);
        $this->assertSame('compras@fornecedor.com', $supplier->fresh()->email);
        $this->assertSame('12345678901', Supplier::normalizeDocument('123.456.789-01'));
        $this->assertNull(Supplier::normalizeDocument('---'));
    }

    public function test_customer_and_supplier_are_isolated_by_company_and_soft_deleted(): void
    {
        $companyA = Company::factory()->create();
        $companyB = Company::factory()->create();

        $customerA = $companyA->customers()->create([
            'name' => 'Cliente A',
            'document' => '11111111111',
        ]);

        $companyB->customers()->create([
            'name' => 'Cliente B',
            'document' => '22222222222',
        ]);

        $supplierA = $companyA->suppliers()->create(['name' => 'Fornecedor A']);
        $companyB->suppliers()->create(['name' => 'Fornecedor B']);

        $this->assertSame(1, Customer::forCompany($companyA)->count());
        $this->assertSame(1, Supplier::forCompany($companyA)->count());
        $this->assertTrue($customerA->company->is($companyA));
        $this->assertTrue($supplierA->company->is($companyA));

        $customerA->delete();
        $supplierA->delete();

        $this->assertSoftDeleted('customers', ['id' => $customerA->id]);
        $this->assertSoftDeleted('suppliers', ['id' => $supplierA->id]);
        $this->assertSame(0, Customer::forCompany($companyA)->count());
        $this->assertSame(0, Supplier::forCompany($companyA)->count());
    }

    public function test_filament_cadastro_resources_are_available_for_admin(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();

        foreach ([
            "/admin/{$company->id}/customers",
            "/admin/{$company->id}/customers/create",
            "/admin/{$company->id}/suppliers",
            "/admin/{$company->id}/suppliers/create",
        ] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }

    public function test_customer_and_supplier_policies_enforce_roles(): void
    {
        $company = Company::factory()->create();
        $customer = $company->customers()->create(['name' => 'Cliente']);
        $supplier = $company->suppliers()->create(['name' => 'Fornecedor']);
        $policy = new CustomerPolicy;
        $supplierPolicy = new SupplierPolicy;

        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $gestor = User::factory()->withCompany($company, CompanyRole::Gestor)->create();
        $tecnico = User::factory()->withCompany($company, CompanyRole::Tecnico)->create();
        $leitura = User::factory()->withCompany($company, CompanyRole::Leitura)->create();

        $this->assertTrue($policy->view($leitura, $customer));
        $this->assertFalse($policy->update($leitura, $customer));
        $this->assertTrue($policy->update($gestor, $customer));
        $this->assertTrue($policy->forceDelete($admin, $customer));
        $this->assertFalse($policy->forceDelete($gestor, $customer));
        $this->assertTrue($supplierPolicy->update($gestor, $supplier));
        $this->assertFalse($supplierPolicy->update($tecnico, $supplier));

        $this->actingAs($gestor)->get("/admin/{$company->id}/customers/create")->assertOk();
        $this->actingAs($leitura)->get("/admin/{$company->id}/customers/create")->assertForbidden();
        $this->actingAs($tecnico)->get("/admin/{$company->id}/suppliers/create")->assertForbidden();
    }

    public function test_customer_audit_logs_are_recorded(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->withCompany($company)->create();
        $this->actingAs($user);

        $customer = $company->customers()->create([
            'name' => 'Cliente Auditado',
            'document' => '11111111111',
        ]);
        $customer->update(['name' => 'Cliente Atualizado']);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'created',
            'auditable_id' => $customer->id,
            'company_id' => $company->id,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'updated',
            'auditable_id' => $customer->id,
        ]);
    }
}
