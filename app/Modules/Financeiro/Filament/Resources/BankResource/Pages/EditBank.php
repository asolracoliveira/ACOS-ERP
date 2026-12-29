<?php

namespace App\Modules\Financeiro\Filament\Resources\BankResource\Pages;

use App\Filament\Concerns\HasCadastroFormLayout;
use App\Modules\Financeiro\Filament\Resources\BankResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Storage;

class EditBank extends EditRecord
{
    use HasCadastroFormLayout;

    protected static string $resource = BankResource::class;

    public function getTitle(): string|Htmlable
    {
        return 'Editar banco';
    }

    public function getSubheading(): string|Htmlable|null
    {
        return 'Atualize os dados do banco e salve as alterações.';
    }

    /**
     * @return array<string>
     */
    public function getBreadcrumbs(): array
    {
        return [
            BankResource::getUrl('index') => 'Financeiro',
            'Banco',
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
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $upload = $data['logo_upload'] ?? null;
        $path = is_array($upload) ? (string) reset($upload) : (string) $upload;

        if ($path !== '') {
            $previous = $this->getRecord()->logo;

            if (filled($previous) && ! str_starts_with((string) $previous, 'images/')) {
                Storage::disk('public')->delete((string) $previous);
            }

            $data['logo'] = $path;
        }

        unset($data['logo_upload']);

        return $data;
    }
}
