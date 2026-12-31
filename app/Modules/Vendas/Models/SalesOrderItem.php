<?php

namespace App\Modules\Vendas\Models;

use App\Modules\Core\Concerns\Auditable;
use App\Modules\Core\Concerns\BelongsToCompany;
use App\Modules\Estoque\Models\Product;
use App\Modules\Estoque\Models\Service;
use App\Modules\Vendas\Enums\SaleItemType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'company_id',
    'sales_order_id',
    'type',
    'product_id',
    'service_id',
    'description',
    'quantity',
    'unit_price_cents',
    'unit_cost_cents',
    'subtotal_cents',
])]
class SalesOrderItem extends Model
{
    use Auditable, BelongsToCompany, HasUuids;

    protected function casts(): array
    {
        return [
            'type' => SaleItemType::class,
            'quantity' => 'decimal:3',
            'unit_price_cents' => 'integer',
            'unit_cost_cents' => 'integer',
            'subtotal_cents' => 'integer',
        ];
    }

    public function salesOrder(): BelongsTo
    {
        return $this->belongsTo(SalesOrder::class, 'sales_order_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }
}
