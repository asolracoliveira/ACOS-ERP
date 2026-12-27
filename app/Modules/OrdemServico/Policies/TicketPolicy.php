<?php

namespace App\Modules\OrdemServico\Policies;

use App\Models\User;
use App\Modules\OrdemServico\Models\Ticket;
use App\Modules\OrdemServico\Policies\Concerns\ManagesServiceRecord;

class TicketPolicy
{
    use ManagesServiceRecord;

    public function convert(User $user, Ticket $ticket): bool
    {
        return $this->canManageService($user, $ticket->company_id)
            && $ticket->status->isConvertible();
    }
}
