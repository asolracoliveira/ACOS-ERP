<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Core\Enums\CompanyRole;
use App\Modules\Core\Enums\PersonType;
use App\Modules\Core\Models\Carrier;
use App\Modules\Core\Models\Company;
use App\Modules\Core\Models\Seller;
use App\Modules\Core\Policies\CarrierPolicy;
use App\Modules\Core\Policies\SellerPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VendedoresTransportadorasTest extends TestCase
{
    use RefreshDatabase;

    public function test_seller_and_carrier_normalize_document_and_email_and_isolate_company(): void
    {
        $companyA = Company::factory()->create();
        $companyB = Company::factory()->create();

        $seller = $companyA->sellers()->create([
            'person_type' => PersonType::LegalEntity->value,
            'name' => 'Vendas Regionais Ltda',
            'document' => '12.345.678/0001-99',
            'email' => '  VENDAS@REGIONAIS.COM ',
        ]);

        $carrier = $companyA->carriers()->create([
            'person_type' => PersonType::LegalEntity->value,
            'name' => 'Transportes Rápidos Ltda',
            'document' => '98.765.432/0001-10',
            'email' => ' LOGISTICA@TRANSPORTES.COM ',
        ]);

        $companyB->sellers()->create([
            'name' => 'Vendedor B',
            'document' => '11111111111',
        ]);
        $companyB->carriers()->create([
            'name' => 'Transportadora B',
            'document' => '22222222222',
        ]);

        $this->assertSame('12345678000199', $seller->fresh()->document);
        $this->assertSame('vendas@regionais.com', $seller->fresh()->email);
        $this->assertSame(PersonType::LegalEntity, $seller->fresh()->person_type);
        $this->assertSame('98765432000110', $carrier->fresh()->document);
        $this->assertSame('logistica@transportes.com', $carrier->fresh()->email);
        $this->assertTrue($seller->company->is($companyA));
        $this->assertTrue($carrier->company->is($companyA));

        $this->assertSame(1, Seller::forCompany($companyA)->count());
        $this->assertSame(1, Carrier::forCompany($companyA)->count());
        $this->assertSame(1, Seller::forCompany($companyB)->count());
        $this->assertSame(1, Carrier::forCompany($companyB)->count());

        $seller->delete();
        $carrier->delete();

        $this->assertSoftDeleted('sellers', ['id' => $seller->id]);
        $this->assertSoftDeleted('carriers', ['id' => $carrier->id]);
        $this->assertSame(0, Seller::forCompany($companyA)->count());
        $this->assertSame(0, Carrier::forCompany($companyA)->count());
    }

    public function test_filament_seller_and_carrier_resources_are_available_and_protected(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();

        $this->actingAs($admin)
            ->get("/admin/{$company->id}/sellers")
            ->assertOk()
            ->assertSeeText('Vendedores')
            ->assertSeeText('Nenhum vendedor cadastrado');

        $this->actingAs($admin)
            ->get("/admin/{$company->id}/sellers/create")
            ->assertOk();

        $this->actingAs($admin)
            ->get("/admin/{$company->id}/carriers")
            ->assertOk()
            ->assertSeeText('Transportadoras')
            ->assertSeeText('Nenhuma transportadora cadastrada');

        $this->actingAs($admin)
            ->get("/admin/{$company->id}/carriers/create")
            ->assertOk();

        $seller = $company->sellers()->create(['name' => 'Vendedor Teste']);
        $carrier = $company->carriers()->create(['name' => 'Transportadora Teste']);

        $this->actingAs($admin)->get("/admin/{$company->id}/sellers/{$seller->id}/edit")->assertOk();
        $this->actingAs($admin)->get("/admin/{$company->id}/carriers/{$carrier->id}/edit")->assertOk();

        $gestor = User::factory()->withCompany($company, CompanyRole::Gestor)->create();
        $leitura = User::factory()->withCompany($company, CompanyRole::Leitura)->create();
        $tecnico = User::factory()->withCompany($company, CompanyRole::Tecnico)->create();

        $this->actingAs($gestor)->get("/admin/{$company->id}/sellers/create")->assertOk();
        $this->actingAs($gestor)->get("/admin/{$company->id}/carriers/create")->assertOk();

        $this->actingAs($leitura)->get("/admin/{$company->id}/sellers")->assertOk();
        $this->actingAs($leitura)->get("/admin/{$company->id}/sellers/create")->assertForbidden();
        $this->actingAs($tecnico)->get("/admin/{$company->id}/carriers/create")->assertForbidden();
        $this->actingAs($leitura)->get("/admin/{$company->id}/carriers/create")->assertForbidden();
    }

    public function test_seller_and_carrier_policies_enforce_roles(): void
    {
        $company = Company::factory()->create();
        $seller = $company->sellers()->create(['name' => 'Vendedor']);
        $carrier = $company->carriers()->create(['name' => 'Transportadora']);
        $sellerPolicy = new SellerPolicy;
        $carrierPolicy = new CarrierPolicy;

        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $gestor = User::factory()->withCompany($company, CompanyRole::Gestor)->create();
        $tecnico = User::factory()->withCompany($company, CompanyRole::Tecnico)->create();
        $leitura = User::factory()->withCompany($company, CompanyRole::Leitura)->create();

        $this->assertTrue($sellerPolicy->view($leitura, $seller));
        $this->assertTrue($sellerPolicy->view($tecnico, $seller));
        $this->assertFalse($sellerPolicy->update($leitura, $seller));
        $this->assertTrue($sellerPolicy->update($gestor, $seller));
        $this->assertTrue($sellerPolicy->forceDelete($admin, $seller));
        $this->assertFalse($sellerPolicy->forceDelete($gestor, $seller));

        $this->assertTrue($carrierPolicy->view($leitura, $carrier));
        $this->assertFalse($carrierPolicy->update($tecnico, $carrier));
        $this->assertTrue($carrierPolicy->update($admin, $carrier));
        $this->assertTrue($carrierPolicy->forceDelete($admin, $carrier));
        $this->assertFalse($carrierPolicy->forceDelete($gestor, $carrier));
    }

    public function test_seller_and_carrier_audit_logs_are_recorded(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->withCompany($company)->create();
        $this->actingAs($user);

        $seller = $company->sellers()->create(['name' => 'Vendedor Auditado']);
        $seller->update(['name' => 'Vendedor Atualizado']);

        $carrier = $company->carriers()->create(['name' => 'Transportadora Auditada']);
        $carrier->update(['name' => 'Transportadora Atualizada']);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'created',
            'auditable_id' => $seller->id,
            'company_id' => $company->id,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'updated',
            'auditable_id' => $seller->id,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'created',
            'auditable_id' => $carrier->id,
            'company_id' => $company->id,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'updated',
            'auditable_id' => $carrier->id,
        ]);
    }
}
