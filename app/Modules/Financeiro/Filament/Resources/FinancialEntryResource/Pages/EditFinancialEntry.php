<?php

namespace App\Modules\Financeiro\Filament\Resources\FinancialEntryResource\Pages;

use App\Modules\Financeiro\Filament\Resources\FinancialEntryResource;
use Filament\Resources\Pages\EditRecord;

class EditFinancialEntry extends EditRecord
{
    protected static string $resource = FinancialEntryResource::class;
}
