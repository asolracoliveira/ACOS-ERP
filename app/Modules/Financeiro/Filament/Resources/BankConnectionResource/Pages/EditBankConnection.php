<?php

namespace App\Modules\Financeiro\Filament\Resources\BankConnectionResource\Pages;

use App\Filament\Concerns\HasCadastroFormLayout;
use App\Modules\Financeiro\Filament\Resources\BankConnectionResource;
use App\Modules\Financeiro\Models\Bank;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Contracts\Support\Htmlable;

class EditBankConnection extends EditRecord
{
    use HasCadastroFormLayout;

    protected static string $resource = BankConnectionResource::class;

    public function getTitle(): string|Htmlable
    {
        return 'Editar conexão bancária';
    }

    public function getSubheading(): string|Htmlable|null
    {
        return 'Atualize os dados da conexão bancária e salve as alterações.';
    }

    /**
     * @return array<string>
     */
    public function getBreadcrumbs(): array
    {
        return [
            BankConnectionResource::getUrl('index') => 'Financeiro',
            'Conexão bancária',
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
        return BankConnectionResource::getUrl('index');
    }

    protected function getCancelFormAction(): Action
    {
        return Action::make('cancel')
            ->label('Cancelar')
            ->url(BankConnectionResource::getUrl('index'))
            ->color('gray');
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['client_id'] = $this->getRecord()->credential('client_id');
        $data['client_secret'] = null;
        $data['certificate_pem'] = null;
        $data['private_key_pem'] = null;

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $bank = filled($data['bank_id'] ?? null) ? Bank::query()->find($data['bank_id']) : null;
        $data['institution'] = $bank?->institution?->value;
        $credentials = $this->getRecord()->credentialsArray();

        if (filled($data['client_id'] ?? null)) {
            $credentials['client_id'] = trim((string) $data['client_id']);
        }

        if (filled($data['client_secret'] ?? null)) {
            $credentials['client_secret'] = trim((string) $data['client_secret']);
        }

        if (filled($data['certificate_pem'] ?? null)) {
            $credentials['certificate'] = trim((string) $data['certificate_pem']);
        }

        if (filled($data['private_key_pem'] ?? null)) {
            $credentials['private_key'] = trim((string) $data['private_key_pem']);
        }

        $data['credentials'] = $credentials;
        unset($data['client_id'], $data['client_secret'], $data['certificate_pem'], $data['private_key_pem']);

        return $data;
    }
}
