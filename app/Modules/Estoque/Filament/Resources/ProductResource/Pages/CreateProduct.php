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
use Illuminate\Validation\ValidationException;

class CreateProduct extends CreateRecord
{
    use HasCadastroFormLayout;
    use ManagesProductCategories;

    protected static string $resource = ProductResource::class;

    protected bool $openUnitsAfterCreate = false;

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

    public function createAndOpenUnits(): void
    {
        $this->openUnitsAfterCreate = true;

        try {
            $this->create();
        } catch (ValidationException $exception) {
            $this->unmountAction();

            throw $exception;
        } finally {
            $this->openUnitsAfterCreate = false;
        }
    }

    protected function getRedirectUrl(): string
    {
        $parameters = ['record' => $this->record];

        if ($this->openUnitsAfterCreate) {
            $parameters['action'] = 'manageUnits';
            $parameters['actionContext'] = ['schemaComponent' => 'form.manages_serials'];
        }

        return ProductResource::getUrl('edit', $parameters);
    }

    protected function getCancelFormAction(): Action
    {
        return Action::make('cancel')
            ->label('Cancelar')
            ->url(ProductResource::getUrl('index'))
            ->color('gray');
    }
}
