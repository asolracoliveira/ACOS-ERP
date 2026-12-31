<?php

namespace App\Modules\Estoque\Models;

use App\Casts\MoneyCast;
use App\Modules\Core\Concerns\Auditable;
use App\Modules\Core\Concerns\BelongsToCompany;
use App\Modules\Core\Models\Supplier;
use App\Modules\OrdemServico\Models\ServiceOrder;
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
    'acotech_code',
    'serial_number',
    'condition',
    'supplier_id',
    'invoice_number',
    'purchased_at',
    'warranty_until',
    'location',
    'cost_cents',
    'notes',
    'service_order_id',
    'status',
])]
class ProductSerial extends Model
{
    use Auditable, BelongsToCompany, HasUuids, SoftDeletes;

    public const STATUS_IN_STOCK = 'in_stock';

    public const STATUS_RESERVED = 'reserved';

    public const STATUS_SOLD = 'sold';

    public const STATUS_DEFECTIVE = 'defective';

    public const CONDITION_NEW = 'new';

    public const CONDITION_USED = 'used';

    public const CONDITION_REFURBISHED = 'refurbished';

    protected $attributes = [
        'status' => self::STATUS_IN_STOCK,
        'condition' => self::CONDITION_NEW,
    ];

    protected static function booted(): void
    {
        static::creating(function (ProductSerial $serial): void {
            if (filled($serial->getAttribute('acotech_code'))) {
                return;
            }

            $companyId = $serial->getAttribute('company_id');

            if (blank($companyId)) {
                return;
            }

            $max = 0;

            foreach (static::withTrashed()->where('company_id', $companyId)->pluck('acotech_code') as $code) {
                if (is_string($code) && preg_match('/^ACO-U(\d+)$/', $code, $matches) === 1) {
                    $max = max($max, (int) $matches[1]);
                }
            }

            $serial->setAttribute('acotech_code', sprintf('ACO-U%06d', $max + 1));
        });

        static::created(function (ProductSerial $serial): void {
            $serial->addEvent(
                'entry',
                'Entrada',
                'Unidade recebida e identificada no estoque.',
                ['product_sku' => $serial->product?->sku],
                null,
                $serial->created_at,
            );
        });

        static::updated(function (ProductSerial $serial): void {
            if (! $serial->wasChanged('service_order_id')) {
                return;
            }

            $oldId = $serial->getOriginal('service_order_id');
            $newId = $serial->service_order_id;

            if (filled($oldId)) {
                $oldNumber = ServiceOrder::withTrashed()->whereKey($oldId)->value('number');
                $serial->addEvent(
                    'os_unlink',
                    'Remoção OS',
                    $oldNumber !== null ? "Unidade removida da OS #{$oldNumber}." : 'Unidade removida da ordem de serviço.',
                    ['service_order_number' => $oldNumber],
                    (string) $oldId,
                );
            }

            if (filled($newId)) {
                $newNumber = ServiceOrder::withTrashed()->whereKey($newId)->value('number');
                $serial->addEvent(
                    'os_link',
                    'Vínculo OS',
                    $newNumber !== null ? "Unidade vinculada à OS #{$newNumber}." : 'Unidade vinculada a uma ordem de serviço.',
                    ['service_order_number' => $newNumber],
                    (string) $newId,
                );
            }
        });
    }

    /**
     * Select options for the serial status.
     *
     * @return array<string, string>
     */
    public static function statusOptions(): array
    {
        return [
            self::STATUS_IN_STOCK => 'Disponível',
            self::STATUS_RESERVED => 'Em ordem de serviço',
            self::STATUS_SOLD => 'Vendida',
            self::STATUS_DEFECTIVE => 'Indisponível',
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
     * @return array<string, string>
     */
    public static function conditionOptions(): array
    {
        return [
            self::CONDITION_NEW => 'Novo',
            self::CONDITION_USED => 'Usado',
            self::CONDITION_REFURBISHED => 'Recondicionado',
        ];
    }

    public static function conditionLabel(?string $condition): string
    {
        return self::conditionOptions()[$condition] ?? '—';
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
            'purchased_at' => 'date',
            'warranty_until' => 'date',
        ];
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

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'supplier_id')->withTrashed();
    }

    public function serviceOrder(): BelongsTo
    {
        return $this->belongsTo(ServiceOrder::class, 'service_order_id')->withTrashed();
    }

    public function events(): HasMany
    {
        return $this->hasMany(ProductSerialEvent::class, 'product_serial_id')->orderByDesc('occurred_at')->orderByDesc('created_at');
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    public function addEvent(
        string $type,
        string $title,
        ?string $description = null,
        array $meta = [],
        ?string $serviceOrderId = null,
        mixed $occurredAt = null,
    ): ProductSerialEvent {
        return $this->events()->create([
            'company_id' => $this->company_id,
            'user_id' => auth()->id(),
            'service_order_id' => $serviceOrderId,
            'type' => $type,
            'title' => $title,
            'description' => $description,
            'occurred_at' => $occurredAt ?? now(),
            'meta' => $meta === [] ? null : $meta,
        ]);
    }

    /**
     * Stock movements recorded for this serial number.
     */
    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function trackingLabel(): string
    {
        if ($this->service_order_id !== null && $this->serviceOrder !== null) {
            return 'OS #'.$this->serviceOrder->number;
        }

        return match ($this->status) {
            self::STATUS_SOLD => 'Vendida',
            self::STATUS_DEFECTIVE => 'Indisponível',
            self::STATUS_RESERVED => 'Em ordem de serviço',
            default => 'No estoque',
        };
    }

    public function locationDisplay(): string
    {
        if (filled($this->location)) {
            return (string) $this->location;
        }

        $productLocation = $this->product?->locationLabel() ?? '';

        return $productLocation !== '' ? $productLocation : '—';
    }
}
