<?php

namespace App\Modules\Financeiro\Models;

use App\Modules\Core\Concerns\Auditable;
use App\Modules\Core\Concerns\BelongsToCompany;
use App\Modules\Financeiro\Enums\CardReconciliationStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'company_id',
    'card_reconciliation_id',
    'installment_number',
    'total_installments',
    'due_date',
    'expected_gross_amount_cents',
    'expected_fee_amount_cents',
    'expected_net_amount_cents',
    'expected_fee_percent',
    'realized_gross_amount_cents',
    'realized_fee_amount_cents',
    'realized_net_amount_cents',
    'realized_compensation_date',
    'status',
    'financial_entry_id',
    'notes',
])]
class CardReconciliationSchedule extends Model
{
    use Auditable, BelongsToCompany, HasUuids;

    protected function casts(): array
    {
        return [
            'installment_number' => 'integer',
            'total_installments' => 'integer',
            'due_date' => 'date',
            'expected_gross_amount_cents' => 'integer',
            'expected_fee_amount_cents' => 'integer',
            'expected_net_amount_cents' => 'integer',
            'expected_fee_percent' => 'float',
            'realized_gross_amount_cents' => 'integer',
            'realized_fee_amount_cents' => 'integer',
            'realized_net_amount_cents' => 'integer',
            'realized_compensation_date' => 'date',
            'status' => CardReconciliationStatus::class,
        ];
    }

    public function cardReconciliation(): BelongsTo
    {
        return $this->belongsTo(CardReconciliation::class);
    }

    public function financialEntry(): BelongsTo
    {
        return $this->belongsTo(FinancialEntry::class);
    }
}
