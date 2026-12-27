<?php

namespace App\Modules\OrdemServico\Filament\Resources\TicketResource\Pages;

use App\Modules\Core\Models\Company;
use App\Modules\OrdemServico\Filament\Resources\TicketResource;
use App\Modules\OrdemServico\Services\ServiceOrderService;
use Filament\Facades\Filament;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateTicket extends CreateRecord
{
    protected static string $resource = TicketResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $company = Filament::getTenant();

        abort_unless($company instanceof Company, 403);

        return app(ServiceOrderService::class)->createTicket($company, $data, auth()->user());
    }
}
