<?php

namespace App\Modules\Financeiro\Models;

use App\Modules\Core\Concerns\Auditable;
use App\Modules\Financeiro\Enums\CardFeeBearer;
use App\Modules\Financeiro\Enums\CardPaymentMethod;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable([
    'acquirer_id',
    'card_type',
    'installment_from',
    'installment_to',
    'fee_percent',
    'fee_bearer',
    'is_active',
])]
class AcquirerFee extends Model
{
    use Auditable, HasUuids;

    protected static function booted(): void
    {
        static::saving(function (AcquirerFee $fee): void {
            $fee->installment_from = max(1, (int) $fee->installment_from);
            $fee->installment_to = max($fee->installment_from, (int) $fee->installment_to);
            $fee->fee_percent = max(0, round((float) $fee->fee_percent, 2));
            $fee->fee_bearer = $fee->fee_bearer ?: CardFeeBearer::Merchant->value;
        });
    }

    protected function casts(): array
    {
        return [
            'card_type' => CardPaymentMethod::class,
            'installment_from' => 'integer',
            'installment_to' => 'integer',
            'fee_percent' => 'decimal:2',
            'fee_bearer' => CardFeeBearer::class,
            'is_active' => 'boolean',
        ];
    }

    public function acquirer(): BelongsTo
    {
        return $this->belongsTo(Acquirer::class);
    }

    public function cardBrands(): BelongsToMany
    {
        return $this->belongsToMany(CardBrand::class, 'acquirer_fee_card_brand')
            ->withTrashed()
            ->withTimestamps()
            ->orderBy('card_brands.name');
    }

    public function rangeLabel(): string
    {
        if ($this->installment_from === $this->installment_to) {
            return (string) $this->installment_from;
        }

        return "{$this->installment_from} a {$this->installment_to}";
    }
}
