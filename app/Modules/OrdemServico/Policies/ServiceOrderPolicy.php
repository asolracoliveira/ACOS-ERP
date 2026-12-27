<?php

namespace App\Modules\OrdemServico\Policies;

use App\Models\User;
use App\Modules\Core\Enums\CompanyRole;
use App\Modules\OrdemServico\Enums\ServiceOrderStatus;
use App\Modules\OrdemServico\Models\ServiceOrder;
use App\Modules\OrdemServico\Policies\Concerns\ManagesServiceRecord;

class ServiceOrderPolicy
{
    use ManagesServiceRecord;

    public function update(User $user, ServiceOrder $order): bool
    {
        return $this->canManageService($user, $order->company_id)
            && ! in_array($order->status, [ServiceOrderStatus::Cancelled, ServiceOrderStatus::Delivered], true);
    }

    public function bill(User $user, ServiceOrder $order): bool
    {
        return $this->hasAnyRole($user, [
            CompanyRole::Admin,
            CompanyRole::Gestor,
            CompanyRole::Financeiro,
        ], $order->company_id) && $order->canBeBilled();
    }
}
