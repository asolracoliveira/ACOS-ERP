<?php

namespace App\Modules\Estoque\Models;

use App\Casts\MoneyCast;
use App\Modules\Core\Concerns\Auditable;
use App\Modules\Core\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'company_id',
    'sku',
    'name',
    'description',
    'barcode',
    'unit',
    'ncm',
    'cest',
    'cost_cents',
    'price_cents',
    'manages_batches',
    'manages_serials',
    'min_stock',
    'is_active',
])]
class Product extends Model
{
    use Auditable, BelongsToCompany, HasUuids, SoftDeletes;

    protected static function booted(): void
    {
        static::saving(function (Product $product): void {
            if (filled($product->getAttribute('sku'))) {
                return;
            }

            $query = static::withTrashed()
                ->where('company_id', $product->getAttribute('company_id'));

            if ($product->exists) {
                $query->where($product->getKeyName(), '!=', $product->getKey());
            }

            $max = 0;

            foreach ($query->pluck('sku') as $sku) {
                if (ctype_digit((string) $sku)) {
                    $max = max($max, (int) $sku);
                }
            }

            $product->setAttribute('sku', sprintf('%04d', $max + 1));
        });
    }

    /**
     * Normaliza o SKU para somente dígitos, no padrão 0001.
     */
    protected function sku(): Attribute
    {
        return Attribute::make(
            set: function (?string $value): ?string {
                if (blank($value)) {
                    return null;
                }

                $digits = preg_replace('/\D+/', '', $value) ?? '';

                if ($digits === '') {
                    return null;
                }

                return str_pad(ltrim($digits, '0') ?: '0', 4, '0', STR_PAD_LEFT);
            },
        );
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'cost_cents' => MoneyCast::class,
            'price_cents' => MoneyCast::class,
            'manages_batches' => 'boolean',
            'manages_serials' => 'boolean',
            'min_stock' => 'decimal:3',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Batches belonging to this product.
     */
    public function batches(): HasMany
    {
        return $this->hasMany(ProductBatch::class);
    }

    /**
     * Serial numbers belonging to this product.
     */
    public function serials(): HasMany
    {
        return $this->hasMany(ProductSerial::class);
    }

    /**
     * Stock movements recorded for this product.
     */
    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }
}
