<?php

namespace App\Modules\Core\Concerns;

use App\Modules\Core\Models\Company;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToCompany
{
    /**
     * Company that owns the record.
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * Scope a query to a given company.
     */
    public function scopeForCompany(Builder $query, Company|int $company): Builder
    {
        return $query->where(
            'company_id',
            $company instanceof Company ? $company->getKey() : $company,
        );
    }
}
