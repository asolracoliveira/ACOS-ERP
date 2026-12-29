<?php

namespace App\Modules\Financeiro\Filament\Resources\CardReconciliationResource\Pages;

use App\Filament\Concerns\HasCadastroFormLayout;
use App\Modules\Financeiro\Enums\CardReconciliationStatus;
use App\Modules\Financeiro\Filament\Resources\CardReconciliationResource;
use App\Modules\Financeiro\Models\CardReconciliation;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Contracts\Support\Htmlable;

class EditCardReconciliation extends EditRecord
{
    use HasCadastroFormLayout;

    protected static string $resource = CardReconciliationResource::class;

    public function getTitle(): string|Htmlable
    {
        return 'Editar lançamento';
    }

    public function getSubheading(): string|Htmlable|null
    {
        return 'Atualize os dados do lançamento e salve as alterações.';
    }

    /**
     * @return array<string>
     */
    public function getBreadcrumbs(): array
    {
        return [
            CardReconciliationResource::getUrl('index') => 'Financeiro',
            'Lançamento',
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
    protected function mutateFormDataBeforeSave(array $data): array
    {
        /** @var CardReconciliation $record */
        $record = $this->getRecord();

        if (filled($data['compensation_date'] ?? null)) {
            if ($record->status !== CardReconciliationStatus::Reconciled) {
                $data['reconciled_at'] = now();
                $data['reconciled_by'] = auth()->id();
            }

            $data['status'] = CardReconciliationStatus::Reconciled->value;
        } else {
            $data['status'] = CardReconciliationStatus::Pending->value;
            $data['reconciled_at'] = null;
            $data['reconciled_by'] = null;
        }

        return $data;
    }
}
