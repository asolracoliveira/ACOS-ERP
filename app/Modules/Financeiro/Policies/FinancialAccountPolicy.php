<?php

namespace App\Modules\Financeiro\Policies;

use App\Models\User;
use App\Modules\Financeiro\Models\FinancialAccount;
use App\Modules\Financeiro\Policies\Concerns\ManagesFinanceRecord;

class FinancialAccountPolicy
{
    use ManagesFinanceRecord;

    public function forceDelete(User $user, FinancialAccount $record): bool
    {
        return $this->canForceDelete($user, $record->company_id)
            && ! $record->settlements()->exists()
            && ! $record->bankConnections()->exists()
            && ! $record->bankTransactions()->exists();
    }
}
