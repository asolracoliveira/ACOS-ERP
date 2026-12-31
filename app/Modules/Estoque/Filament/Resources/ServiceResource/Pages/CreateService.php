<?php

namespace App\Modules\Estoque\Filament\Resources\ServiceResource\Pages;

use App\Filament\Concerns\HasCadastroFormLayout;
use App\Modules\Core\Models\Company;
use App\Modules\Estoque\Filament\Resources\ServiceResource;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;

class CreateService extends CreateRecord
{
    use HasCadastroFormLayout;

    protected static string $resource = ServiceResource::class;

    public function getTitle(): string|Htmlable
    {
        return 'Novo serviço';
    }

    /**
     * @return array<string>
     */
    public function getBreadcrumbs(): array
    {
        return [
            ServiceResource::getUrl('index') => 'Estoque',
            'Serviço novo',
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
