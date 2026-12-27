<?php

namespace App\Modules\Financeiro\Models;

use App\Models\User;
use App\Modules\Core\Concerns\Auditable;
use App\Modules\Core\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'company_id',
    'financial_entry_id',
    'settlement_date',
    'amount_cents',
    'payment_method_id',
    'financial_account_id',
    'interest_cents',
    'penalty_cents',
    'discount_cents',
    'notes',
    'created_by',
])]
class FinancialSettlement extends Model
{
    use Auditable, BelongsToCompany, HasUuids;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'settlement_date' => 'date',
            'amount_cents' => 'integer',
            'interest_cents' => 'integer',
            'penalty_cents' => 'integer',
            'discount_cents' => 'integer',
        ];
    }

    public function financialEntry(): BelongsTo
    {
        return $this->belongsTo(FinancialEntry::class, 'financial_entry_id');
    }

    public function paymentMethod(): BelongsTo
    {
        return $this->belongsTo(PaymentMethod::class, 'payment_method_id');
    }

    public function financialAccount(): BelongsTo
    {
        return $this->belongsTo(FinancialAccount::class, 'financial_account_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
