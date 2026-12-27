<?php

namespace App\Modules\Vendas\Policies\Concerns;

use App\Models\User;
use App\Modules\Core\Enums\CompanyRole;
use App\Modules\Core\Policies\Concerns\AuthorizesCompanyRoles;
use Illuminate\Database\Eloquent\Model;

trait ManagesSalesRecord
{
    use AuthorizesCompanyRoles;

    public function viewAny(User $user): bool
    {
        return $this->roleOf($user) !== null;
    }

    public function view(User $user, Model $record): bool
    {
        return $this->roleOf($user, $record->getAttribute('company_id')) !== null;
    }

    public function create(User $user): bool
    {
        return $this->canManageSales($user);
    }

    public function update(User $user, Model $record): bool
    {
        return $this->canManageSales($user, $record->getAttribute('company_id'));
    }

    public function delete(User $user, Model $record): bool
    {
        return $this->canManageSales($user, $record->getAttribute('company_id'));
    }

    public function restore(User $user, Model $record): bool
    {
        return $this->canManageSales($user, $record->getAttribute('company_id'));
    }

    public function forceDelete(User $user, Model $record): bool
    {
        return $this->canForceDelete($user, $record->getAttribute('company_id'));
    }

    protected function canManageSales(User $user, ?string $companyId = null): bool
    {
        return $this->hasAnyRole($user, [CompanyRole::Admin, CompanyRole::Gestor], $companyId);
    }
}
