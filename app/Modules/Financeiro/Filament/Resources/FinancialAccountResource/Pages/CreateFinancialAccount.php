<?php

namespace App\Modules\Financeiro\Filament\Resources\FinancialAccountResource\Pages;

use App\Filament\Concerns\HasCadastroFormLayout;
use App\Modules\Financeiro\Filament\Resources\FinancialAccountResource;
use App\Modules\Financeiro\Models\Bank;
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

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['bank_name'] = filled($data['bank_id'] ?? null)
            ? Bank::query()->find($data['bank_id'])?->name
            : null;

        return $data;
    }
}
