<?php

namespace App\Modules\OrdemServico\Http\Controllers;

use App\Modules\OrdemServico\Models\ServiceOrder;
use Illuminate\Contracts\View\View;

class ServiceOrderPrintController
{
    public function show(ServiceOrder $serviceOrder): View
    {
        abort_unless(auth()->user()?->can('view', $serviceOrder), 403);

        $serviceOrder->load(['company', 'customer', 'technician', 'ticket', 'items']);

        return view('ordem-servico.print', [
            'order' => $serviceOrder,
        ]);
    }
}
