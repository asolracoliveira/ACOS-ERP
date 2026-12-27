<?php

namespace App\Modules\Vendas\Filament\Resources\SalesOrderResource\Pages;

use App\Modules\Vendas\Filament\Resources\SalesOrderResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSalesOrders extends ListRecords
{
    protected static string $resource = SalesOrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Novo pedido de venda'),
        ];
    }
}
