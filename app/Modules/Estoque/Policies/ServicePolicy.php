<?php

namespace App\Modules\Estoque\Policies;

use App\Models\User;
use App\Modules\Core\Policies\Concerns\AuthorizesCompanyRoles;
use App\Modules\Estoque\Models\Service;

class ServicePolicy
{
    use AuthorizesCompanyRoles;

    public function viewAny(User $user): bool
    {
        return $this->canViewCompanyData($user);
    }

    public function view(User $user, Service $service): bool
    {
        return $this->canViewCompanyData($user, $service->company_id);
    }

    public function create(User $user): bool
    {
        return $this->canManageCatalog($user);
    }

    public function update(User $user, Service $service): bool
    {
        return $this->canManageCatalog($user, $service->company_id);
    }

    public function delete(User $user, Service $service): bool
    {
        return $this->canManageCatalog($user, $service->company_id);
    }

    public function restore(User $user, Service $service): bool
    {
        return $this->canManageCatalog($user, $service->company_id);
    }

    public function forceDelete(User $user, Service $service): bool
    {
        return $this->canForceDelete($user, $service->company_id);
    }
}
