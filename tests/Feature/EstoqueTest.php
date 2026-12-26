<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Core\Models\Company;
use App\Modules\Estoque\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class EstoqueTest extends TestCase
{
    use RefreshDatabase;

    public function test_stock_records_are_isolated_by_company(): void
    {
        $companyA = Company::factory()->create();
        $companyB = Company::factory()->create();

        $productA = $companyA->products()->create([
            'sku' => 'SKU-A',
            'name' => 'Produto A',
        ]);

        $companyB->products()->create([
            'sku' => 'SKU-B',
            'name' => 'Produto B',
        ]);

        $this->assertTrue(Str::isUuid($productA->id));
        $this->assertTrue($productA->company->is($companyA));
        $this->assertSame(1, Product::forCompany($companyA)->count());
        $this->assertSame(1, Product::forCompany($companyB)->count());
    }

    public function test_filament_estoque_resources_are_available_for_the_tenant(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);

        $this->actingAs($user)
            ->get("/admin/{$company->id}/products")
            ->assertOk();

        $this->actingAs($user)
            ->get("/admin/{$company->id}/products/create")
            ->assertOk();

        $this->actingAs($user)
            ->get("/admin/{$company->id}/warehouses")
            ->assertOk();

        $this->actingAs($user)
            ->get("/admin/{$company->id}/warehouses/create")
            ->assertOk();

        $this->actingAs($user)
            ->get("/admin/{$company->id}/product-serials")
            ->assertOk();

        $this->actingAs($user)
            ->get("/admin/{$company->id}/product-serials/create")
            ->assertOk();

        $this->actingAs($user)
            ->get("/admin/{$company->id}/stock-movements")
            ->assertOk();

        $this->actingAs($user)
            ->get("/admin/{$company->id}/stock-movements/create")
            ->assertOk();
    }
}
