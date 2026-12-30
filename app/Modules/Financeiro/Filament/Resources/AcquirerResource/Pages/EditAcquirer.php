<?php

namespace App\Modules\Financeiro\Filament\Resources\AcquirerResource\Pages;

use App\Filament\Concerns\HasCadastroFormLayout;
use App\Modules\Financeiro\Filament\Resources\AcquirerResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Contracts\Support\Htmlable;

class EditAcquirer extends EditRecord
{
    use HasCadastroFormLayout;

    protected static string $resource = AcquirerResource::class;

    /**
     * @var list<array{attributes: array<string, mixed>, card_brand_ids: list<string>}>
     */
    protected array $pendingFees = [];

    public function getTitle(): string|Htmlable
    {
        return 'Editar adquirente';
    }

    public function getSubheading(): string|Htmlable|null
    {
        return 'Atualize os dados do adquirente e salve as alterações.';
    }

    /**
     * @return array<string>
     */
    public function getBreadcrumbs(): array
    {
        return [
            AcquirerResource::getUrl('index') => 'Financeiro',
            'Adquirente',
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
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $record = $this->getRecord();

        $data['fees'] = $record->fees()->get()
            ->map(fn ($fee): array => [
                'card_type' => $fee->card_type?->value,
                'installment_from' => $fee->installment_from,
                'installment_to' => $fee->installment_to,
                'fee_percent' => (float) $fee->fee_percent,
                'fee_bearer' => $fee->fee_bearer?->value ?? 'merchant',
                'is_active' => $fee->is_active,
                'cardBrands' => $fee->cardBrands()->pluck('card_brands.id')->all(),
            ])
            ->values()
            ->all();

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (! ($data['allows_installments'] ?? false)) {
            $data['max_installments'] = 1;
        }

        $this->pendingFees = $this->prepareFees($data['fees'] ?? []);
        unset($data['fees']);

        return $data;
    }

    protected function afterSave(): void
    {
        $this->record->fees()->delete();

        foreach ($this->pendingFees as $item) {
            $fee = $this->record->fees()->create($item['attributes']);
            $fee->cardBrands()->sync($item['card_brand_ids']);
        }
    }

    /**
     * @return list<array{attributes: array<string, mixed>, card_brand_ids: list<string>}>
     */
    protected function prepareFees(mixed $fees): array
    {
        return collect(is_array($fees) ? $fees : [])
            ->filter(fn (mixed $row): bool => is_array($row)
                && filled($row['card_type'] ?? null)
                && filled($row['fee_percent'] ?? null))
            ->map(fn (array $row): array => [
                'attributes' => [
                    'card_type' => (string) $row['card_type'],
                    'installment_from' => max(1, (int) ($row['installment_from'] ?? 1)),
                    'installment_to' => max(1, (int) ($row['installment_to'] ?? 1)),
                    'fee_percent' => AcquirerResource::normalizeFeePercent($row['fee_percent']),
                    'fee_bearer' => (string) ($row['fee_bearer'] ?? 'merchant'),
                    'is_active' => (bool) ($row['is_active'] ?? true),
                ],
                'card_brand_ids' => AcquirerResource::normalizeCardBrandIds($row['cardBrands'] ?? []),
            ])
            ->values()
            ->all();
    }
}
