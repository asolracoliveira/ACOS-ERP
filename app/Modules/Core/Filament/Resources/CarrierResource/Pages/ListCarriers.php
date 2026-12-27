<?php

namespace App\Modules\Core\Filament\Resources\CarrierResource\Pages;

use App\Modules\Core\Filament\Resources\CarrierResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCarriers extends ListRecords
{
    protected static string $resource = CarrierResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Nova transportadora'),
        ];
    }
}
