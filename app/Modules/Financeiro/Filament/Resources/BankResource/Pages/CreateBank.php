<?php

namespace App\Modules\Financeiro\Filament\Resources\BankResource\Pages;

use App\Filament\Concerns\HasCadastroFormLayout;
use App\Modules\Financeiro\Filament\Resources\BankResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Contracts\Support\Htmlable;

class CreateBank extends CreateRecord
{
    use HasCadastroFormLayout;

    protected static string $resource = BankResource::class;

    public function getTitle(): string|Htmlable
    {
        return 'Novo banco';
    }

    /**
     * @return array<string>
     */
    public function getBreadcrumbs(): array
    {
        return [
            BankResource::getUrl('index') => 'Financeiro',
            'Banco novo',
        ];
    }

    protected function getRedirectUrl(): string
    {
        return BankResource::getUrl('index');
    }

    protected function getCancelFormAction(): Action
    {
        return Action::make('cancel')
            ->label('Cancelar')
            ->url(BankResource::getUrl('index'))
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

        return $data;
    }
}
