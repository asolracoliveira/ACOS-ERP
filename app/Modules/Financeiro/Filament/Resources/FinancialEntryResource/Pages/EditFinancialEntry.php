<?php

namespace App\Modules\Financeiro\Filament\Resources\FinancialEntryResource\Pages;

use App\Filament\Concerns\HasCadastroFormLayout;
use App\Modules\Financeiro\Enums\FinancialEntryDirection;
use App\Modules\Financeiro\Filament\Resources\FinancialEntryResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Contracts\Support\Htmlable;

class EditFinancialEntry extends EditRecord
{
    use HasCadastroFormLayout;

    protected static string $resource = FinancialEntryResource::class;

    public function getTitle(): string|Htmlable
    {
        return $this->getRecord()->type === FinancialEntryDirection::Receivable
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
            FinancialEntryResource::getUrl('index') => 'Financeiro',
            $this->getRecord()->type === FinancialEntryDirection::Receivable ? 'Conta a receber' : 'Conta a pagar',
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function getCancelFormAction(): Action
    {
        return Action::make('cancel')
            ->label('Cancelar')
            ->url(FinancialEntryResource::getUrl('index'))
            ->color('gray');
    }
}
