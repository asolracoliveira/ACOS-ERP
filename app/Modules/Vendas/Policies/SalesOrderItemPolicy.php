<?php

namespace App\Modules\Vendas\Policies;

use App\Modules\Vendas\Policies\Concerns\ManagesSalesRecord;

class SalesOrderItemPolicy
{
    use ManagesSalesRecord;
}
