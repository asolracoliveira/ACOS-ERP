<?php

namespace App\Modules\Core\Filament\Resources\SellerResource\Pages;

use App\Modules\Core\Filament\Concerns\HasCadastroListHeader;
use App\Modules\Core\Filament\Resources\SellerResource;
use App\Modules\Core\Models\Seller;
use Filament\Resources\Pages\ListRecords;

class ListSellers extends ListRecords
{
    use HasCadastroListHeader;

    protected static string $resource = SellerResource::class;

    /**
     * @return list<string>
     */
    protected function getEnabledFilters(): array
    {
        return ['type', 'status', 'city', 'district', 'trashed'];
    }

    /**
     * @return class-string<Seller>
     */
    protected function getListModelClass(): string
    {
        return Seller::class;
    }

    protected function getListTitle(): string
    {
        return 'Vendedores';
    }

    protected function getListSlug(): string
    {
        return 'sellers';
    }

    protected function getSearchPlaceholder(): string
    {
        return 'Buscar vendedor por Nome, Razão social, Telefone, CPF ou CNPJ';
    }

    protected function getSearchAria(): string
    {
        return 'Buscar vendedores';
    }

    protected function getCreateLabel(): string
    {
        return 'Novo vendedor';
    }
}
