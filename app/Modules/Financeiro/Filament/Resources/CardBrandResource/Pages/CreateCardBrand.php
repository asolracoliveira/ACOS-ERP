<?php

namespace App\Modules\Financeiro\Filament\Resources\CardBrandResource\Pages;

use App\Filament\Concerns\HasCadastroFormLayout;
use App\Modules\Financeiro\Filament\Resources\CardBrandResource;
use App\Modules\Financeiro\Models\CardBrand;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Contracts\Support\Htmlable;

class CreateCardBrand extends CreateRecord
{
    use HasCadastroFormLayout;

    protected static string $resource = CardBrandResource::class;

    public function getTitle(): string|Htmlable
    {
        return 'Nova bandeira';
    }

    /**
     * @return array<string>
     */
    public function getBreadcrumbs(): array
    {
        return [
            CardBrandResource::getUrl('index') => 'Financeiro',
            'Bandeira nova',
        ];
    }

    protected function getRedirectUrl(): string
    {
        return CardBrandResource::getUrl('index');
    }

    protected function getCancelFormAction(): Action
    {
        return Action::make('cancel')
            ->label('Cancelar')
            ->url(CardBrandResource::getUrl('index'))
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
            $max = CardBrand::withTrashed()
                ->pluck('code')
                ->filter(fn (mixed $code): bool => filled($code) && ctype_digit((string) $code))
                ->map(fn (mixed $code): int => (int) $code)
                ->max() ?? 0;

            $data['code'] = str_pad((string) ($max + 1), 3, '0', STR_PAD_LEFT);
        }

        return $data;
    }
}
