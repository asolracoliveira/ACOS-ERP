<?php

namespace App\Modules\Estoque\Filament\Resources\ProductResource\Pages;

use App\Modules\Estoque\Filament\Resources\ProductResource;
use Filament\Resources\Pages\CreateRecord;

class CreateProduct extends CreateRecord
{
    protected static string $resource = ProductResource::class;
}
