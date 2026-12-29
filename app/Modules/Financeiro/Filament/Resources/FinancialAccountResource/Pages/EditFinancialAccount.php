<?php

namespace App\Modules\Financeiro\Filament\Resources\FinancialAccountResource\Pages;

use App\Filament\Concerns\HasCadastroFormLayout;
use App\Modules\Financeiro\Filament\Resources\FinancialAccountResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Contracts\Support\Htmlable;

class EditFinancialAccount extends EditRecord
{
    use HasCadastroFormLayout;

    protected static string $resource = FinancialAccountResource::class;

    public function getTitle(): string|Htmlable
    {
        return 'Editar conta financeira';
    }

    public function getSubheading(): string|Htmlable|null
    {
        return 'Atualize os dados da conta financeira e salve as alterações.';
    }

    /**
     * @return array<string>
     */
    public function getBreadcrumbs(): array
    {
        return [
            FinancialAccountResource::getUrl('index') => 'Financeiro',
            'Conta financeira',
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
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
