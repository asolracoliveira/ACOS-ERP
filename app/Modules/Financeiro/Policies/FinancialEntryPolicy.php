<?php

namespace App\Modules\Financeiro\Policies;

use App\Models\User;
use App\Modules\Core\Enums\CompanyRole;
use App\Modules\Core\Policies\Concerns\AuthorizesCompanyRoles;
use App\Modules\Financeiro\Enums\FinancialEntryStatus;
use App\Modules\Financeiro\Models\FinancialEntry;

class FinancialEntryPolicy
{
    use AuthorizesCompanyRoles;

    public function viewAny(User $user): bool
    {
        return $this->canViewFinance($user);
    }

    public function view(User $user, FinancialEntry $entry): bool
    {
        return $this->canViewFinance($user, $entry->company_id);
    }

    public function create(User $user): bool
    {
        return $this->canManageFinance($user);
    }

    public function update(User $user, FinancialEntry $entry): bool
    {
        return $this->canManageFinance($user, $entry->company_id)
            && $this->hasNoSettlements($entry)
            && ! in_array($entry->status, [FinancialEntryStatus::Settled, FinancialEntryStatus::Cancelled], true);
    }

    public function delete(User $user, FinancialEntry $entry): bool
    {
        return $this->canManageFinance($user, $entry->company_id)
            && $this->hasNoSettlements($entry);
    }

    public function restore(User $user, FinancialEntry $entry): bool
    {
        return $this->delete($user, $entry);
    }

    public function forceDelete(User $user, FinancialEntry $entry): bool
    {
        return $this->canForceDelete($user, $entry->company_id)
            && $this->hasNoSettlements($entry);
    }

    public function settle(User $user, FinancialEntry $entry): bool
    {
        return $this->canManageFinance($user, $entry->company_id)
            && ! in_array($entry->status, [FinancialEntryStatus::Settled, FinancialEntryStatus::Cancelled], true)
            && $entry->remainingAmountCents() > 0;
    }

    protected function hasNoSettlements(FinancialEntry $entry): bool
    {
        return $entry->settled_amount_cents === 0 && ! $entry->settlements()->exists();
    }

    protected function canViewFinance(User $user, ?string $companyId = null): bool
    {
        return $this->hasAnyRole($user, [
            CompanyRole::Admin,
            CompanyRole::Gestor,
            CompanyRole::Financeiro,
            CompanyRole::Leitura,
        ], $companyId);
    }

    protected function canManageFinance(User $user, ?string $companyId = null): bool
    {
        return $this->hasAnyRole($user, [
            CompanyRole::Admin,
            CompanyRole::Gestor,
            CompanyRole::Financeiro,
        ], $companyId);
    }
}
