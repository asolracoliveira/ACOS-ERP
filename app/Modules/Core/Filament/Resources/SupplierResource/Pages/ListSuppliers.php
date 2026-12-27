<?php

namespace App\Modules\Core\Filament\Resources\SupplierResource\Pages;

use App\Modules\Core\Filament\Resources\SupplierResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSuppliers extends ListRecords
{
    protected static string $resource = SupplierResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Novo fornecedor'),
        ];
    }
}
