<?php

namespace App\Modules\Financeiro\Models;

use App\Modules\Core\Concerns\Auditable;
use App\Modules\Core\Concerns\BelongsToCompany;
use App\Modules\Financeiro\Enums\AccountType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'company_id',
    'parent_id',
    'code',
    'name',
    'type',
    'allows_posting',
    'is_active',
])]
class ChartOfAccount extends Model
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
            'type' => AccountType::class,
            'allows_posting' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Parent account in the hierarchy.
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * Child accounts.
     */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }
}
