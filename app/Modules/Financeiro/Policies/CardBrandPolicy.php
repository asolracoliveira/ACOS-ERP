<?php

namespace App\Modules\Financeiro\Policies;

use App\Models\User;
use App\Modules\Financeiro\Models\CardBrand;
use App\Modules\Financeiro\Policies\Concerns\ManagesFinanceRecord;
use Filament\Facades\Filament;

class CardBrandPolicy
{
    use ManagesFinanceRecord;

    public function forceDelete(User $user, CardBrand $record): bool
    {
        return $this->canForceDelete($user, Filament::getTenant()?->getKey())
            && ! $record->acquirers()->withTrashed()->exists()
            && ! $record->acquirerFees()->exists();
    }
}
