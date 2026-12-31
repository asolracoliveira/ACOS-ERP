<?php

namespace App\Modules\OrdemServico\Models;

use App\Modules\Core\Concerns\Auditable;
use App\Modules\Core\Concerns\BelongsToCompany;
use App\Modules\Estoque\Models\Product;
use App\Modules\Estoque\Models\Service;
use App\Modules\OrdemServico\Enums\ServiceOrderItemType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'company_id',
    'service_order_id',
    'type',
    'product_id',
    'service_id',
    'description',
    'quantity',
    'unit_price_cents',
    'unit_cost_cents',
    'subtotal_cents',
])]
class ServiceOrderItem extends Model
{
    use Auditable, BelongsToCompany, HasUuids;

    protected function casts(): array
    {
        return [
            'type' => ServiceOrderItemType::class,
            'quantity' => 'decimal:3',
            'unit_price_cents' => 'integer',
            'unit_cost_cents' => 'integer',
            'subtotal_cents' => 'integer',
        ];
    }

    public function serviceOrder(): BelongsTo
    {
        return $this->belongsTo(ServiceOrder::class, 'service_order_id');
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
