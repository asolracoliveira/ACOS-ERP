<?php

namespace App\Modules\Financeiro\Filament\Resources\CardReconciliationResource\Pages;

use App\Filament\Concerns\HasCadastroFormLayout;
use App\Modules\Financeiro\Enums\CardReconciliationStatus;
use App\Modules\Financeiro\Filament\Resources\CardReconciliationResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Contracts\Support\Htmlable;

class CreateCardReconciliation extends CreateRecord
{
    use HasCadastroFormLayout;

    protected static string $resource = CardReconciliationResource::class;

    public function getTitle(): string|Htmlable
    {
        return 'Novo lançamento';
    }

    /**
     * @return array<string>
     */
    public function getBreadcrumbs(): array
    {
        return [
            CardReconciliationResource::getUrl('index') => 'Financeiro',
            'Lançamento novo',
        ];
    }

    protected function getRedirectUrl(): string
    {
        return CardReconciliationResource::getUrl('index');
    }

    protected function getCancelFormAction(): Action
    {
        return Action::make('cancel')
            ->label('Cancelar')
            ->url(CardReconciliationResource::getUrl('index'))
            ->color('gray');
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (filled($data['compensation_date'] ?? null)) {
            $data['status'] = CardReconciliationStatus::Reconciled->value;
            $data['reconciled_at'] = now();
            $data['reconciled_by'] = auth()->id();
        } else {
            $data['status'] = CardReconciliationStatus::Pending->value;
        }

        return $data;
    }
}
