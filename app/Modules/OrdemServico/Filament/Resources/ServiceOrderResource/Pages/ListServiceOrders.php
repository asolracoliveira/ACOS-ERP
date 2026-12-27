<?php

namespace App\Modules\OrdemServico\Filament\Resources\ServiceOrderResource\Pages;

use App\Modules\OrdemServico\Filament\Resources\ServiceOrderResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListServiceOrders extends ListRecords
{
    protected static string $resource = ServiceOrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
