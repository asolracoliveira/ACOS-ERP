<?php

namespace App\Modules\Core\Filament\Resources\CustomerResource\Pages;

use App\Filament\Concerns\HasCadastroFormLayout;
use App\Modules\Core\Filament\Resources\CustomerResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Contracts\Support\Htmlable;

class CreateCustomer extends CreateRecord
{
    use HasCadastroFormLayout;

    protected static string $resource = CustomerResource::class;

    public function getTitle(): string|Htmlable
    {
        return 'Novo Cliente';
    }

    /**
     * @return array<string>
     */
    public function getBreadcrumbs(): array
    {
        return [
            CustomerResource::getUrl('index') => 'Cadastro',
            'Cliente novo',
        ];
    }
}
