<?php

namespace App\Modules\Financeiro\Models;

use App\Modules\Core\Concerns\Auditable;
use App\Modules\Core\Concerns\BelongsToCompany;
use App\Modules\Financeiro\Enums\PaymentMethodType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'company_id',
    'name',
    'type',
    'is_active',
    'position',
])]
class PaymentMethod extends Model
{
    use Auditable, BelongsToCompany, HasUuids, SoftDeletes;

    protected static function booted(): void
    {
        static::creating(function (PaymentMethod $method): void {
            if ((int) $method->position > 0) {
                return;
            }

            $method->position = ((int) static::withTrashed()
                ->where('company_id', $method->company_id)
                ->max('position')) + 1;
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => PaymentMethodType::class,
            'is_active' => 'boolean',
            'position' => 'integer',
        ];
    }
}
