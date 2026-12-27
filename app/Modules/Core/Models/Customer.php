<?php

namespace App\Modules\Core\Models;

use App\Modules\Core\Concerns\Auditable;
use App\Modules\Core\Concerns\BelongsToCompany;
use App\Modules\Core\Concerns\HasAutoCode;
use App\Modules\Core\Concerns\HasPartyAttributes;
use App\Modules\Core\Enums\Gender;
use App\Modules\Core\Enums\PersonType;
use App\Modules\Core\Enums\TaxpayerStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'company_id',
    'code',
    'person_type',
    'name',
    'trade_name',
    'document',
    'rg',
    'birth_date',
    'gender',
    'opened_at',
    'state_registration',
    'municipal_registration',
    'taxpayer',
    'email',
    'phone',
    'mobile',
    'whatsapp',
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
class Customer extends Model
{
    use Auditable, BelongsToCompany, HasAutoCode, HasPartyAttributes, HasUuids, SoftDeletes;

    public const AUTO_CODE_PREFIX = '';

    /**
     * Normaliza o código do cliente para somente dígitos, no padrão 0001.
     */
    protected function code(): Attribute
    {
        return Attribute::make(
            set: function (?string $value): ?string {
                if (blank($value)) {
                    return null;
                }

                $digits = preg_replace('/\D+/', '', $value) ?? '';

                if ($digits === '') {
                    return null;
                }

                return str_pad(ltrim($digits, '0') ?: '0', 4, '0', STR_PAD_LEFT);
            },
        );
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'person_type' => PersonType::class,
            'taxpayer' => TaxpayerStatus::class,
            'gender' => Gender::class,
            'birth_date' => 'date',
            'opened_at' => 'date',
            'is_active' => 'boolean',
        ];
    }
}
