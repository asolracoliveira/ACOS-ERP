<?php

namespace App\Modules\Core\Filament\Resources\SellerResource\Pages;

use App\Filament\Concerns\HasCadastroFormLayout;
use App\Modules\Core\Filament\Resources\SellerResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Contracts\Support\Htmlable;

class CreateSeller extends CreateRecord
{
    use HasCadastroFormLayout;

    protected static string $resource = SellerResource::class;

    public function getTitle(): string|Htmlable
    {
        return 'Novo Vendedor';
    }

    /**
     * @return array<string>
     */
    public function getBreadcrumbs(): array
    {
        return [
            SellerResource::getUrl('index') => 'Cadastro',
            'Vendedor novo',
        ];
    }
}
