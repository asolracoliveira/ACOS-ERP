<?php

namespace App\Modules\Core\Filament\Resources\CustomerResource\Pages;

use App\Filament\Concerns\HasCadastroFormLayout;
use App\Modules\Core\Filament\Resources\CustomerResource;
use Filament\Resources\Pages\CreateRecord;

class CreateCustomer extends CreateRecord
{
    use HasCadastroFormLayout;

    protected static string $resource = CustomerResource::class;
}
