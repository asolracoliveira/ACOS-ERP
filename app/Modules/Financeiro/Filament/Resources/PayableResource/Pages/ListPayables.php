<?php

namespace App\Modules\Financeiro\Filament\Resources\PayableResource\Pages;

use App\Modules\Financeiro\Filament\Resources\Concerns\Pages\ListFinancialAccountEntries;
use App\Modules\Financeiro\Filament\Resources\PayableResource;

class ListPayables extends ListFinancialAccountEntries
{
    protected static string $resource = PayableResource::class;
}
