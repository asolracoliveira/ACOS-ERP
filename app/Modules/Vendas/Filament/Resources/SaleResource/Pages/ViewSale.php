<?php

namespace App\Modules\Vendas\Filament\Resources\SaleResource\Pages;

use App\Modules\Vendas\Filament\Resources\SaleResource;
use App\Modules\Vendas\Filament\Resources\SalesOrderResource;
use App\Modules\Vendas\Models\Sale;
use App\Modules\Vendas\Services\SaleService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;

class ViewSale extends ViewRecord
{
    protected static string $resource = SaleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('reopenForCorrection')
                ->label('Reabrir pedido para correção')
                ->icon('heroicon-o-arrow-uturn-left')
                ->color('warning')
                ->requiresConfirmation()
                ->modalHeading('Reabrir pedido para correção')
                ->modalDescription('A venda gerada, a agenda/lançamentos da Conciliação de cartões e os títulos do Contas a Receber sem baixa serão desfeitos. O pedido voltará para edição como Orçamento. Se a conciliação já tiver sido realizada ou houver título baixado, a reabertura será bloqueada.')
                ->modalSubmitActionLabel('Reabrir pedido')
                ->visible(function (): bool {
                    $record = $this->getRecord();

                    return $record instanceof Sale
                        && $record->salesOrder !== null
                        && (bool) auth()->user()?->can('reopen', $record->salesOrder);
                })
                ->action(function (): void {
                    $sale = $this->getRecord();
                    $order = $sale instanceof Sale ? $sale->salesOrder : null;

                    if ($order === null) {
                        return;
                    }

                    try {
                        app(SaleService::class)->reopenOrderForCorrection($order, auth()->user());

                        Notification::make()
                            ->title('Pedido reaberto para correção')
                            ->body('Edite os itens ou valores e confirme o pedido novamente.')
                            ->success()
                            ->send();

                        $this->redirect(SalesOrderResource::getUrl('edit', ['record' => $order]));
                    } catch (\Throwable $exception) {
                        Notification::make()
                            ->title('Não foi possível reabrir o pedido')
                            ->body(mb_substr($exception->getMessage(), 0, 300))
                            ->danger()
                            ->send();
                    }
                }),
        ];
    }
}
