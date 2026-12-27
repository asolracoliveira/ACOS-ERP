<?php

namespace App\Modules\Core\Policies\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

trait ManagesCompanyRecord
{
    use AuthorizesCompanyRoles;

    public function viewAny(User $user): bool
    {
        return $this->canViewCompanyData($user);
    }

    public function view(User $user, Model $record): bool
    {
        return $this->canViewCompanyData($user, $record->getAttribute('company_id'));
    }

    public function create(User $user): bool
    {
        return $this->canManageCatalog($user);
    }

    public function update(User $user, Model $record): bool
    {
        return $this->canManageCatalog($user, $record->getAttribute('company_id'));
    }

    public function delete(User $user, Model $record): bool
    {
        return $this->canManageCatalog($user, $record->getAttribute('company_id'));
    }

    public function restore(User $user, Model $record): bool
    {
        return $this->canManageCatalog($user, $record->getAttribute('company_id'));
    }

    public function forceDelete(User $user, Model $record): bool
    {
        return $this->canForceDelete($user, $record->getAttribute('company_id'));
    }
}
