<?php

namespace App\Modules\Financeiro\Policies;

use App\Models\User;
use App\Modules\Financeiro\Models\Acquirer;
use App\Modules\Financeiro\Policies\Concerns\ManagesFinanceRecord;

class AcquirerPolicy
{
    use ManagesFinanceRecord;

    public function forceDelete(User $user, Acquirer $record): bool
    {
        return $this->canForceDelete($user, $record->company_id)
            && ! $record->cardReconciliations()->withTrashed()->exists()
            && ! $record->salesOrders()->withTrashed()->exists()
            && ! $record->sales()->withTrashed()->exists();
    }
}
