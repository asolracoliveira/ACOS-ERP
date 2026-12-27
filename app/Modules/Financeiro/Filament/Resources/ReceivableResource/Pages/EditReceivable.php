<?php

namespace App\Modules\Financeiro\Filament\Resources\ReceivableResource\Pages;

use App\Modules\Financeiro\Filament\Resources\Concerns\Pages\EditFinancialAccountEntry;
use App\Modules\Financeiro\Filament\Resources\ReceivableResource;

class EditReceivable extends EditFinancialAccountEntry
{
    protected static string $resource = ReceivableResource::class;
}
