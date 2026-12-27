<?php

namespace App\Modules\Core\Filament\Resources\CarrierResource\Pages;

use App\Modules\Core\Filament\Concerns\HasCadastroListHeader;
use App\Modules\Core\Filament\Resources\CarrierResource;
use App\Modules\Core\Models\Carrier;
use Filament\Resources\Pages\ListRecords;

class ListCarriers extends ListRecords
{
    use HasCadastroListHeader;

    protected static string $resource = CarrierResource::class;

    /**
     * @return list<string>
     */
    protected function getEnabledFilters(): array
    {
        return ['type', 'status', 'city', 'district', 'trashed'];
    }

    /**
     * @return class-string<Carrier>
     */
    protected function getListModelClass(): string
    {
        return Carrier::class;
    }

    protected function getListTitle(): string
    {
        return 'Transportadoras';
    }

    protected function getListSlug(): string
    {
        return 'carriers';
    }

    protected function getSearchPlaceholder(): string
    {
        return 'Buscar transportadora por Nome, Telefone, CPF ou CNPJ';
    }

    protected function getSearchAria(): string
    {
        return 'Buscar transportadoras';
    }

    protected function getCreateLabel(): string
    {
        return 'Nova transportadora';
    }
}
