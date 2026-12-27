<?php

namespace App\Modules\Core\Filament\Resources\SupplierResource\Pages;

use App\Modules\Core\Filament\Concerns\HasCadastroListHeader;
use App\Modules\Core\Filament\Resources\SupplierResource;
use App\Modules\Core\Models\Supplier;
use Filament\Resources\Pages\ListRecords;

class ListSuppliers extends ListRecords
{
    use HasCadastroListHeader;

    protected static string $resource = SupplierResource::class;

    /**
     * @return list<string>
     */
    protected function getEnabledFilters(): array
    {
        return ['type', 'status', 'supply', 'city', 'district', 'trashed'];
    }

    /**
     * @return class-string<Supplier>
     */
    protected function getListModelClass(): string
    {
        return Supplier::class;
    }

    protected function getListTitle(): string
    {
        return 'Fornecedores';
    }

    protected function getListSlug(): string
    {
        return 'suppliers';
    }

    protected function getSearchPlaceholder(): string
    {
        return 'Buscar fornecedor por Nome, Razão social, Telefone, CPF ou CNPJ';
    }

    protected function getSearchAria(): string
    {
        return 'Buscar fornecedores';
    }

    protected function getCreateLabel(): string
    {
        return 'Novo fornecedor';
    }
}
