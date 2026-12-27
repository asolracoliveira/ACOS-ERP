<?php

namespace App\Modules\Core\Http\Controllers;

use App\Modules\Core\Models\Customer;
use Illuminate\Contracts\View\View;

class CustomerPrintController
{
    public function show(Customer $customer): View
    {
        abort_unless(auth()->user()?->can('view', $customer), 403);

        $customer->loadMissing('company');

        $numericCode = preg_replace('/\D+/', '', (string) $customer->code) ?? '';

        return view('clientes.print', [
            'customer' => $customer,
            'numericCode' => $numericCode !== '' ? $numericCode : '—',
        ]);
    }
}
