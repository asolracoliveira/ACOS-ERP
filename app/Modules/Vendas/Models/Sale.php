<?php

namespace App\Modules\Vendas\Models;

use App\Models\User;
use App\Modules\Core\Concerns\Auditable;
use App\Modules\Core\Concerns\BelongsToCompany;
use App\Modules\Core\Models\Customer;
use App\Modules\Core\Models\Seller;
use App\Modules\Financeiro\Models\Acquirer;
use App\Modules\Financeiro\Models\CardBrand;
use App\Modules\Financeiro\Models\CardReconciliation;
use App\Modules\Financeiro\Models\PaymentMethod;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'company_id',
    'number',
    'sales_order_id',
    'sales_order_number',
    'customer_id',
    'seller_id',
    'payment_method_id',
    'acquirer_id',
    'card_brand_id',
    'acquirer_nsu',
    'sale_time',
    'issue_date',
    'expected_delivery_date',
    'payment_terms',
    'installments',
    'first_due_date',
    'interval_days',
    'discount_cents',
    'products_total_cents',
    'services_total_cents',
    'total_cents',
    'negotiation_notes',
    'confirmed_at',
    'created_by',
    'updated_by',
])]
class Sale extends Model
{
    use Auditable, BelongsToCompany, HasUuids, SoftDeletes;

    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'sales_order_number' => 'integer',
            'issue_date' => 'date',
            'expected_delivery_date' => 'date',
            'installments' => 'integer',
            'first_due_date' => 'date',
            'interval_days' => 'integer',
            'discount_cents' => 'integer',
            'products_total_cents' => 'integer',
            'services_total_cents' => 'integer',
            'total_cents' => 'integer',
            'confirmed_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(Seller::class);
    }

    public function paymentMethod(): BelongsTo
    {
        return $this->belongsTo(PaymentMethod::class);
    }

    public function acquirer(): BelongsTo
    {
        return $this->belongsTo(Acquirer::class)->withTrashed();
    }

    public function cardBrand(): BelongsTo
    {
        return $this->belongsTo(CardBrand::class)->withTrashed();
    }

    public function cardReconciliations(): HasMany
    {
        return $this->hasMany(CardReconciliation::class, 'sale_id')->orderBy('installment_number');
    }

    public function salesOrder(): BelongsTo
    {
        return $this->belongsTo(SalesOrder::class, 'sales_order_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(SaleItem::class, 'sale_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
