<?php

namespace App\Modules\Estoque\Services;

use App\Modules\Core\Models\Supplier;
use App\Modules\Estoque\Models\Product;
use App\Modules\Estoque\Models\ProductSerial;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProductUnitService
{
    /**
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function create(Product $product, array $data): ProductSerial
    {
        $metadata = $this->metadata($product, $data);
        $serialNumber = $this->normalizeSerial($data['serial_number'] ?? null);

        if ($serialNumber === '') {
            $serialNumber = $this->generateInternalNumbers($product, 'INT', 1, null)[0];
        }

        $this->ensureSerialsAreAvailable($product, [$serialNumber], 'serial_number');

        return ProductSerial::create([
            'company_id' => $product->company_id,
            'product_id' => $product->getKey(),
            'serial_number' => $serialNumber,
            ...$metadata,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return list<ProductSerial>
     *
     * @throws ValidationException
     */
    public function createBatch(Product $product, array $data): array
    {
        $metadata = $this->metadata($product, $data);
        $mode = (string) ($data['entry_mode'] ?? 'internal');

        if ($mode === 'manufacturer') {
            $raw = (string) ($data['serial_numbers'] ?? '');
            $serials = collect(preg_split('/[\r\n,;]+/', $raw) ?: [])
                ->map(fn (string $value): string => $this->normalizeSerial($value))
                ->filter(fn (string $value): bool => $value !== '')
                ->values()
                ->all();

            if ($serials === []) {
                throw ValidationException::withMessages([
                    'serial_numbers' => 'Informe pelo menos um número de série do fabricante.',
                ]);
            }

            if (count($serials) !== count(array_unique($serials))) {
                throw ValidationException::withMessages([
                    'serial_numbers' => 'Existem números de série repetidos na lista informada.',
                ]);
            }

            $this->ensureSerialsAreAvailable($product, $serials, 'serial_numbers');
        } else {
            $prefix = (string) ($data['prefix'] ?? 'INT');
            $quantity = (int) ($data['quantity'] ?? 0);
            $start = filled($data['start_number'] ?? null) ? (int) $data['start_number'] : null;

            if ($quantity < 1 || $quantity > 500) {
                throw ValidationException::withMessages([
                    'quantity' => 'Informe uma quantidade entre 1 e 500 unidades.',
                ]);
            }

            $serials = $this->generateInternalNumbers($product, $prefix, $quantity, $start);
        }

        return DB::transaction(function () use ($product, $serials, $metadata): array {
            $created = [];

            foreach ($serials as $serialNumber) {
                $created[] = ProductSerial::create([
                    'company_id' => $product->company_id,
                    'product_id' => $product->getKey(),
                    'serial_number' => $serialNumber,
                    ...$metadata,
                ]);
            }

            return $created;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function update(ProductSerial $serial, array $data): ProductSerial
    {
        $product = $serial->product;

        if (! $product instanceof Product) {
            throw ValidationException::withMessages([
                'serial_number' => 'Produto da unidade não encontrado.',
            ]);
        }

        $serialNumber = $this->normalizeSerial($data['serial_number'] ?? null);

        if ($serialNumber === '') {
            throw ValidationException::withMessages([
                'serial_number' => 'Informe o número de série.',
            ]);
        }

        $this->ensureSerialsAreAvailable($product, [$serialNumber], 'serial_number', $serial->getKey());

        $metadata = $this->metadata($product, $data);
        $oldStatus = $serial->status;

        $serial->update([
            'serial_number' => $serialNumber,
            ...$metadata,
        ]);

        if ($oldStatus !== $serial->status) {
            $serial->addEvent(
                'status',
                'Situação alterada',
                sprintf(
                    'Situação alterada de %s para %s.',
                    ProductSerial::statusLabel($oldStatus),
                    ProductSerial::statusLabel($serial->status),
                ),
            );
        }

        return $serial->refresh();
    }

    /**
     * @return list<string>
     *
     * @throws ValidationException
     */
    public function generateInternalNumbers(Product $product, string $prefix = 'INT', int $quantity = 1, ?int $start = null): array
    {
        $prefix = strtoupper(trim($prefix));

        if ($prefix === '') {
            $prefix = 'INT';
        }

        if (preg_match('/^[A-Z0-9._-]{1,20}$/', $prefix) !== 1) {
            throw ValidationException::withMessages([
                'prefix' => 'Use apenas letras, números, ponto, hífen ou sublinhado no prefixo (até 20 caracteres).',
            ]);
        }

        $quantity = max(1, $quantity);
        $start ??= $this->nextInternalNumber($product, $prefix);

        $serials = [];

        for ($index = 0; $index < $quantity; $index++) {
            $serials[] = sprintf('%s-%06d', $prefix, $start + $index);
        }

        $this->ensureSerialsAreAvailable($product, $serials, 'quantity');

        return $serials;
    }

    public function nextInternalNumber(Product $product, string $prefix = 'INT'): int
    {
        $prefix = strtoupper(trim($prefix));

        if ($prefix === '') {
            $prefix = 'INT';
        }

        $pattern = '/^'.preg_quote($prefix, '/').'-(\d+)$/';
        $max = 0;

        foreach (ProductSerial::withTrashed()
            ->where('company_id', $product->company_id)
            ->where('serial_number', 'like', $prefix.'-%')
            ->pluck('serial_number') as $serialNumber) {
            if (is_string($serialNumber) && preg_match($pattern, $serialNumber, $matches) === 1) {
                $max = max($max, (int) $matches[1]);
            }
        }

        return $max + 1;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    protected function metadata(Product $product, array $data): array
    {
        $status = (string) ($data['status'] ?? ProductSerial::STATUS_IN_STOCK);

        if (! array_key_exists($status, ProductSerial::statusOptions())) {
            throw ValidationException::withMessages([
                'status' => 'Situação inválida para a unidade.',
            ]);
        }

        $condition = (string) ($data['condition'] ?? ProductSerial::CONDITION_NEW);

        if (! array_key_exists($condition, ProductSerial::conditionOptions())) {
            throw ValidationException::withMessages([
                'condition' => 'Condição inválida para a unidade.',
            ]);
        }

        $supplierId = $data['supplier_id'] ?? null;

        if (filled($supplierId)) {
            $supplierExists = Supplier::withTrashed()
                ->where('company_id', $product->company_id)
                ->whereKey($supplierId)
                ->exists();

            if (! $supplierExists) {
                throw ValidationException::withMessages([
                    'supplier_id' => 'Selecione um fornecedor válido desta empresa.',
                ]);
            }
        } else {
            $supplierId = null;
        }

        return [
            'condition' => $condition,
            'status' => $status,
            'supplier_id' => $supplierId,
            'invoice_number' => filled($data['invoice_number'] ?? null) ? trim((string) $data['invoice_number']) : null,
            'purchased_at' => filled($data['purchased_at'] ?? null) ? $data['purchased_at'] : null,
            'warranty_until' => filled($data['warranty_until'] ?? null) ? $data['warranty_until'] : null,
            'location' => filled($data['location'] ?? null) ? trim((string) $data['location']) : null,
            'cost_cents' => round(Money::toCents(
                is_int($data['cost_cents'] ?? null) || is_float($data['cost_cents'] ?? null) || is_string($data['cost_cents'] ?? null)
                    ? ($data['cost_cents'] ?? 0)
                    : 0
            ) / 100, 2),
            'notes' => filled($data['notes'] ?? null) ? trim((string) $data['notes']) : null,
        ];
    }

    protected function normalizeSerial(mixed $value): string
    {
        return mb_strtoupper(trim((string) $value));
    }

    /**
     * @param  list<string>  $serials
     *
     * @throws ValidationException
     */
    protected function ensureSerialsAreAvailable(Product $product, array $serials, string $errorKey, ?string $ignoreId = null): void
    {
        $query = ProductSerial::withTrashed()
            ->where('company_id', $product->company_id)
            ->whereIn('serial_number', $serials);

        if ($ignoreId !== null) {
            $query->whereKeyNot($ignoreId);
        }

        $existing = $query->pluck('serial_number')->all();

        if ($existing !== []) {
            throw ValidationException::withMessages([
                $errorKey => 'Já existe(m) unidade(s) com o(s) número(s) de série: '.implode(', ', $existing).'.',
            ]);
        }
    }
}
