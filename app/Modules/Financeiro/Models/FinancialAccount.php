<?php

namespace App\Modules\Financeiro\Models;

use App\Modules\Core\Concerns\Auditable;
use App\Modules\Core\Concerns\BelongsToCompany;
use App\Modules\Financeiro\Enums\FinancialAccountType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'company_id',
    'name',
    'type',
    'bank_name',
    'agency',
    'account_number',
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
}
