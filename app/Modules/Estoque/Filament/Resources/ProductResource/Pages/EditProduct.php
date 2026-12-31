<?php

namespace App\Modules\Estoque\Filament\Resources\ProductResource\Pages;

use App\Filament\Concerns\HasCadastroFormLayout;
use App\Modules\Estoque\Filament\Resources\ProductResource;
use App\Modules\Estoque\Filament\Resources\ProductResource\RelationManagers\ProductUnitsRelationManager;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Contracts\Support\Htmlable;

class EditProduct extends EditRecord
{
    use HasCadastroFormLayout;

    protected static string $resource = ProductResource::class;

    public function getTitle(): string|Htmlable
    {
        return 'Editar produto';
    }

    /**
     * @return array<string>
     */
    public function getBreadcrumbs(): array
    {
        return [
            ProductResource::getUrl('index') => 'Estoque',
            'Produto',
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    /**
     * @return array<class-string>
     */
    public function getRelationManagers(): array
    {
        $record = $this->getRecord();

        if (! $record->tracksStock()) {
            return [];
        }

        return [
            ProductUnitsRelationManager::class,
        ];
    }

    protected function getRedirectUrl(): string
    {
        return ProductResource::getUrl('index');
    }

    protected function getCancelFormAction(): Action
    {
        return Action::make('cancel')
            ->label('Cancelar')
            ->url(ProductResource::getUrl('index'))
            ->color('gray');
    }
}
