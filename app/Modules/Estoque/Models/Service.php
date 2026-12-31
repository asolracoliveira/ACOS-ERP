<?php

namespace App\Modules\Estoque\Models;

use App\Casts\MoneyCast;
use App\Modules\Core\Concerns\Auditable;
use App\Modules\Core\Concerns\BelongsToCompany;
use App\Modules\Core\Concerns\HasAutoCode;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'company_id',
    'code',
    'name',
    'description',
    'cost_cents',
    'price_cents',
    'is_active',
])]
class Service extends Model
{
    use Auditable, BelongsToCompany, HasAutoCode, HasUuids, SoftDeletes;

    protected function casts(): array
    {
        return [
            'cost_cents' => MoneyCast::class,
            'price_cents' => MoneyCast::class,
            'is_active' => 'boolean',
        ];
    }

    public function marginPercent(): ?float
    {
        $price = (float) $this->price_cents;
        $cost = (float) $this->cost_cents;

        if ($price <= 0) {
            return null;
        }

        return round((($price - $cost) / $price) * 100, 1);
    }

    public function markupPercent(): ?float
    {
        $price = (float) $this->price_cents;
        $cost = (float) $this->cost_cents;

        if ($cost <= 0) {
            return null;
        }

        return round((($price - $cost) / $cost) * 100, 1);
    }
}
