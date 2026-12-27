<?php

namespace App\Modules\Core\Filament\Resources\EmployeeResource\Pages;

use App\Modules\Core\Filament\Resources\EmployeeResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListEmployees extends ListRecords
{
    protected static string $resource = EmployeeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Novo funcionário'),
        ];
    }
}
