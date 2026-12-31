<?php

namespace App\Modules\Vendas\Models;

use App\Models\User;
use App\Modules\Core\Concerns\Auditable;
use App\Modules\Core\Concerns\BelongsToCompany;
use App\Modules\Core\Models\Customer;
use App\Modules\Core\Models\Seller;
use App\Modules\Financeiro\Models\Acquirer;
use App\Modules\Financeiro\Models\CardBrand;
use App\Modules\Financeiro\Models\PaymentMethod;
use App\Modules\Vendas\Enums\SalesOrderStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'company_id',
    'number',
    'customer_id',
    'seller_id',
    'status',
    'issue_date',
    'expected_delivery_date',
    'payment_method_id',
    'acquirer_id',
    'card_brand_id',
    'acquirer_nsu',
    'sale_time',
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
class SalesOrder extends Model
{
    use Auditable, BelongsToCompany, HasUuids, SoftDeletes;

    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'status' => SalesOrderStatus::class,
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

    public function items(): HasMany
    {
        return $this->hasMany(SalesOrderItem::class, 'sales_order_id');
    }

    public function sale(): HasOne
    {
        return $this->hasOne(Sale::class, 'sales_order_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function isEditable(): bool
    {
        return $this->status instanceof SalesOrderStatus
            ? $this->status->isEditable()
            : $this->status !== SalesOrderStatus::Finalizado->value
                && $this->status !== SalesOrderStatus::Cancelado->value;
    }

    public function canEditItems(): bool
    {
        return $this->isEditable() && ! $this->sale()->exists();
    }
}
