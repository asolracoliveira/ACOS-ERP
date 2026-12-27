<?php

namespace App\Modules\Core\Filament\Resources\EmployeeResource\Pages;

use App\Modules\Core\Filament\Resources\EmployeeResource;
use Filament\Resources\Pages\CreateRecord;

class CreateEmployee extends CreateRecord
{
    protected static string $resource = EmployeeResource::class;
}
