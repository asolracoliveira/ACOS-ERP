<?php

namespace App\Modules\Core\Filament\Resources\SellerResource\Pages;

use App\Filament\Concerns\HasCadastroFormLayout;
use App\Modules\Core\Filament\Resources\SellerResource;
use Filament\Resources\Pages\CreateRecord;

class CreateSeller extends CreateRecord
{
    use HasCadastroFormLayout;

    protected static string $resource = SellerResource::class;
}
