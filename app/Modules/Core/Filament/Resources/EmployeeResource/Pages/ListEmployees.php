<?php

namespace App\Modules\Core\Filament\Resources\EmployeeResource\Pages;

use App\Modules\Core\Filament\Concerns\HasCadastroListHeader;
use App\Modules\Core\Filament\Resources\EmployeeResource;
use App\Modules\Core\Models\Employee;
use Filament\Resources\Pages\ListRecords;

class ListEmployees extends ListRecords
{
    use HasCadastroListHeader;

    protected static string $resource = EmployeeResource::class;

    /**
     * @return list<string>
     */
    protected function getEnabledFilters(): array
    {
        return ['status', 'position', 'department', 'city', 'district', 'trashed'];
    }

    /**
     * @return class-string<Employee>
     */
    protected function getListModelClass(): string
    {
        return Employee::class;
    }

    protected function getListTitle(): string
    {
        return 'Funcionários';
    }

    protected function getListSlug(): string
    {
        return 'employees';
    }

    protected function getSearchPlaceholder(): string
    {
        return 'Buscar funcionário por Nome, CPF, Cargo, E-mail ou Telefone';
    }

    protected function getSearchAria(): string
    {
        return 'Buscar funcionários';
    }

    protected function getCreateLabel(): string
    {
        return 'Novo funcionário';
    }
}
