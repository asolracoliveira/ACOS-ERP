<?php

namespace App\Modules\Estoque\Services\Stock;

use App\Modules\Core\Models\Company;
use App\Modules\Estoque\Models\Product;
use App\Modules\Estoque\Models\ProductBatch;
use App\Modules\Estoque\Models\ProductSerial;
use App\Modules\Estoque\Models\StockMovement;
use App\Modules\Estoque\Models\Warehouse;
use DateTimeInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Fluxo básico de movimentação de estoque (entrada e saída).
 *
 * O saldo não é persistido: é calculado a partir das movimentações
 * (soma das entradas menos a soma das saídas) por produto/armazém.
 */
class StockMovementService
{
    /**
     * Register a stock movement for the given company.
     *
     * @param  array{
     *     warehouse_id: string,
     *     product_id: string,
     *     product_batch_id?: string|null,
     *     product_serial_id?: string|null,
     *     type: string,
     *     quantity: int|float|string,
     *     unit_cost_cents?: int|null,
     *     notes?: string|null,
     *     occurred_at?: string|DateTimeInterface|null,
     * }  $data
     *
     * @throws ValidationException
     */
    public function register(Company $company, array $data): StockMovement
    {
        $type = (string) ($data['type'] ?? '');

        if (! in_array($type, [StockMovement::TYPE_IN, StockMovement::TYPE_OUT], true)) {
            throw ValidationException::withMessages([
                'type' => 'Nesta fase apenas movimentações de entrada e saída são suportadas.',
            ]);
        }

        $quantity = round((float) ($data['quantity'] ?? 0), 3);

        if ($quantity <= 0) {
            throw ValidationException::withMessages([
                'quantity' => 'A quantidade deve ser maior que zero.',
            ]);
        }

        $warehouse = Warehouse::query()
            ->where('company_id', $company->getKey())
            ->find($data['warehouse_id'] ?? null);

        if (! $warehouse) {
            throw ValidationException::withMessages([
                'warehouse_id' => 'Armazém inválido para esta empresa.',
            ]);
        }

        $product = Product::query()
            ->where('company_id', $company->getKey())
            ->find($data['product_id'] ?? null);

        if (! $product) {
            throw ValidationException::withMessages([
                'product_id' => 'Produto inválido para esta empresa.',
            ]);
        }

        $batch = $this->resolveBatch($company, $product, $data['product_batch_id'] ?? null);
        $serial = $this->resolveSerial($company, $product, $data['product_serial_id'] ?? null);

        if ($product->manages_batches && ! $batch) {
            throw ValidationException::withMessages([
                'product_batch_id' => 'Este produto controla lotes; informe o lote.',
            ]);
        }

        if ($product->manages_serials && ! $serial) {
            throw ValidationException::withMessages([
                'product_serial_id' => 'Este produto controla números de série; informe a série.',
            ]);
        }

        if ($serial && $quantity !== 1.0) {
            throw ValidationException::withMessages([
                'quantity' => 'Movimentações com número de série devem ter quantidade 1.',
            ]);
        }

        if ($type === StockMovement::TYPE_OUT) {
            $available = $this->balance($product, $warehouse);

            if ($quantity > $available) {
                throw ValidationException::withMessages([
                    'quantity' => sprintf(
                        'Saldo insuficiente. Disponível: %s %s.',
                        number_format($available, 3, ',', '.'),
                        $product->unit,
                    ),
                ]);
            }

            if ($serial && $serial->status !== ProductSerial::STATUS_IN_STOCK) {
                throw ValidationException::withMessages([
                    'product_serial_id' => 'Somente séries em estoque podem ser movimentadas para saída.',
                ]);
            }
        }

        return DB::transaction(function () use ($company, $data, $type, $quantity, $warehouse, $product, $batch, $serial): StockMovement {
            $movement = StockMovement::create([
                'company_id' => $company->getKey(),
                'warehouse_id' => $warehouse->getKey(),
                'product_id' => $product->getKey(),
                'product_batch_id' => $batch?->getKey(),
                'product_serial_id' => $serial?->getKey(),
                'type' => $type,
                'quantity' => $quantity,
                'unit_cost_cents' => $data['unit_cost_cents'] ?? null,
                'notes' => $data['notes'] ?? null,
                'occurred_at' => $data['occurred_at'] ?? now(),
            ]);

            if ($serial) {
                $serial->update([
                    'status' => $type === StockMovement::TYPE_OUT
                        ? ProductSerial::STATUS_SOLD
                        : ProductSerial::STATUS_IN_STOCK,
                ]);

                $serial->addEvent(
                    $type === StockMovement::TYPE_OUT ? 'stock_out' : 'stock_in',
                    $type === StockMovement::TYPE_OUT ? 'Saída de estoque' : 'Entrada em estoque',
                    sprintf(
                        'Movimentação registrada em %s (%s %s).',
                        $warehouse->name,
                        number_format($quantity, 3, ',', '.'),
                        $product->unit,
                    ),
                    [
                        'warehouse_id' => $warehouse->getKey(),
                        'warehouse_name' => $warehouse->name,
                        'quantity' => $quantity,
                        'stock_movement_id' => $movement->getKey(),
                    ],
                    null,
                    $movement->occurred_at,
                );
            }

            return $movement;
        });
    }

    /**
     * Current balance for a product in a warehouse.
     */
    public function balance(Product $product, Warehouse $warehouse): float
    {
        $base = StockMovement::query()
            ->where('company_id', $product->company_id)
            ->where('product_id', $product->getKey())
            ->where('warehouse_id', $warehouse->getKey());

        $incoming = (float) (clone $base)->where('type', StockMovement::TYPE_IN)->sum('quantity');
        $outgoing = (float) (clone $base)->where('type', StockMovement::TYPE_OUT)->sum('quantity');

        return round($incoming - $outgoing, 3);
    }

    private function resolveBatch(Company $company, Product $product, ?string $batchId): ?ProductBatch
    {
        if (blank($batchId)) {
            return null;
        }

        $batch = ProductBatch::query()
            ->where('company_id', $company->getKey())
            ->where('product_id', $product->getKey())
            ->find($batchId);

        if (! $batch) {
            throw ValidationException::withMessages([
                'product_batch_id' => 'Lote inválido para o produto selecionado.',
            ]);
        }

        return $batch;
    }

    private function resolveSerial(Company $company, Product $product, ?string $serialId): ?ProductSerial
    {
        if (blank($serialId)) {
            return null;
        }

        $serial = ProductSerial::query()
            ->where('company_id', $company->getKey())
            ->where('product_id', $product->getKey())
            ->find($serialId);

        if (! $serial) {
            throw ValidationException::withMessages([
                'product_serial_id' => 'Número de série inválido para o produto selecionado.',
            ]);
        }

        return $serial;
    }
}
