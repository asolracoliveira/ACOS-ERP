<?php

namespace App\Modules\Financeiro\Filament\Resources\AcquirerResource\Pages;

use App\Filament\Concerns\HasCadastroFormLayout;
use App\Modules\Financeiro\Filament\Resources\AcquirerResource;
use App\Modules\Financeiro\Models\Acquirer;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Contracts\Support\Htmlable;

class CreateAcquirer extends CreateRecord
{
    use HasCadastroFormLayout;

    protected static string $resource = AcquirerResource::class;

    /**
     * @var list<array<string, mixed>>
     */
    protected array $pendingFees = [];

    public function getTitle(): string|Htmlable
    {
        return 'Novo adquirente';
    }

    /**
     * @return array<string>
     */
    public function getBreadcrumbs(): array
    {
        return [
            AcquirerResource::getUrl('index') => 'Financeiro',
            'Adquirente novo',
        ];
    }

    protected function getRedirectUrl(): string
    {
        return AcquirerResource::getUrl('index');
    }

    protected function getCancelFormAction(): Action
    {
        return Action::make('cancel')
            ->label('Cancelar')
            ->url(AcquirerResource::getUrl('index'))
            ->color('gray');
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $upload = $data['logo_upload'] ?? null;
        $path = is_array($upload) ? (string) reset($upload) : (string) $upload;

        if ($path !== '') {
            $data['logo'] = $path;
        }

        unset($data['logo_upload']);

        if (blank($data['code'] ?? null)) {
            $data['code'] = $this->nextCode();
        }

        if (! ($data['allows_installments'] ?? false)) {
            $data['max_installments'] = 1;
        }

        $this->pendingFees = $this->prepareFees($data['fees'] ?? []);
        unset($data['fees']);
        $data['brands'] = $this->prepareBrands($data['brands'] ?? []);

        return $data;
    }

    protected function afterCreate(): void
    {
        if ($this->pendingFees !== []) {
            $this->record->fees()->createMany($this->pendingFees);
        }
    }

    protected function nextCode(): string
    {
        $max = Acquirer::withTrashed()
            ->pluck('code')
            ->filter(fn (mixed $code): bool => filled($code) && ctype_digit((string) $code))
            ->map(fn (mixed $code): int => (int) $code)
            ->max() ?? 0;

        return (string) ($max + 1);
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function prepareFees(mixed $fees): array
    {
        return collect(is_array($fees) ? $fees : [])
            ->filter(fn (mixed $row): bool => is_array($row)
                && filled($row['card_type'] ?? null)
                && filled($row['fee_percent'] ?? null))
            ->map(fn (array $row): array => [
                'card_type' => (string) $row['card_type'],
                'installment_from' => max(1, (int) ($row['installment_from'] ?? 1)),
                'installment_to' => max(1, (int) ($row['installment_to'] ?? 1)),
                'fee_percent' => AcquirerResource::normalizeFeePercent($row['fee_percent']),
                'fee_bearer' => (string) ($row['fee_bearer'] ?? 'merchant'),
                'is_active' => (bool) ($row['is_active'] ?? true),
            ])
            ->values()
            ->all();
    }

    /**
     * @return list<array{code: string, description: string}>|null
     */
    protected function prepareBrands(mixed $brands): ?array
    {
        $rows = collect(is_array($brands) ? $brands : [])
            ->filter(fn (mixed $row): bool => is_array($row)
                && filled($row['code'] ?? null)
                && filled($row['description'] ?? null))
            ->map(fn (array $row): array => [
                'code' => mb_substr(trim((string) $row['code']), 0, 10),
                'description' => mb_substr(trim((string) $row['description']), 0, 100),
            ])
            ->values()
            ->all();

        return $rows === [] ? null : $rows;
    }
}
