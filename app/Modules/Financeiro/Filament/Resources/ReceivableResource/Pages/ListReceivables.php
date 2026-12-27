<?php

namespace App\Modules\Financeiro\Filament\Resources\ReceivableResource\Pages;

use App\Modules\Financeiro\Filament\Resources\Concerns\Pages\ListFinancialAccountEntries;
use App\Modules\Financeiro\Filament\Resources\ReceivableResource;

class ListReceivables extends ListFinancialAccountEntries
{
    protected static string $resource = ReceivableResource::class;
}
