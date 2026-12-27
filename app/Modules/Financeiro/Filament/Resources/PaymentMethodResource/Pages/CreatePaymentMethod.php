<?php

namespace App\Modules\Financeiro\Filament\Resources\PaymentMethodResource\Pages;

use App\Filament\Concerns\HasCadastroFormLayout;
use App\Modules\Financeiro\Filament\Resources\PaymentMethodResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Contracts\Support\Htmlable;

class CreatePaymentMethod extends CreateRecord
{
    use HasCadastroFormLayout;

    protected static string $resource = PaymentMethodResource::class;

    public function getTitle(): string|Htmlable
    {
        return 'Novo Meio de Pagamento';
    }

    /**
     * @return array<string>
     */
    public function getBreadcrumbs(): array
    {
        return [
            PaymentMethodResource::getUrl('index') => 'Financeiro',
            'Meio de pagamento novo',
        ];
    }

    protected function getRedirectUrl(): string
    {
        return PaymentMethodResource::getUrl('index');
    }

    protected function getCancelFormAction(): Action
    {
        return Action::make('cancel')
            ->label('Cancelar')
            ->url(PaymentMethodResource::getUrl('index'))
            ->color('gray');
    }
}
