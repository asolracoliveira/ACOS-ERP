<?php

namespace App\Modules\Estoque\Models;

use App\Casts\MoneyCast;
use App\Modules\Core\Concerns\Auditable;
use App\Modules\Core\Concerns\BelongsToCompany;
use App\Modules\Core\Models\Supplier;
use App\Modules\Estoque\Enums\ProductKind;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'company_id',
    'sku',
    'name',
    'kind',
    'sell_on_ecommerce',
    'category_id',
    'subcategory_id',
    'brand_id',
    'supplier_id',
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
    'location_units',
    'location_shelf',
    'location_number',
    'is_active',
])]
class Product extends Model
{
    use Auditable, BelongsToCompany, HasUuids, SoftDeletes;

    protected $attributes = [
        'kind' => 'simple',
    ];

    /**
     * Unidades de localização disponíveis no cadastro de produtos.
     *
     * @var array<string, string>
     */
    public const LOCATION_UNITS = [
        'matriz' => 'Matriz',
        'filial' => 'Filial',
    ];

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
            'kind' => ProductKind::class,
            'cost_cents' => MoneyCast::class,
            'price_cents' => MoneyCast::class,
            'sell_on_ecommerce' => 'boolean',
            'manages_batches' => 'boolean',
            'manages_serials' => 'boolean',
            'min_stock' => 'decimal:3',
            'location_units' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class, 'category_id')->withTrashed();
    }

    public function subcategory(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class, 'subcategory_id')->withTrashed();
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(ProductBrand::class, 'brand_id')->withTrashed();
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'supplier_id')->withTrashed();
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

    public function variations(): HasMany
    {
        return $this->hasMany(ProductVariation::class)->orderBy('code');
    }

    public function kitItems(): HasMany
    {
        return $this->hasMany(ProductKitItem::class)->orderBy('component_product_id');
    }

    /**
     * Saldo atual calculado pelas movimentações (entradas menos saídas).
     */
    public function stockBalance(?string $warehouseId = null): float
    {
        $query = StockMovement::query()
            ->where('company_id', $this->company_id)
            ->where('product_id', $this->getKey());

        if (filled($warehouseId)) {
            $query->where('warehouse_id', $warehouseId);
        }

        $incoming = (float) (clone $query)->where('type', StockMovement::TYPE_IN)->sum('quantity');
        $outgoing = (float) (clone $query)->where('type', StockMovement::TYPE_OUT)->sum('quantity');

        return round($incoming - $outgoing, 3);
    }

    public function isLowStock(): bool
    {
        if ((float) $this->min_stock <= 0) {
            return false;
        }

        return $this->stockBalance() <= (float) $this->min_stock;
    }

    public function marginPercent(): ?float
    {
        $price = (float) $this->price_cents;
        $cost = (float) $this->cost_cents;

        if ($price <= 0) {
            return null;
        }

        return round((($price - $cost) / $price) * 100, 1);
    }

    public function markupPercent(): ?float
    {
        $price = (float) $this->price_cents;
        $cost = (float) $this->cost_cents;

        if ($cost <= 0) {
            return null;
        }

        return round((($price - $cost) / $cost) * 100, 1);
    }

    /**
     * @return list<string>
     */
    public function locationUnitLabels(): array
    {
        $units = is_array($this->location_units) ? $this->location_units : [];

        return array_values(array_filter(array_map(
            fn (mixed $unit): ?string => self::LOCATION_UNITS[$unit] ?? null,
            $units,
        )));
    }

    public function locationLabel(): string
    {
        $parts = [];

        $units = $this->locationUnitLabels();

        if ($units !== []) {
            $parts[] = implode(' / ', $units);
        }

        if (filled($this->location_shelf)) {
            $parts[] = 'Prateleira/Corredor '.$this->location_shelf;
        }

        if (filled($this->location_number)) {
            $parts[] = 'Nº '.$this->location_number;
        }

        return implode(' · ', $parts);
    }
}
