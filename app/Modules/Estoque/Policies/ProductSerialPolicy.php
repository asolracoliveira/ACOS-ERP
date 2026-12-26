<?php

namespace App\Modules\Estoque\Policies;

use App\Models\User;
use App\Modules\Core\Policies\Concerns\AuthorizesCompanyRoles;
use App\Modules\Estoque\Models\ProductSerial;

class ProductSerialPolicy
{
    use AuthorizesCompanyRoles;

    public function viewAny(User $user): bool
    {
        return $this->canViewCompanyData($user);
    }

    public function view(User $user, ProductSerial $productSerial): bool
    {
        return $this->canViewCompanyData($user, $productSerial->company_id);
    }

    public function create(User $user): bool
    {
        return $this->canManageCatalog($user);
    }

    public function update(User $user, ProductSerial $productSerial): bool
    {
        return $this->canManageCatalog($user, $productSerial->company_id);
    }

    public function delete(User $user, ProductSerial $productSerial): bool
    {
        return $this->canManageCatalog($user, $productSerial->company_id);
    }

    public function restore(User $user, ProductSerial $productSerial): bool
    {
        return $this->canManageCatalog($user, $productSerial->company_id);
    }

    public function forceDelete(User $user, ProductSerial $productSerial): bool
    {
        return $this->canForceDelete($user, $productSerial->company_id);
    }
}
