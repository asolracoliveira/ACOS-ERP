<?php

namespace App\Modules\Core\Filament\Resources\CustomerResource\Pages;

use App\Filament\Concerns\HasCadastroFormLayout;
use App\Modules\Core\Filament\Resources\CustomerResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditCustomer extends EditRecord
{
    use HasCadastroFormLayout;

    protected static string $resource = CustomerResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('print')
                ->label('Imprimir / PDF')
                ->icon('heroicon-o-printer')
                ->url(fn (): string => route('customers.print', $this->getRecord()))
                ->openUrlInNewTab(),
            DeleteAction::make(),
        ];
    }
}
