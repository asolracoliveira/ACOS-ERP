<?php

namespace App\Modules\Financeiro\Filament\Resources\FinancialEntryResource\Pages;

use App\Modules\Core\Models\Company;
use App\Modules\Financeiro\Filament\Resources\FinancialEntryResource;
use App\Modules\Financeiro\Services\FinancialEntryService;
use Filament\Facades\Filament;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateFinancialEntry extends CreateRecord
{
    protected static string $resource = FinancialEntryResource::class;

    /**
     * Create one or several entries using the domain service.
     *
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $company = Filament::getTenant();

        abort_unless($company instanceof Company, 403);

        $entries = app(FinancialEntryService::class)->create($company, $data, auth()->user());

        return $entries->firstOrFail();
    }
}
