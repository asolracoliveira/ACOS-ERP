<?php

namespace App\Modules\Estoque\Policies;

use App\Models\User;
use App\Modules\Core\Policies\Concerns\AuthorizesCompanyRoles;
use App\Modules\Estoque\Models\Warehouse;

class WarehousePolicy
{
    use AuthorizesCompanyRoles;

    public function viewAny(User $user): bool
    {
        return $this->canViewCompanyData($user);
    }

    public function view(User $user, Warehouse $warehouse): bool
    {
        return $this->canViewCompanyData($user, $warehouse->company_id);
    }

    public function create(User $user): bool
    {
        return $this->canManageCatalog($user);
    }

    public function update(User $user, Warehouse $warehouse): bool
    {
        return $this->canManageCatalog($user, $warehouse->company_id);
    }

    public function delete(User $user, Warehouse $warehouse): bool
    {
        return $this->canManageCatalog($user, $warehouse->company_id);
    }

    public function restore(User $user, Warehouse $warehouse): bool
    {
        return $this->canManageCatalog($user, $warehouse->company_id);
    }

    public function forceDelete(User $user, Warehouse $warehouse): bool
    {
        return $this->canForceDelete($user, $warehouse->company_id);
    }
}
