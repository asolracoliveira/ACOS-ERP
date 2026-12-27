<?php

namespace App\Modules\Vendas\Filament\Resources\SaleResource\Pages;

use App\Modules\Vendas\Filament\Resources\SaleResource;
use Filament\Resources\Pages\ListRecords;

class ListSales extends ListRecords
{
    protected static string $resource = SaleResource::class;
}
