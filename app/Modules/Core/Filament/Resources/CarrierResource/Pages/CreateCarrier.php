<?php

namespace App\Modules\Core\Filament\Resources\CarrierResource\Pages;

use App\Filament\Concerns\HasCadastroFormLayout;
use App\Modules\Core\Filament\Resources\CarrierResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Contracts\Support\Htmlable;

class CreateCarrier extends CreateRecord
{
    use HasCadastroFormLayout;

    protected static string $resource = CarrierResource::class;

    public function getTitle(): string|Htmlable
    {
        return 'Nova Transportadora';
    }

    /**
     * @return array<string>
     */
    public function getBreadcrumbs(): array
    {
        return [
            CarrierResource::getUrl('index') => 'Cadastro',
            'Transportadora nova',
        ];
    }
}
