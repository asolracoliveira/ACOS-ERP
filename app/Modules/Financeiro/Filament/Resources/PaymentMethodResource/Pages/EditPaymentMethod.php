<?php

namespace App\Modules\Financeiro\Filament\Resources\PaymentMethodResource\Pages;

use App\Modules\Financeiro\Filament\Resources\PaymentMethodResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPaymentMethod extends EditRecord
{
    protected static string $resource = PaymentMethodResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
