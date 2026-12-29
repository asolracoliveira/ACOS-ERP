<?php

namespace App\Modules\Financeiro\Models;

use App\Modules\Core\Concerns\Auditable;
use App\Modules\Core\Concerns\BelongsToCompany;
use App\Modules\Financeiro\Enums\FinancialAccountType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'company_id',
    'name',
    'type',
    'bank_id',
    'bank_name',
    'agency',
    'account_number',
    'chart_of_account_id',
    'initial_balance_cents',
    'is_active',
])]
class FinancialAccount extends Model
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
            'type' => FinancialAccountType::class,
            'initial_balance_cents' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function bank(): BelongsTo
    {
        return $this->belongsTo(Bank::class, 'bank_id');
    }

    public function chartAccount(): BelongsTo
    {
        return $this->belongsTo(ChartOfAccount::class, 'chart_of_account_id');
    }

    public function settlements(): HasMany
    {
        return $this->hasMany(FinancialSettlement::class, 'financial_account_id');
    }

    public function bankConnections(): HasMany
    {
        return $this->hasMany(BankConnection::class, 'financial_account_id');
    }

    public function bankTransactions(): HasMany
    {
        return $this->hasMany(BankTransaction::class, 'financial_account_id');
    }

    /**
     * Saldo atual gerencial: saldo inicial + baixas recebidas - baixas pagas.
     */
    public function currentBalanceCents(): int
    {
        $totals = $this->settlements()
            ->join('financial_entries', 'financial_entries.id', '=', 'financial_settlements.financial_entry_id')
            ->selectRaw("
                COALESCE(SUM(CASE WHEN financial_entries.type = 'receivable' THEN financial_settlements.amount_cents ELSE 0 END), 0) AS inflows,
                COALESCE(SUM(CASE WHEN financial_entries.type = 'payable' THEN financial_settlements.amount_cents ELSE 0 END), 0) AS outflows
            ")
            ->first();

        return $this->initial_balance_cents
            + (int) ($totals->inflows ?? 0)
            - (int) ($totals->outflows ?? 0);
    }
}
