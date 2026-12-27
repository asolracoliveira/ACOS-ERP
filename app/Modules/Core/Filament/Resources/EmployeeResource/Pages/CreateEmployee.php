<?php

namespace App\Modules\Core\Filament\Resources\EmployeeResource\Pages;

use App\Filament\Concerns\HasCadastroFormLayout;
use App\Modules\Core\Filament\Resources\EmployeeResource;
use Filament\Resources\Pages\CreateRecord;

class CreateEmployee extends CreateRecord
{
    use HasCadastroFormLayout;

    protected static string $resource = EmployeeResource::class;
}
