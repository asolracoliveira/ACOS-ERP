<?php

namespace App\Modules\OrdemServico\Filament\Resources\ServiceOrderResource\Pages;

use App\Modules\OrdemServico\Filament\Resources\ServiceOrderResource;
use App\Modules\OrdemServico\Services\ServiceOrderService;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditServiceOrder extends EditRecord
{
    protected static string $resource = ServiceOrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('print')
                ->label('Imprimir / PDF')
                ->icon('heroicon-o-printer')
                ->url(fn (): string => route('service-orders.print', $this->getRecord()))
                ->openUrlInNewTab(),
            DeleteAction::make(),
        ];
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $data['updated_by'] = auth()->id();
        $record->update($data);

        return app(ServiceOrderService::class)->recalculateTotals($record->refresh(), auth()->user());
    }
}
