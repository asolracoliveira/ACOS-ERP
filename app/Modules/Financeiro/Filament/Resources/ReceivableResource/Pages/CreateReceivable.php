<?php

namespace App\Modules\Financeiro\Filament\Resources\ReceivableResource\Pages;

use App\Modules\Financeiro\Filament\Resources\Concerns\Pages\CreateFinancialAccountEntry;
use App\Modules\Financeiro\Filament\Resources\ReceivableResource;

class CreateReceivable extends CreateFinancialAccountEntry
{
    protected static string $resource = ReceivableResource::class;
}
