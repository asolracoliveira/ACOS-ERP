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
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'company_id',
    'acquirer_id',
    'card_brand_id',
    'sale_id',
    'sale_number',
    'acquirer_nsu',
    'payment_method',
    'emission_date',
    'emission_time',
    'due_date',
    'installment_number',
    'total_installments',
    'compensation_date',
    'gross_amount_cents',
    'fee_amount_cents',
    'fee_bearer',
    'actual_fee_percent',
    'net_amount_cents',
    'expected_gross_amount_cents',
    'expected_fee_amount_cents',
    'expected_net_amount_cents',
    'expected_fee_percent',
    'expected_compensation_date',
    'realized_gross_amount_cents',
    'realized_fee_amount_cents',
    'realized_net_amount_cents',
    'realized_fee_percent',
    'realized_compensation_date',
    'realized_at',
    'settlement_plan',
    'status',
    'reconciled_at',
    'reconciled_by',
    'external_reference',
    'import_reference',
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

            if ($record->expected_gross_amount_cents !== null) {
                $record->expected_gross_amount_cents = max(0, (int) $record->expected_gross_amount_cents);
                $record->expected_fee_amount_cents = max(0, (int) ($record->expected_fee_amount_cents ?? 0));
                $record->expected_net_amount_cents = $record->expected_gross_amount_cents - $record->expected_fee_amount_cents;
            }

            if ($record->realized_gross_amount_cents !== null) {
                $record->realized_gross_amount_cents = max(0, (int) $record->realized_gross_amount_cents);
                $record->realized_fee_amount_cents = max(0, (int) ($record->realized_fee_amount_cents ?? 0));
                $record->realized_net_amount_cents = $record->realized_gross_amount_cents - $record->realized_fee_amount_cents;
                $record->realized_fee_percent = $record->realized_gross_amount_cents > 0
                    ? round($record->realized_fee_amount_cents / $record->realized_gross_amount_cents * 100, 4)
                    : 0;
            }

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
            'expected_fee_percent' => 'float',
            'expected_compensation_date' => 'date',
            'realized_fee_percent' => 'float',
            'realized_compensation_date' => 'date',
            'realized_at' => 'datetime',
            'expected_gross_amount_cents' => 'integer',
            'expected_fee_amount_cents' => 'integer',
            'expected_net_amount_cents' => 'integer',
            'realized_gross_amount_cents' => 'integer',
            'realized_fee_amount_cents' => 'integer',
            'realized_net_amount_cents' => 'integer',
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

    public function schedules(): HasMany
    {
        return $this->hasMany(CardReconciliationSchedule::class)->orderBy('installment_number');
    }

    public function reconciledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reconciled_by');
    }

    public function hasRealized(): bool
    {
        return $this->realized_gross_amount_cents !== null;
    }

    public function hasExpected(): bool
    {
        return $this->expected_gross_amount_cents !== null;
    }

    public function isUnlinked(): bool
    {
        return $this->status === CardReconciliationStatus::Unlinked;
    }

    public function expectedGrossCents(): ?int
    {
        return $this->expected_gross_amount_cents !== null ? (int) $this->expected_gross_amount_cents : null;
    }

    public function expectedFeeCentsStored(): ?int
    {
        return $this->expected_fee_amount_cents !== null ? (int) $this->expected_fee_amount_cents : null;
    }

    public function expectedNetCents(): ?int
    {
        return $this->expected_net_amount_cents !== null ? (int) $this->expected_net_amount_cents : null;
    }

    public function actualGrossCents(): int
    {
        return (int) ($this->realized_gross_amount_cents ?? $this->gross_amount_cents);
    }

    public function actualFeeCents(): int
    {
        return (int) ($this->realized_fee_amount_cents ?? $this->fee_amount_cents);
    }

    public function actualNetCents(): int
    {
        return (int) ($this->realized_net_amount_cents ?? $this->net_amount_cents);
    }

    public function actualFeePercent(): float
    {
        return (float) ($this->realized_fee_percent ?? $this->actual_fee_percent);
    }

    public function installmentLabel(): string
    {
        return "{$this->installment_number}/{$this->total_installments}";
    }

    public function saleLabel(): string
    {
        if (filled($this->sale_number)) {
            return ctype_digit((string) $this->sale_number)
                ? 'Venda - '.ltrim((string) $this->sale_number, '0')
                : 'Venda - '.$this->sale_number;
        }

        return $this->sale_id ? 'Venda vinculada' : 'Sem venda vinculada';
    }

    public function isReconciled(): bool
    {
        return $this->status === CardReconciliationStatus::Reconciled;
    }

    public function expectedFeePercent(): ?float
    {
        if ($this->expected_fee_percent !== null) {
            return (float) $this->expected_fee_percent;
        }

        if ($this->expected_gross_amount_cents !== null) {
            return null;
        }

        $fee = $this->acquirer?->feeFor($this->payment_method, $this->total_installments, $this->card_brand_id);

        return $fee !== null ? (float) $fee->fee_percent : null;
    }

    public function expectedFeeCents(): ?int
    {
        if ($this->expected_fee_amount_cents !== null) {
            return (int) $this->expected_fee_amount_cents;
        }

        $percent = $this->expectedFeePercent();

        if ($percent === null) {
            return null;
        }

        $gross = $this->realized_gross_amount_cents ?? $this->gross_amount_cents;

        return (int) round($gross * $percent / 100);
    }

    public function feeDifferenceCents(): ?int
    {
        if ($this->expected_gross_amount_cents !== null && $this->realized_gross_amount_cents === null) {
            return null;
        }

        $expected = $this->expectedFeeCents();

        if ($expected === null) {
            return null;
        }

        return $this->actualFeeCents() - $expected;
    }

    public function hasRoundingOnlyFeeDifference(int $toleranceCents = 1): bool
    {
        $difference = $this->feeDifferenceCents();

        return $difference !== null && abs($difference) <= $toleranceCents;
    }
}
