<?php

namespace App\Modules\Financeiro\Policies;

use App\Models\User;
use App\Modules\Financeiro\Models\AcquirerBrand;
use App\Modules\Financeiro\Policies\Concerns\ManagesFinanceRecord;
use Filament\Facades\Filament;

class AcquirerBrandPolicy
{
    use ManagesFinanceRecord;

    public function forceDelete(User $user, AcquirerBrand $record): bool
    {
        return $this->canForceDelete($user, Filament::getTenant()?->getKey())
            && ! $record->acquirers()->withTrashed()->exists();
    }
}
