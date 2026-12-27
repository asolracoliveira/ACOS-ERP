<?php

namespace App\Modules\Financeiro\Filament\Resources\PaymentMethodResource\Pages;

use App\Modules\Financeiro\Filament\Resources\PaymentMethodResource;
use Filament\Resources\Pages\CreateRecord;

class CreatePaymentMethod extends CreateRecord
{
    protected static string $resource = PaymentMethodResource::class;
}
