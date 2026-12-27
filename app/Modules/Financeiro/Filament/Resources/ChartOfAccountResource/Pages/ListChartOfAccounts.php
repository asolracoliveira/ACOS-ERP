<?php

namespace App\Modules\Financeiro\Filament\Resources\ChartOfAccountResource\Pages;

use App\Modules\Financeiro\Filament\Resources\ChartOfAccountResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListChartOfAccounts extends ListRecords
{
    protected static string $resource = ChartOfAccountResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
