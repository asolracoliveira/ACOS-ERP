<?php

namespace App\Modules\Estoque\Filament\Resources\StockMovementResource\Pages;

use App\Modules\Core\Models\Company;
use App\Modules\Estoque\Filament\Resources\StockMovementResource;
use App\Modules\Estoque\Models\StockMovement;
use App\Modules\Estoque\Services\Stock\StockMovementService;
use Filament\Facades\Filament;
use Filament\Resources\Pages\CreateRecord;

class CreateStockMovement extends CreateRecord
{
    protected static string $resource = StockMovementResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): StockMovement
    {
        /** @var Company $company */
        $company = Filament::getTenant();

        return app(StockMovementService::class)->register($company, $data);
    }
}
