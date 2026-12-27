<?php

namespace App\Modules\Financeiro\Filament\Resources\PaymentMethodResource\Pages;

use App\Modules\Financeiro\Filament\Resources\PaymentMethodResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPaymentMethods extends ListRecords
{
    protected static string $resource = PaymentMethodResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
