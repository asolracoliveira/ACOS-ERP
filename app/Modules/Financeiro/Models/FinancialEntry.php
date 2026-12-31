<?php

namespace App\Modules\Financeiro\Models;

use App\Models\User;
use App\Modules\Core\Concerns\Auditable;
use App\Modules\Core\Concerns\BelongsToCompany;
use App\Modules\Core\Models\Customer;
use App\Modules\Core\Models\Supplier;
use App\Modules\Financeiro\Enums\FinancialEntryDirection;
use App\Modules\Financeiro\Enums\FinancialEntryStatus;
use App\Modules\Financeiro\Enums\FinancialEntryType;
use App\Modules\Vendas\Models\Sale;
use DomainException;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'company_id',
    'type',
    'chart_of_account_id',
    'customer_id',
    'supplier_id',
    'service_order_id',
    'sale_id',
    'description',
    'document_number',
    'issue_date',
    'competence_date',
    'due_date',
    'original_amount_cents',
    'discount_cents',
    'interest_cents',
    'penalty_cents',
    'settled_amount_cents',
    'status',
    'entry_type',
    'group_uuid',
    'installment_number',
    'total_installments',
    'notes',
    'created_by',
    'updated_by',
])]
class FinancialEntry extends Model
{
    use Auditable, BelongsToCompany, HasUuids, SoftDeletes;

    /**
     * Prevent deleting entries that already have settlements.
     */
    protected static function booted(): void
    {
        static::deleting(function (FinancialEntry $entry): void {
            if ($entry->settled_amount_cents > 0 || $entry->settlements()->exists()) {
                throw new DomainException('Lançamento com baixa não pode ser excluído; use o cancelamento.');
            }
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => FinancialEntryDirection::class,
            'status' => FinancialEntryStatus::class,
            'entry_type' => FinancialEntryType::class,
            'issue_date' => 'date',
            'competence_date' => 'date',
            'due_date' => 'date',
            'original_amount_cents' => 'integer',
            'discount_cents' => 'integer',
            'interest_cents' => 'integer',
            'penalty_cents' => 'integer',
            'settled_amount_cents' => 'integer',
            'installment_number' => 'integer',
            'total_installments' => 'integer',
        ];
    }

    public function chartAccount(): BelongsTo
    {
        return $this->belongsTo(ChartOfAccount::class, 'chart_of_account_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function settlements(): HasMany
    {
        return $this->hasMany(FinancialSettlement::class, 'financial_entry_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Outstanding principal amount in cents.
     */
    public function remainingAmountCents(): int
    {
        return max(0, $this->original_amount_cents - $this->settled_amount_cents);
    }

    /**
     * Whether the entry is open/partial and past due.
     */
    public function isOverdue(): bool
    {
        return in_array($this->status, [FinancialEntryStatus::Open, FinancialEntryStatus::PartiallySettled], true)
            && $this->due_date !== null
            && $this->due_date->lt(today());
    }
}
