<?php

namespace App\Modules\Financeiro\Filament\Resources\ChartOfAccountResource\Pages;

use App\Filament\Concerns\HasCadastroFormLayout;
use App\Modules\Financeiro\Filament\Resources\ChartOfAccountResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Contracts\Support\Htmlable;

class CreateChartOfAccount extends CreateRecord
{
    use HasCadastroFormLayout;

    protected static string $resource = ChartOfAccountResource::class;

    public function getTitle(): string|Htmlable
    {
        return 'Nova conta contábil';
    }

    /**
     * @return array<string>
     */
    public function getBreadcrumbs(): array
    {
        return [
            ChartOfAccountResource::getUrl('index') => 'Financeiro',
            'Conta contábil nova',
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
