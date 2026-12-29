<?php

namespace App\Modules\Financeiro\Filament\Resources\ChartOfAccountResource\Pages;

use App\Filament\Concerns\HasCadastroFormLayout;
use App\Modules\Financeiro\Filament\Resources\ChartOfAccountResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Contracts\Support\Htmlable;

class EditChartOfAccount extends EditRecord
{
    use HasCadastroFormLayout;

    protected static string $resource = ChartOfAccountResource::class;

    public function getTitle(): string|Htmlable
    {
        return 'Editar conta contábil';
    }

    public function getSubheading(): string|Htmlable|null
    {
        return 'Atualize os dados da conta contábil e salve as alterações.';
    }

    /**
     * @return array<string>
     */
    public function getBreadcrumbs(): array
    {
        return [
            ChartOfAccountResource::getUrl('index') => 'Financeiro',
            'Conta contábil',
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
        return ChartOfAccountResource::getUrl('index');
    }

    protected function getCancelFormAction(): Action
    {
        return Action::make('cancel')
            ->label('Cancelar')
            ->url(ChartOfAccountResource::getUrl('index'))
            ->color('gray');
    }
}
