<?php

namespace App\Modules\Financeiro\Policies;

use App\Modules\Financeiro\Policies\Concerns\ManagesFinanceRecord;

class PaymentMethodPolicy
{
    use ManagesFinanceRecord;
}
