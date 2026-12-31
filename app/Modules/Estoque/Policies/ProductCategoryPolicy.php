<?php

namespace App\Modules\Estoque\Policies;

use App\Models\User;
use App\Modules\Core\Policies\Concerns\AuthorizesCompanyRoles;
use App\Modules\Estoque\Models\ProductCategory;

class ProductCategoryPolicy
{
    use AuthorizesCompanyRoles;

    public function viewAny(User $user): bool
    {
        return $this->canViewCompanyData($user);
    }

    public function view(User $user, ProductCategory $productCategory): bool
    {
        return $this->canViewCompanyData($user, $productCategory->company_id);
    }

    public function create(User $user): bool
    {
        return $this->canManageCatalog($user);
    }

    public function update(User $user, ProductCategory $productCategory): bool
    {
        return $this->canManageCatalog($user, $productCategory->company_id);
    }

    public function delete(User $user, ProductCategory $productCategory): bool
    {
        return $this->canManageCatalog($user, $productCategory->company_id);
    }
}
