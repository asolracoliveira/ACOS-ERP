<?php

namespace App\Modules\Estoque\Filament\Resources\ProductResource\Pages;

use App\Filament\Concerns\HasCadastroFormLayout;
use App\Modules\Core\Models\Company;
use App\Modules\Estoque\Filament\Concerns\ManagesProductCategories;
use App\Modules\Estoque\Filament\Resources\ProductResource;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;

class CreateProduct extends CreateRecord
{
    use HasCadastroFormLayout;
    use ManagesProductCategories;

    protected static string $resource = ProductResource::class;

    public function getTitle(): string|Htmlable
    {
        return 'Novo produto';
    }

    /**
     * @return array<string>
     */
    public function getBreadcrumbs(): array
    {
        return [
            ProductResource::getUrl('index') => 'Estoque',
            'Produto novo',
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $company = Filament::getTenant();

        abort_unless($company instanceof Company, 403);

        $data['company_id'] = $company->getKey();

        return parent::handleRecordCreation($data);
    }

    protected function getRedirectUrl(): string
    {
        return ProductResource::getUrl('edit', ['record' => $this->record]);
    }

    protected function getCancelFormAction(): Action
    {
        return Action::make('cancel')
            ->label('Cancelar')
            ->url(ProductResource::getUrl('index'))
            ->color('gray');
    }
}
