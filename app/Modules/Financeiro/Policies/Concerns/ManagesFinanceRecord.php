<?php

namespace App\Modules\Financeiro\Policies\Concerns;

use App\Models\User;
use App\Modules\Core\Enums\CompanyRole;
use App\Modules\Core\Policies\Concerns\AuthorizesCompanyRoles;
use Illuminate\Database\Eloquent\Model;

trait ManagesFinanceRecord
{
    use AuthorizesCompanyRoles;

    public function viewAny(User $user): bool
    {
        return $this->canViewFinance($user);
    }

    public function view(User $user, Model $record): bool
    {
        return $this->canViewFinance($user, $record->getAttribute('company_id'));
    }

    public function create(User $user): bool
    {
        return $this->canManageFinance($user);
    }

    public function update(User $user, Model $record): bool
    {
        return $this->canManageFinance($user, $record->getAttribute('company_id'));
    }

    public function delete(User $user, Model $record): bool
    {
        return $this->canManageFinance($user, $record->getAttribute('company_id'));
    }

    public function restore(User $user, Model $record): bool
    {
        return $this->canManageFinance($user, $record->getAttribute('company_id'));
    }

    public function forceDelete(User $user, Model $record): bool
    {
        return $this->canForceDelete($user, $record->getAttribute('company_id'));
    }

    protected function canViewFinance(User $user, ?string $companyId = null): bool
    {
        return $this->hasAnyRole($user, [
            CompanyRole::Admin,
            CompanyRole::Gestor,
            CompanyRole::Financeiro,
            CompanyRole::Leitura,
        ], $companyId);
    }

    protected function canManageFinance(User $user, ?string $companyId = null): bool
    {
        return $this->hasAnyRole($user, [
            CompanyRole::Admin,
            CompanyRole::Gestor,
            CompanyRole::Financeiro,
        ], $companyId);
    }
}
