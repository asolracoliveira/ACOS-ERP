<?php

namespace App\Modules\Estoque\Policies;

use App\Models\User;
use App\Modules\Core\Policies\Concerns\AuthorizesCompanyRoles;
use App\Modules\Estoque\Models\ProductBrand;

class ProductBrandPolicy
{
    use AuthorizesCompanyRoles;

    public function viewAny(User $user): bool
    {
        return $this->canViewCompanyData($user);
    }

    public function view(User $user, ProductBrand $productBrand): bool
    {
        return $this->canViewCompanyData($user, $productBrand->company_id);
    }

    public function create(User $user): bool
    {
        return $this->canManageCatalog($user);
    }

    public function update(User $user, ProductBrand $productBrand): bool
    {
        return $this->canManageCatalog($user, $productBrand->company_id);
    }

    public function delete(User $user, ProductBrand $productBrand): bool
    {
        return $this->canManageCatalog($user, $productBrand->company_id);
    }
}
