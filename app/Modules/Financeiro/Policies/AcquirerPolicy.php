<?php

namespace App\Modules\Financeiro\Policies;

use App\Models\User;
use App\Modules\Financeiro\Models\Acquirer;
use App\Modules\Financeiro\Policies\Concerns\ManagesFinanceRecord;
use Filament\Facades\Filament;

class AcquirerPolicy
{
    use ManagesFinanceRecord;

    public function forceDelete(User $user, Acquirer $record): bool
    {
        return $this->canForceDelete($user, Filament::getTenant()?->getKey())
            && ! $record->cardReconciliations()->withTrashed()->exists();
    }
}
