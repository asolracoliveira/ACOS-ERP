<?php

namespace App\Modules\Financeiro\Filament\Resources\ChartOfAccountResource\Pages;

use App\Modules\Financeiro\Filament\Resources\ChartOfAccountResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditChartOfAccount extends EditRecord
{
    protected static string $resource = ChartOfAccountResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
