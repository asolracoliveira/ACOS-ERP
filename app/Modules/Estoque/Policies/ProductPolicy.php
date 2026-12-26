<?php

namespace App\Modules\Estoque\Policies;

use App\Models\User;
use App\Modules\Core\Policies\Concerns\AuthorizesCompanyRoles;
use App\Modules\Estoque\Models\Product;

class ProductPolicy
{
    use AuthorizesCompanyRoles;

    public function viewAny(User $user): bool
    {
        return $this->canViewCompanyData($user);
    }

    public function view(User $user, Product $product): bool
    {
        return $this->canViewCompanyData($user, $product->company_id);
    }

    public function create(User $user): bool
    {
        return $this->canManageCatalog($user);
    }

    public function update(User $user, Product $product): bool
    {
        return $this->canManageCatalog($user, $product->company_id);
    }

    public function delete(User $user, Product $product): bool
    {
        return $this->canManageCatalog($user, $product->company_id);
    }

    public function restore(User $user, Product $product): bool
    {
        return $this->canManageCatalog($user, $product->company_id);
    }

    public function forceDelete(User $user, Product $product): bool
    {
        return $this->canForceDelete($user, $product->company_id);
    }
}
