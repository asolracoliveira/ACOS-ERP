<?php

namespace App\Modules\Core\Filament\Resources\SupplierResource\Pages;

use App\Filament\Concerns\HasCadastroFormLayout;
use App\Modules\Core\Filament\Resources\SupplierResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Contracts\Support\Htmlable;

class CreateSupplier extends CreateRecord
{
    use HasCadastroFormLayout;

    protected static string $resource = SupplierResource::class;

    public function getTitle(): string|Htmlable
    {
        return 'Novo Fornecedor';
    }

    /**
     * @return array<string>
     */
    public function getBreadcrumbs(): array
    {
        return [
            SupplierResource::getUrl('index') => 'Cadastro',
            'Fornecedor novo',
        ];
    }
}
