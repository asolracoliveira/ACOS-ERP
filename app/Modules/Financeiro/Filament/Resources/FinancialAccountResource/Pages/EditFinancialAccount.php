<?php

namespace App\Modules\Financeiro\Filament\Resources\FinancialAccountResource\Pages;

use App\Modules\Financeiro\Filament\Resources\FinancialAccountResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditFinancialAccount extends EditRecord
{
    protected static string $resource = FinancialAccountResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
