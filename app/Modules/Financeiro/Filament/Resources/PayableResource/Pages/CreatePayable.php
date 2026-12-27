<?php

namespace App\Modules\Financeiro\Filament\Resources\PayableResource\Pages;

use App\Modules\Financeiro\Filament\Resources\Concerns\Pages\CreateFinancialAccountEntry;
use App\Modules\Financeiro\Filament\Resources\PayableResource;

class CreatePayable extends CreateFinancialAccountEntry
{
    protected static string $resource = PayableResource::class;
}
