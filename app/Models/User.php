<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Modules\Core\Enums\CompanyRole;
use App\Modules\Core\Models\Company;
use App\Modules\Core\Models\CompanyUser;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasTenants;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser, HasTenants
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasUuids, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Companies that the user is a member of.
     */
    public function companies(): BelongsToMany
    {
        return $this->belongsToMany(Company::class, 'company_user')
            ->using(CompanyUser::class)
            ->withPivot('role')
            ->withTimestamps();
    }

    /**
     * Role of the user in the given company.
     */
    public function companyRole(Company|string|null $company): ?CompanyRole
    {
        if ($company === null) {
            return null;
        }

        $companyId = $company instanceof Company ? $company->getKey() : $company;

        if (! is_string($companyId) || $companyId === '') {
            return null;
        }

        $role = $this->companies()
            ->where('companies.id', $companyId)
            ->first()
            ?->pivot
            ?->role;

        return $role instanceof CompanyRole ? $role : null;
    }

    /**
     * Determine whether the user can access the given Filament panel.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->companies()->where('companies.is_active', true)->exists();
    }

    /**
     * Determine whether the user can access the given tenant.
     */
    public function canAccessTenant(Model $tenant): bool
    {
        if (! $tenant instanceof Company) {
            return false;
        }

        return $this->companies()
            ->where('companies.id', $tenant->getKey())
            ->where('companies.is_active', true)
            ->exists();
    }

    /**
     * Tenants available to the user in the given panel.
     *
     * @return array<int, Model>|Collection
     */
    public function getTenants(Panel $panel): array|Collection
    {
        return $this->companies()
            ->where('companies.is_active', true)
            ->orderBy('companies.trade_name')
            ->orderBy('companies.corporate_name')
            ->get();
    }
}
