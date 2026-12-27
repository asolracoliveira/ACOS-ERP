<?php

namespace App\Modules\Financeiro\Filament\Resources\FinancialEntryResource\Pages;

use App\Filament\Concerns\HasCadastroFormLayout;
use App\Modules\Core\Models\Company;
use App\Modules\Financeiro\Enums\FinancialEntryDirection;
use App\Modules\Financeiro\Filament\Resources\FinancialEntryResource;
use App\Modules\Financeiro\Services\FinancialEntryService;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;

class CreateFinancialEntry extends CreateRecord
{
    use HasCadastroFormLayout;

    protected static string $resource = FinancialEntryResource::class;

    public function getTitle(): string|Htmlable
    {
        return $this->isReceivableSelected()
            ? 'Nova conta a receber'
            : 'Nova conta a pagar';
    }

    /**
     * @return array<string>
     */
    public function getBreadcrumbs(): array
    {
        return [
            FinancialEntryResource::getUrl('index') => 'Financeiro',
            $this->isReceivableSelected() ? 'Conta a receber' : 'Conta a pagar',
        ];
    }

    protected function getRedirectUrl(): string
    {
        return FinancialEntryResource::getUrl('index');
    }

    protected function getCancelFormAction(): Action
    {
        return Action::make('cancel')
            ->label('Cancelar')
            ->url(FinancialEntryResource::getUrl('index'))
            ->color('gray');
    }

    /**
     * Create one or several entries using the domain service.
     *
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $company = Filament::getTenant();

        abort_unless($company instanceof Company, 403);

        $entries = app(FinancialEntryService::class)->create($company, $data, auth()->user());

        return $entries->firstOrFail();
    }

    protected function isReceivableSelected(): bool
    {
        return ($this->data['type'] ?? null) === FinancialEntryDirection::Receivable->value;
    }
}
