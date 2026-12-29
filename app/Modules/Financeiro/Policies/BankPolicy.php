<?php

namespace App\Modules\Financeiro\Policies;

use App\Models\User;
use App\Modules\Financeiro\Models\Bank;
use App\Modules\Financeiro\Policies\Concerns\ManagesFinanceRecord;
use Filament\Facades\Filament;

class BankPolicy
{
    use ManagesFinanceRecord;

    public function forceDelete(User $user, Bank $record): bool
    {
        return $this->canForceDelete($user, Filament::getTenant()?->getKey())
            && ! $record->financialAccounts()->withTrashed()->exists()
            && ! $record->bankConnections()->withTrashed()->exists();
    }
}
