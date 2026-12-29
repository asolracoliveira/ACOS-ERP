<?php

namespace App\Modules\Financeiro\Filament\Resources\BankConnectionResource\Pages;

use App\Filament\Concerns\HasCadastroFormLayout;
use App\Modules\Financeiro\Enums\BankConnectionStatus;
use App\Modules\Financeiro\Enums\BankIntegrationProvider;
use App\Modules\Financeiro\Filament\Resources\BankConnectionResource;
use App\Modules\Financeiro\Models\Bank;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Contracts\Support\Htmlable;

class CreateBankConnection extends CreateRecord
{
    use HasCadastroFormLayout;

    protected static string $resource = BankConnectionResource::class;

    public function getTitle(): string|Htmlable
    {
        return 'Nova conexão bancária';
    }

    /**
     * @return array<string>
     */
    public function getBreadcrumbs(): array
    {
        return [
            BankConnectionResource::getUrl('index') => 'Financeiro',
            'Conexão bancária nova',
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
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $bank = filled($data['bank_id'] ?? null) ? Bank::query()->find($data['bank_id']) : null;
        $data['institution'] = $bank?->institution?->value;
        $data['status'] = BankConnectionStatus::Pending->value;

        if (in_array($data['provider'] ?? null, [BankIntegrationProvider::InterApi->value, BankIntegrationProvider::C6Api->value], true)) {
            $data['credentials'] = array_filter([
                'client_id' => filled($data['client_id'] ?? null) ? trim((string) $data['client_id']) : null,
                'client_secret' => filled($data['client_secret'] ?? null) ? trim((string) $data['client_secret']) : null,
                'certificate' => filled($data['certificate_pem'] ?? null) ? trim((string) $data['certificate_pem']) : null,
                'private_key' => filled($data['private_key_pem'] ?? null) ? trim((string) $data['private_key_pem']) : null,
            ], fn (mixed $value): bool => $value !== null);
        }

        unset($data['client_id'], $data['client_secret'], $data['certificate_pem'], $data['private_key_pem']);

        return $data;
    }
}
