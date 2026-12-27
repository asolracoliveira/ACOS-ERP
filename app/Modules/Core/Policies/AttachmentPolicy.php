<?php

namespace App\Modules\Core\Policies;

use App\Models\User;
use App\Modules\Core\Enums\CompanyRole;
use App\Modules\Core\Models\Attachment;
use App\Modules\Core\Policies\Concerns\AuthorizesCompanyRoles;

class AttachmentPolicy
{
    use AuthorizesCompanyRoles;

    public function viewAny(User $user): bool
    {
        return $this->roleOf($user) !== null;
    }

    public function view(User $user, Attachment $attachment): bool
    {
        return $this->roleOf($user, $attachment->company_id) !== null;
    }

    public function create(User $user): bool
    {
        return $this->hasAnyRole($user, [
            CompanyRole::Admin,
            CompanyRole::Gestor,
            CompanyRole::Tecnico,
        ]);
    }

    public function delete(User $user, Attachment $attachment): bool
    {
        return $this->hasAnyRole($user, [
            CompanyRole::Admin,
            CompanyRole::Gestor,
            CompanyRole::Tecnico,
        ], $attachment->company_id);
    }

    public function forceDelete(User $user, Attachment $attachment): bool
    {
        return $this->canForceDelete($user, $attachment->company_id);
    }
}
