<?php

namespace App\Modules\Financeiro\Policies;

use App\Modules\Financeiro\Policies\Concerns\ManagesFinanceRecord;

class CardReconciliationPolicy
{
    use ManagesFinanceRecord;
}
