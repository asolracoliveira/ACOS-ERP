<?php

namespace App\Modules\Financeiro\Filament\Resources\AcquirerBrandResource\Pages;

use App\Filament\Concerns\HasCadastroFormLayout;
use App\Modules\Financeiro\Filament\Resources\AcquirerBrandResource;
use App\Modules\Financeiro\Models\AcquirerBrand;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Contracts\Support\Htmlable;

class CreateAcquirerBrand extends CreateRecord
{
    use HasCadastroFormLayout;

    protected static string $resource = AcquirerBrandResource::class;

    public function getTitle(): string|Htmlable
    {
        return 'Nova marca';
    }

    /**
     * @return array<string>
     */
    public function getBreadcrumbs(): array
    {
        return [
            AcquirerBrandResource::getUrl('index') => 'Financeiro',
            'Marca nova',
        ];
    }

    protected function getRedirectUrl(): string
    {
        return AcquirerBrandResource::getUrl('index');
    }

    protected function getCancelFormAction(): Action
    {
        return Action::make('cancel')
            ->label('Cancelar')
            ->url(AcquirerBrandResource::getUrl('index'))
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
            $max = AcquirerBrand::withTrashed()
                ->pluck('code')
                ->filter(fn (mixed $code): bool => filled($code) && ctype_digit((string) $code))
                ->map(fn (mixed $code): int => (int) $code)
                ->max() ?? 0;

            $data['code'] = (string) ($max + 1);
        }

        return $data;
    }
}
