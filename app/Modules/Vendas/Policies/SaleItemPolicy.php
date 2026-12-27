<?php

namespace App\Modules\Vendas\Policies;

use App\Models\User;
use App\Modules\Core\Policies\Concerns\AuthorizesCompanyRoles;
use App\Modules\Vendas\Models\SaleItem;

class SaleItemPolicy
{
    use AuthorizesCompanyRoles;

    public function viewAny(User $user): bool
    {
        return $this->roleOf($user) !== null;
    }

    public function view(User $user, SaleItem $item): bool
    {
        return $this->roleOf($user, $item->company_id) !== null;
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, SaleItem $item): bool
    {
        return false;
    }

    public function delete(User $user, SaleItem $item): bool
    {
        return false;
    }
}
