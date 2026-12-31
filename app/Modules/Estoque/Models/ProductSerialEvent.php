<?php

namespace App\Modules\Estoque\Models;

use App\Models\User;
use App\Modules\Core\Concerns\BelongsToCompany;
use App\Modules\OrdemServico\Models\ServiceOrder;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'company_id',
    'product_serial_id',
    'user_id',
    'service_order_id',
    'type',
    'title',
    'description',
    'occurred_at',
    'meta',
])]
class ProductSerialEvent extends Model
{
    use BelongsToCompany, HasUuids;

    protected function casts(): array
    {
        return [
            'occurred_at' => 'datetime',
            'meta' => 'array',
        ];
    }

    public function serial(): BelongsTo
    {
        return $this->belongsTo(ProductSerial::class, 'product_serial_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function serviceOrder(): BelongsTo
    {
        return $this->belongsTo(ServiceOrder::class, 'service_order_id')->withTrashed();
    }
}
