<?php

namespace App\Modules\Core\Policies\Concerns;

use App\Models\User;
use App\Modules\Core\Enums\CompanyRole;
use App\Modules\Core\Models\Company;
use Filament\Facades\Filament;

trait AuthorizesCompanyRoles
{
    /**
     * Resolve the user's role in the given company, defaulting to the active Filament tenant.
     */
    protected function roleOf(User $user, Company|string|null $company = null): ?CompanyRole
    {
        $companyId = match (true) {
            $company instanceof Company => $company->getKey(),
            is_string($company) => $company,
            default => Filament::getTenant()?->getKey(),
        };

        return $companyId ? $user->companyRole($companyId) : null;
    }

    /**
     * Check whether the user has one of the given roles in the company.
     *
     * @param  list<CompanyRole>  $roles
     */
    protected function hasAnyRole(User $user, array $roles, Company|string|null $company = null): bool
    {
        $role = $this->roleOf($user, $company);

        return $role !== null && in_array($role, $roles, true);
    }

    protected function canViewCompanyData(User $user, Company|string|null $company = null): bool
    {
        return $this->roleOf($user, $company) !== null;
    }

    protected function canManageCatalog(User $user, Company|string|null $company = null): bool
    {
        return $this->hasAnyRole($user, [CompanyRole::Admin, CompanyRole::Gestor], $company);
    }

    protected function canManageStock(User $user, Company|string|null $company = null): bool
    {
        return $this->hasAnyRole($user, [CompanyRole::Admin, CompanyRole::Gestor, CompanyRole::Tecnico], $company);
    }

    protected function canForceDelete(User $user, Company|string|null $company = null): bool
    {
        return $this->hasAnyRole($user, [CompanyRole::Admin], $company);
    }
}
