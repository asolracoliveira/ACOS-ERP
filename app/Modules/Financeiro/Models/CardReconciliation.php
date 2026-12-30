<?php

namespace App\Modules\Financeiro\Models;

use App\Models\User;
use App\Modules\Core\Concerns\Auditable;
use App\Modules\Core\Concerns\BelongsToCompany;
use App\Modules\Financeiro\Enums\CardFeeBearer;
use App\Modules\Financeiro\Enums\CardPaymentMethod;
use App\Modules\Financeiro\Enums\CardReconciliationStatus;
use App\Modules\Vendas\Models\Sale;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'company_id',
    'acquirer_id',
    'card_brand_id',
    'sale_id',
    'sale_number',
    'payment_method',
    'emission_date',
    'due_date',
    'installment_number',
    'total_installments',
    'compensation_date',
    'gross_amount_cents',
    'fee_amount_cents',
    'fee_bearer',
    'actual_fee_percent',
    'net_amount_cents',
    'status',
    'reconciled_at',
    'reconciled_by',
    'external_reference',
    'notes',
])]
class CardReconciliation extends Model
{
    use Auditable, BelongsToCompany, HasUuids, SoftDeletes;

    protected static function booted(): void
    {
        static::saving(function (CardReconciliation $record): void {
            $record->gross_amount_cents = max(0, (int) $record->gross_amount_cents);
            $record->fee_amount_cents = max(0, (int) $record->fee_amount_cents);
            $record->net_amount_cents = $record->gross_amount_cents - $record->fee_amount_cents;
            $record->actual_fee_percent = $record->gross_amount_cents > 0
                ? round($record->fee_amount_cents / $record->gross_amount_cents * 100, 4)
                : 0;

            $record->total_installments = max(1, (int) $record->total_installments);
            $record->installment_number = max(1, (int) $record->installment_number);

            if ($record->installment_number > $record->total_installments) {
                $record->total_installments = $record->installment_number;
            }
        });
    }

    protected function casts(): array
    {
        return [
            'payment_method' => CardPaymentMethod::class,
            'fee_bearer' => CardFeeBearer::class,
            'status' => CardReconciliationStatus::class,
            'emission_date' => 'date',
            'due_date' => 'date',
            'compensation_date' => 'date',
            'installment_number' => 'integer',
            'total_installments' => 'integer',
            'gross_amount_cents' => 'integer',
            'fee_amount_cents' => 'integer',
            'actual_fee_percent' => 'float',
            'net_amount_cents' => 'integer',
            'reconciled_at' => 'datetime',
        ];
    }

    public function acquirer(): BelongsTo
    {
        return $this->belongsTo(Acquirer::class)->withTrashed();
    }

    public function cardBrand(): BelongsTo
    {
        return $this->belongsTo(CardBrand::class)->withTrashed();
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function reconciledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reconciled_by');
    }

    public function installmentLabel(): string
    {
        return "{$this->installment_number}/{$this->total_installments}";
    }

    public function saleLabel(): string
    {
        return filled($this->sale_number) ? "Venda - {$this->sale_number}" : 'Venda não informada';
    }

    public function isReconciled(): bool
    {
        return $this->status === CardReconciliationStatus::Reconciled;
    }

    public function expectedFeePercent(): ?float
    {
        $fee = $this->acquirer?->feeFor($this->payment_method, $this->total_installments, $this->card_brand_id);

        return $fee !== null ? (float) $fee->fee_percent : null;
    }

    public function expectedFeeCents(): ?int
    {
        $percent = $this->expectedFeePercent();

        if ($percent === null) {
            return null;
        }

        return (int) round($this->gross_amount_cents * $percent / 100);
    }

    public function feeDifferenceCents(): ?int
    {
        $expected = $this->expectedFeeCents();

        return $expected === null ? null : $this->fee_amount_cents - $expected;
    }

    public function hasRoundingOnlyFeeDifference(int $toleranceCents = 1): bool
    {
        $difference = $this->feeDifferenceCents();

        return $difference !== null && abs($difference) <= $toleranceCents;
    }
}
