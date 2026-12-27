<?php

namespace App\Modules\Financeiro\Filament\Resources\PayableResource\Pages;

use App\Modules\Financeiro\Filament\Resources\Concerns\Pages\EditFinancialAccountEntry;
use App\Modules\Financeiro\Filament\Resources\PayableResource;

class EditPayable extends EditFinancialAccountEntry
{
    protected static string $resource = PayableResource::class;
}
