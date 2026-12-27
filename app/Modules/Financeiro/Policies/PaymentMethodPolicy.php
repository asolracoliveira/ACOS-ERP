<?php

namespace App\Modules\Financeiro\Policies;

use App\Models\User;
use App\Modules\Financeiro\Models\PaymentMethod;
use App\Modules\Financeiro\Policies\Concerns\ManagesFinanceRecord;

class PaymentMethodPolicy
{
    use ManagesFinanceRecord;

    public function delete(User $user, PaymentMethod $method): bool
    {
        return ! $method->is_system && $this->canManageFinance($user, $method->company_id);
    }

    public function forceDelete(User $user, PaymentMethod $method): bool
    {
        return ! $method->is_system && $this->canForceDelete($user, $method->company_id);
    }
}
