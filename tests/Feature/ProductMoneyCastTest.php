<?php

namespace Tests\Feature;

use App\Modules\Core\Models\Company;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductMoneyCastTest extends TestCase
{
    use RefreshDatabase;

    public function test_price_is_stored_in_cents_and_exposed_in_reais(): void
    {
        $company = Company::factory()->create();

        $product = $company->products()->create([
            'sku' => 'SKU-1',
            'name' => 'Produto',
            'price_cents' => 850.90,
            'cost_cents' => 540.35,
        ]);

        $this->assertSame(85090, (int) $product->getRawOriginal('price_cents'));
        $this->assertSame(54035, (int) $product->getRawOriginal('cost_cents'));
        $this->assertSame(850.90, $product->price_cents);
        $this->assertSame(540.35, $product->cost_cents);
    }
}
