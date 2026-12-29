<?php

namespace App\Modules\Financeiro\Filament\Resources\FinancialAccountResource\Pages;

use App\Filament\Concerns\HasCadastroFormLayout;
use App\Modules\Financeiro\Filament\Resources\FinancialAccountResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Contracts\Support\Htmlable;

class CreateFinancialAccount extends CreateRecord
{
    use HasCadastroFormLayout;

    protected static string $resource = FinancialAccountResource::class;

    public function getTitle(): string|Htmlable
    {
        return 'Nova conta financeira';
    }

    /**
     * @return array<string>
     */
    public function getBreadcrumbs(): array
    {
        return [
            FinancialAccountResource::getUrl('index') => 'Financeiro',
            'Conta financeira nova',
        ];
    }

    protected function getRedirectUrl(): string
    {
        return FinancialAccountResource::getUrl('index');
    }

    protected function getCancelFormAction(): Action
    {
        return Action::make('cancel')
            ->label('Cancelar')
            ->url(FinancialAccountResource::getUrl('index'))
            ->color('gray');
    }
}
