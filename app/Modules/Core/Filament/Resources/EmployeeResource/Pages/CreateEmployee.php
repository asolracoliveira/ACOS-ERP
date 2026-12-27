<?php

namespace App\Modules\Core\Filament\Resources\EmployeeResource\Pages;

use App\Filament\Concerns\HasCadastroFormLayout;
use App\Modules\Core\Filament\Resources\EmployeeResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Contracts\Support\Htmlable;

class CreateEmployee extends CreateRecord
{
    use HasCadastroFormLayout;

    protected static string $resource = EmployeeResource::class;

    public function getTitle(): string|Htmlable
    {
        return 'Novo Funcionário';
    }

    /**
     * @return array<string>
     */
    public function getBreadcrumbs(): array
    {
        return [
            EmployeeResource::getUrl('index') => 'Cadastro',
            'Funcionário novo',
        ];
    }
}
