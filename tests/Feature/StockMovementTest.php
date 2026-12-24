<?php

namespace Tests\Feature;

use App\Modules\Core\Models\Company;
use App\Modules\Estoque\Models\Product;
use App\Modules\Estoque\Models\ProductSerial;
use App\Modules\Estoque\Models\StockMovement;
use App\Modules\Estoque\Models\Warehouse;
use App\Modules\Estoque\Services\Stock\StockMovementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class StockMovementTest extends TestCase
{
    use RefreshDatabase;

    public function test_entry_and_exit_update_the_calculated_balance(): void
    {
        [$company, $warehouse, $product] = $this->makeProduct();
        $service = app(StockMovementService::class);

        $entry = $service->register($company, [
            'warehouse_id' => $warehouse->id,
            'product_id' => $product->id,
            'type' => StockMovement::TYPE_IN,
            'quantity' => 5,
            'unit_cost_cents' => 1000,
        ]);

        $this->assertSame(StockMovement::TYPE_IN, $entry->type);
        $this->assertSame(5.0, $service->balance($product, $warehouse));

        $service->register($company, [
            'warehouse_id' => $warehouse->id,
            'product_id' => $product->id,
            'type' => StockMovement::TYPE_OUT,
            'quantity' => 2,
        ]);

        $this->assertSame(3.0, $service->balance($product, $warehouse));
    }

    public function test_it_rejects_an_exit_above_the_available_balance(): void
    {
        [$company, $warehouse, $product] = $this->makeProduct();
        $service = app(StockMovementService::class);

        $service->register($company, [
            'warehouse_id' => $warehouse->id,
            'product_id' => $product->id,
            'type' => StockMovement::TYPE_IN,
            'quantity' => 1,
        ]);

        try {
            $service->register($company, [
                'warehouse_id' => $warehouse->id,
                'product_id' => $product->id,
                'type' => StockMovement::TYPE_OUT,
                'quantity' => 2,
            ]);

            $this->fail('A saída acima do saldo deveria ter falhado.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('quantity', $exception->errors());
        }

        $this->assertSame(1.0, $service->balance($product, $warehouse));
        $this->assertSame(1, StockMovement::query()->count());
    }

    public function test_serialized_products_require_a_serial_and_flip_its_status(): void
    {
        [$company, $warehouse, $product] = $this->makeProduct(['manages_serials' => true]);

        $serial = $company->productSerials()->create([
            'product_id' => $product->id,
            'serial_number' => 'SN-001',
        ]);

        $service = app(StockMovementService::class);

        $service->register($company, [
            'warehouse_id' => $warehouse->id,
            'product_id' => $product->id,
            'product_serial_id' => $serial->id,
            'type' => StockMovement::TYPE_IN,
            'quantity' => 1,
        ]);

        $this->assertSame(ProductSerial::STATUS_IN_STOCK, $serial->refresh()->status);
        $this->assertSame(1.0, $service->balance($product, $warehouse));

        $service->register($company, [
            'warehouse_id' => $warehouse->id,
            'product_id' => $product->id,
            'product_serial_id' => $serial->id,
            'type' => StockMovement::TYPE_OUT,
            'quantity' => 1,
        ]);

        $this->assertSame(ProductSerial::STATUS_SOLD, $serial->refresh()->status);
        $this->assertSame(0.0, $service->balance($product, $warehouse));
    }

    public function test_serialized_product_cannot_move_without_a_serial(): void
    {
        [$company, $warehouse, $product] = $this->makeProduct(['manages_serials' => true]);

        try {
            app(StockMovementService::class)->register($company, [
                'warehouse_id' => $warehouse->id,
                'product_id' => $product->id,
                'type' => StockMovement::TYPE_IN,
                'quantity' => 1,
            ]);

            $this->fail('Deveria exigir número de série.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('product_serial_id', $exception->errors());
        }
    }

    /**
     * @param  array<string, mixed>  $productOverrides
     * @return array{0: Company, 1: Warehouse, 2: Product}
     */
    private function makeProduct(array $productOverrides = []): array
    {
        $company = Company::factory()->create();

        $warehouse = $company->warehouses()->create([
            'name' => 'Depósito',
            'code' => 'DEP',
        ]);

        $product = $company->products()->create(array_merge([
            'sku' => 'SKU-1',
            'name' => 'Produto teste',
            'unit' => 'un',
        ], $productOverrides));

        return [$company, $warehouse, $product];
    }
}
