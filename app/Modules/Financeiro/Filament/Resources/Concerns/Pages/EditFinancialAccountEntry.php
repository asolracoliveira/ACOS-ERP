<?php

namespace App\Modules\Financeiro\Filament\Resources\Concerns\Pages;

use App\Filament\Concerns\HasCadastroFormLayout;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Contracts\Support\Htmlable;

abstract class EditFinancialAccountEntry extends EditRecord
{
    use HasCadastroFormLayout;

    public function getTitle(): string|Htmlable
    {
        return static::getResource()::isReceivable()
            ? 'Editar conta a receber'
            : 'Editar conta a pagar';
    }

    public function getSubheading(): string|Htmlable|null
    {
        return 'Atualize os dados da conta e salve as alterações.';
    }

    /**
     * @return array<string>
     */
    public function getBreadcrumbs(): array
    {
        return [
            static::getResource()::getUrl('index') => 'Financeiro',
            static::getResource()::isReceivable() ? 'Conta a receber' : 'Conta a pagar',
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
        return static::getResource()::getUrl('index');
    }

    protected function getCancelFormAction(): Action
    {
        return Action::make('cancel')
            ->label('Cancelar')
            ->url(static::getResource()::getUrl('index'))
            ->color('gray');
    }
}
