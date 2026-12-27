<?php

namespace App\Modules\Core\Filament\Resources\SellerResource\Pages;

use App\Modules\Core\Filament\Resources\SellerResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditSeller extends EditRecord
{
    protected static string $resource = SellerResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
