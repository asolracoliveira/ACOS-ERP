<?php

namespace App\Modules\Vendas\Policies;

use App\Models\User;
use App\Modules\Core\Policies\Concerns\AuthorizesCompanyRoles;
use App\Modules\Vendas\Models\Sale;

class SalePolicy
{
    use AuthorizesCompanyRoles;

    public function viewAny(User $user): bool
    {
        return $this->roleOf($user) !== null;
    }

    public function view(User $user, Sale $sale): bool
    {
        return $this->roleOf($user, $sale->company_id) !== null;
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Sale $sale): bool
    {
        return false;
    }

    public function delete(User $user, Sale $sale): bool
    {
        return false;
    }

    public function restore(User $user, Sale $sale): bool
    {
        return false;
    }

    public function forceDelete(User $user, Sale $sale): bool
    {
        return false;
    }
}
