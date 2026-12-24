<?php

namespace App\Modules\Estoque\Filament\Resources\ProductSerialResource\Pages;

use App\Modules\Estoque\Filament\Resources\ProductSerialResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditProductSerial extends EditRecord
{
    protected static string $resource = ProductSerialResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
