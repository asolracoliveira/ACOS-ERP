<?php

namespace App\Modules\Core\Models;

use App\Models\User;
use App\Modules\Core\Database\Factories\CompanyFactory;
use App\Modules\Core\Enums\CompanyRole;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable([
    'corporate_name',
    'trade_name',
    'cnpj',
    'state_registration',
    'municipal_registration',
    'email',
    'phone',
    'address_street',
    'address_number',
    'address_complement',
    'address_district',
    'address_city',
    'address_state',
    'address_postal_code',
    'tax_regime',
    'is_active',
])]
#[UseFactory(CompanyFactory::class)]
class Company extends Model
{
    /** @use HasFactory<CompanyFactory> */
    use HasFactory, HasUuids;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * Display name used by Filament and other UI layers.
     */
    protected function name(): Attribute
    {
        return Attribute::get(
            fn (): string => $this->trade_name ?: $this->corporate_name,
        );
    }

    /**
     * Users that belong to this company with their role per company.
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'company_user')
            ->using(CompanyUser::class)
            ->withPivot('role')
            ->withTimestamps();
    }

    /**
     * Role of the user in this company.
     */
    public function roleFor(User $user): ?CompanyRole
    {
        $role = $this->users()
            ->where('users.id', $user->getKey())
            ->first()
            ?->pivot
            ?->role;

        return $role instanceof CompanyRole ? $role : null;
    }
}
