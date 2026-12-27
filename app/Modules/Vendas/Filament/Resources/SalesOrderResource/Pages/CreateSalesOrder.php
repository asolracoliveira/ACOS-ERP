<?php

namespace App\Modules\Vendas\Filament\Resources\SalesOrderResource\Pages;

use App\Modules\Core\Models\Company;
use App\Modules\Vendas\Filament\Resources\SalesOrderResource;
use App\Modules\Vendas\Services\SaleService;
use Filament\Facades\Filament;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateSalesOrder extends CreateRecord
{
    protected static string $resource = SalesOrderResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $company = Filament::getTenant();

        abort_unless($company instanceof Company, 403);

        return app(SaleService::class)->createOrder($company, $data, auth()->user());
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('edit', ['record' => $this->getRecord()]);
    }
}
