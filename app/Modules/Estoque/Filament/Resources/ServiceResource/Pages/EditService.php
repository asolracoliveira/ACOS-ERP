<?php

namespace App\Modules\Estoque\Filament\Resources\ServiceResource\Pages;

use App\Filament\Concerns\HasCadastroFormLayout;
use App\Modules\Estoque\Filament\Resources\ServiceResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Contracts\Support\Htmlable;

class EditService extends EditRecord
{
    use HasCadastroFormLayout;

    protected static string $resource = ServiceResource::class;

    public function getTitle(): string|Htmlable
    {
        return 'Editar serviço';
    }

    /**
     * @return array<string>
     */
    public function getBreadcrumbs(): array
    {
        return [
            ServiceResource::getUrl('index') => 'Estoque',
            'Serviço',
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
        return ServiceResource::getUrl('index');
    }

    protected function getCancelFormAction(): Action
    {
        return Action::make('cancel')
            ->label('Cancelar')
            ->url(ServiceResource::getUrl('index'))
            ->color('gray');
    }
}
