<?php

namespace App\Modules\Estoque\Models;

use App\Casts\MoneyCast;
use App\Modules\Core\Concerns\Auditable;
use App\Modules\Core\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Attributes\Fillable;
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
