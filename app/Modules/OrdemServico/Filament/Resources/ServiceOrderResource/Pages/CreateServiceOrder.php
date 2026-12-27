<?php

namespace App\Modules\OrdemServico\Filament\Resources\ServiceOrderResource\Pages;

use App\Modules\Core\Models\Company;
use App\Modules\OrdemServico\Filament\Resources\ServiceOrderResource;
use App\Modules\OrdemServico\Services\ServiceOrderService;
use Filament\Facades\Filament;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateServiceOrder extends CreateRecord
{
    protected static string $resource = ServiceOrderResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $company = Filament::getTenant();

        abort_unless($company instanceof Company, 403);

        return app(ServiceOrderService::class)->createServiceOrder($company, $data, auth()->user());
    }
}
