<?php

namespace App\Modules\Estoque\Models;

use App\Modules\Core\Concerns\Auditable;
use App\Modules\Core\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

#[Fillable([
    'company_id',
    'product_id',
    'product_batch_id',
    'serial_number',
    'status',
])]
class ProductSerial extends Model
{
    use Auditable, BelongsToCompany, HasUuids, SoftDeletes;

    public const STATUS_IN_STOCK = 'in_stock';

    public const STATUS_RESERVED = 'reserved';

    public const STATUS_SOLD = 'sold';

    public const STATUS_DEFECTIVE = 'defective';

    /**
     * Select options for the serial status.
     *
     * @return array<string, string>
     */
    public static function statusOptions(): array
    {
        return [
            self::STATUS_IN_STOCK => 'Em estoque',
            self::STATUS_RESERVED => 'Reservado',
            self::STATUS_SOLD => 'Vendido',
            self::STATUS_DEFECTIVE => 'Defeituoso',
        ];
    }

    /**
     * Human-readable label for a serial status.
     */
    public static function statusLabel(?string $status): string
    {
        return self::statusOptions()[$status] ?? ($status ? Str::headline($status) : '—');
    }

    /**
     * Filament badge color for a serial status.
     */
    public static function statusColor(?string $status): string
    {
        return match ($status) {
            self::STATUS_IN_STOCK => 'success',
            self::STATUS_RESERVED => 'warning',
            self::STATUS_SOLD => 'info',
            self::STATUS_DEFECTIVE => 'danger',
            default => 'gray',
        };
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [];
    }

    /**
     * Product that owns the serial number.
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Batch that owns the serial number, when applicable.
     */
    public function batch(): BelongsTo
    {
        return $this->belongsTo(ProductBatch::class, 'product_batch_id');
    }

    /**
     * Stock movements recorded for this serial number.
     */
    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }
}
