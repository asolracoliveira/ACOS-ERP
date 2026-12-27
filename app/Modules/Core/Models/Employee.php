<?php

namespace App\Modules\Core\Models;

use App\Modules\Core\Concerns\Auditable;
use App\Modules\Core\Concerns\BelongsToCompany;
use App\Modules\Core\Concerns\HasAutoCode;
use App\Modules\Core\Concerns\HasPartyAttributes;
use App\Modules\Core\Enums\Gender;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'company_id',
    'code',
    'name',
    'document',
    'rg',
    'birth_date',
    'gender',
    'email',
    'phone',
    'mobile',
    'whatsapp',
    'position',
    'department',
    'hired_at',
    'salary_cents',
    'terminated_at',
    'address_postal_code',
    'address_street',
    'address_number',
    'address_complement',
    'address_district',
    'address_city',
    'address_state',
    'notes',
    'is_active',
])]
class Employee extends Model
{
    use Auditable, BelongsToCompany, HasAutoCode, HasPartyAttributes, HasUuids, SoftDeletes;

    public const AUTO_CODE_PREFIX = 'FUN';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'gender' => Gender::class,
            'birth_date' => 'date',
            'hired_at' => 'date',
            'terminated_at' => 'date',
            'salary_cents' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
