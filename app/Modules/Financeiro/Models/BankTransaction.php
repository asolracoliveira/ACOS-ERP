<?php

namespace App\Modules\Financeiro\Models;

use App\Modules\Core\Concerns\Auditable;
use App\Modules\Core\Concerns\BelongsToCompany;
use App\Modules\Financeiro\Enums\BankIntegrationProvider;
use App\Modules\Financeiro\Enums\BankTransactionStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'company_id',
    'financial_account_id',
    'bank_connection_id',
    'bank_statement_import_id',
    'provider',
    'external_id',
    'transaction_date',
    'amount_cents',
    'balance_cents',
    'description',
    'counterparty_name',
    'counterparty_document',
    'category',
    'raw_payload',
    'status',
    'matched_financial_settlement_id',
    'matched_financial_entry_id',
    'reconciled_at',
    'notes',
])]
class BankTransaction extends Model
{
    use Auditable, BelongsToCompany, HasUuids;

    protected function casts(): array
    {
        return [
            'provider' => BankIntegrationProvider::class,
            'transaction_date' => 'date',
            'amount_cents' => 'integer',
            'balance_cents' => 'integer',
            'raw_payload' => 'array',
            'status' => BankTransactionStatus::class,
            'reconciled_at' => 'datetime',
        ];
    }

    public function financialAccount(): BelongsTo
    {
        return $this->belongsTo(FinancialAccount::class, 'financial_account_id');
    }

    public function bankConnection(): BelongsTo
    {
        return $this->belongsTo(BankConnection::class, 'bank_connection_id');
    }

    public function statementImport(): BelongsTo
    {
        return $this->belongsTo(BankStatementImport::class, 'bank_statement_import_id');
    }

    public function matchedSettlement(): BelongsTo
    {
        return $this->belongsTo(FinancialSettlement::class, 'matched_financial_settlement_id');
    }

    public function matchedEntry(): BelongsTo
    {
        return $this->belongsTo(FinancialEntry::class, 'matched_financial_entry_id');
    }

    public function isCredit(): bool
    {
        return $this->amount_cents >= 0;
    }
}
