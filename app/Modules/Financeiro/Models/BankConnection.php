<?php

namespace App\Modules\Financeiro\Models;

use App\Modules\Core\Concerns\BelongsToCompany;
use App\Modules\Financeiro\Enums\BankConnectionStatus;
use App\Modules\Financeiro\Enums\BankEnvironment;
use App\Modules\Financeiro\Enums\BankInstitution;
use App\Modules\Financeiro\Enums\BankIntegrationProvider;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'company_id',
    'financial_account_id',
    'bank_id',
    'name',
    'institution',
    'provider',
    'environment',
    'status',
    'credentials',
    'last_balance_cents',
    'last_synced_at',
    'last_error',
])]
class BankConnection extends Model
{
    use BelongsToCompany, HasUuids, SoftDeletes;

    /** @var list<string> */
    protected $hidden = ['credentials'];

    protected function casts(): array
    {
        return [
            'institution' => BankInstitution::class,
            'provider' => BankIntegrationProvider::class,
            'environment' => BankEnvironment::class,
            'status' => BankConnectionStatus::class,
            'credentials' => 'encrypted:array',
            'last_balance_cents' => 'integer',
            'last_synced_at' => 'datetime',
        ];
    }

    public function bank(): BelongsTo
    {
        return $this->belongsTo(Bank::class, 'bank_id');
    }

    public function financialAccount(): BelongsTo
    {
        return $this->belongsTo(FinancialAccount::class, 'financial_account_id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(BankTransaction::class, 'bank_connection_id');
    }

    public function imports(): HasMany
    {
        return $this->hasMany(BankStatementImport::class, 'bank_connection_id');
    }

    /**
     * @return array<string, mixed>
     */
    public function credentialsArray(): array
    {
        $credentials = $this->credentials;

        return is_array($credentials) ? $credentials : [];
    }

    public function credential(string $key, mixed $default = null): mixed
    {
        return $this->credentialsArray()[$key] ?? $default;
    }
}
