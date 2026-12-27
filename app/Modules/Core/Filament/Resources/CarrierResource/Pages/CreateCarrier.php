<?php

namespace App\Modules\Core\Filament\Resources\CarrierResource\Pages;

use App\Filament\Concerns\HasCadastroFormLayout;
use App\Modules\Core\Filament\Resources\CarrierResource;
use Filament\Resources\Pages\CreateRecord;

class CreateCarrier extends CreateRecord
{
    use HasCadastroFormLayout;

    protected static string $resource = CarrierResource::class;
}
