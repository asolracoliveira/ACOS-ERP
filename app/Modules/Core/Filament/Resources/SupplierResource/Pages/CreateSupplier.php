<?php

namespace App\Modules\Core\Filament\Resources\SupplierResource\Pages;

use App\Filament\Concerns\HasCadastroFormLayout;
use App\Modules\Core\Filament\Resources\SupplierResource;
use Filament\Resources\Pages\CreateRecord;

class CreateSupplier extends CreateRecord
{
    use HasCadastroFormLayout;

    protected static string $resource = SupplierResource::class;
}
