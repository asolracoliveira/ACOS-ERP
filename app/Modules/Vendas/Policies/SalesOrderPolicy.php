<?php

namespace App\Modules\Vendas\Policies;

use App\Models\User;
use App\Modules\Vendas\Models\SalesOrder;
use App\Modules\Vendas\Policies\Concerns\ManagesSalesRecord;

class SalesOrderPolicy
{
    use ManagesSalesRecord;

    public function update(User $user, SalesOrder $order): bool
    {
        return $this->canManageSales($user, $order->company_id)
            && $order->status->isEditable();
    }

    public function delete(User $user, SalesOrder $order): bool
    {
        return $this->canManageSales($user, $order->company_id)
            && $order->canEditItems();
    }

    public function confirm(User $user, SalesOrder $order): bool
    {
        return $this->canManageSales($user, $order->company_id)
            && $order->status->isConfirmable()
            && ! $order->sale()->exists();
    }

    public function reopen(User $user, SalesOrder $order): bool
    {
        return $this->canManageSales($user, $order->company_id)
            && $order->sale()->exists();
    }
}
