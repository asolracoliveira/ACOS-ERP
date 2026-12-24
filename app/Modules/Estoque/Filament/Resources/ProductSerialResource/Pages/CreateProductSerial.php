<?php

namespace App\Modules\Estoque\Filament\Resources\ProductSerialResource\Pages;

use App\Modules\Estoque\Filament\Resources\ProductSerialResource;
use Filament\Resources\Pages\CreateRecord;

class CreateProductSerial extends CreateRecord
{
    protected static string $resource = ProductSerialResource::class;
}
