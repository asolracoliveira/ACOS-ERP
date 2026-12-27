<?php

namespace App\Modules\Financeiro\Models;

use App\Modules\Core\Concerns\Auditable;
use App\Modules\Core\Concerns\BelongsToCompany;
use App\Modules\Core\Models\Company;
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
     * Opções de meios de pagamento ordenadas pela posição configurada na lista.
     *
     * @return array<string, string>
     */
    public static function orderedOptions(Company $company, bool $onlyActive = true): array
    {
        $query = static::query()->where('company_id', $company->getKey());

        if ($onlyActive) {
            $query->where('is_active', true);
        }

        return $query
            ->orderBy('position')
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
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
