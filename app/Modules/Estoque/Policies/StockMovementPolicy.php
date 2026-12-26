<?php

namespace App\Modules\Estoque\Policies;

use App\Models\User;
use App\Modules\Core\Policies\Concerns\AuthorizesCompanyRoles;
use App\Modules\Estoque\Models\StockMovement;

class StockMovementPolicy
{
    use AuthorizesCompanyRoles;

    public function viewAny(User $user): bool
    {
        return $this->canViewCompanyData($user);
    }

    public function view(User $user, StockMovement $stockMovement): bool
    {
        return $this->canViewCompanyData($user, $stockMovement->company_id);
    }

    public function create(User $user): bool
    {
        return $this->canManageStock($user);
    }

    public function update(User $user, StockMovement $stockMovement): bool
    {
        return $this->canManageStock($user, $stockMovement->company_id);
    }

    public function delete(User $user, StockMovement $stockMovement): bool
    {
        return $this->canManageStock($user, $stockMovement->company_id);
    }

    public function restore(User $user, StockMovement $stockMovement): bool
    {
        return $this->canManageStock($user, $stockMovement->company_id);
    }

    public function forceDelete(User $user, StockMovement $stockMovement): bool
    {
        return $this->canForceDelete($user, $stockMovement->company_id);
    }
}
