<?php

namespace App\Modules\Financeiro\Models;

use App\Models\User;
use App\Modules\Core\Concerns\Auditable;
use App\Modules\Core\Concerns\BelongsToCompany;
use App\Modules\Financeiro\Enums\BankIntegrationProvider;
use App\Modules\Financeiro\Enums\BankStatementImportStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'company_id',
    'financial_account_id',
    'bank_connection_id',
    'provider',
    'filename',
    'period_start',
    'period_end',
    'imported_count',
    'duplicate_count',
    'status',
    'error',
    'created_by',
])]
class BankStatementImport extends Model
{
    use Auditable, BelongsToCompany, HasUuids;

    protected function casts(): array
    {
        return [
            'provider' => BankIntegrationProvider::class,
            'status' => BankStatementImportStatus::class,
            'period_start' => 'date',
            'period_end' => 'date',
            'imported_count' => 'integer',
            'duplicate_count' => 'integer',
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

    public function transactions(): HasMany
    {
        return $this->hasMany(BankTransaction::class, 'bank_statement_import_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
