<?php

namespace App\Modules\Core\Filament\Resources\CarrierResource\Pages;

use App\Filament\Concerns\HasCadastroFormLayout;
use App\Modules\Core\Filament\Resources\CarrierResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditCarrier extends EditRecord
{
    use HasCadastroFormLayout;

    protected static string $resource = CarrierResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
