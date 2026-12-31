<?php

namespace App\Modules\Vendas\Filament\Resources\SalesOrderResource\Pages;

use App\Filament\Concerns\HasCadastroFormLayout;
use App\Modules\Vendas\Filament\Resources\SaleResource;
use App\Modules\Vendas\Filament\Resources\SalesOrderResource;
use App\Modules\Vendas\Services\SaleService;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditSalesOrder extends EditRecord
{
    use HasCadastroFormLayout;

    protected static string $resource = SalesOrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('confirm')
                ->label('Confirmar pedido')
                ->icon('heroicon-o-check-circle')
                ->color('success')
                ->requiresConfirmation()
                ->modalHeading('Confirmar pedido de venda')
                ->modalDescription('Ao confirmar, o pedido será convertido em venda com todos os itens, prazos e condições de pagamento.')
                ->visible(fn (): bool => (bool) auth()->user()?->can('confirm', $this->getRecord()))
                ->action(function (): void {
                    $sale = app(SaleService::class)->confirmOrder($this->getRecord(), auth()->user());
                    $cardCount = $sale->cardReconciliations()->count();
                    $body = sprintf('Venda #%04d gerada com sucesso.', $sale->number);

                    if ($cardCount > 0) {
                        $body .= " {$cardCount} parcela(s) enviada(s) para a Conciliação de cartões.";
                    }

                    Notification::make()
                        ->title('Pedido confirmado')
                        ->body($body)
                        ->success()
                        ->send();

                    $this->redirect(SaleResource::getUrl('view', ['record' => $sale]));
                }),
            Action::make('reopenForCorrection')
                ->label('Reabrir para correção')
                ->icon('heroicon-o-arrow-uturn-left')
                ->color('warning')
                ->requiresConfirmation()
                ->modalHeading('Reabrir pedido para correção')
                ->modalDescription('A venda gerada, a agenda/lançamentos da Conciliação de cartões e os títulos do Contas a Receber sem baixa serão desfeitos. O pedido voltará para edição como Orçamento. Se a conciliação já tiver sido realizada ou houver título baixado, a reabertura será bloqueada.')
                ->modalSubmitActionLabel('Reabrir pedido')
                ->visible(fn (): bool => (bool) auth()->user()?->can('reopen', $this->getRecord()))
                ->action(function (): void {
                    try {
                        app(SaleService::class)->reopenOrderForCorrection($this->getRecord(), auth()->user());

                        Notification::make()
                            ->title('Pedido reaberto para correção')
                            ->body('Edite os itens ou valores e confirme o pedido novamente.')
                            ->success()
                            ->send();

                        $this->redirect(SalesOrderResource::getUrl('edit', ['record' => $this->getRecord()]));
                    } catch (\Throwable $exception) {
                        Notification::make()
                            ->title('Não foi possível reabrir o pedido')
                            ->body(mb_substr($exception->getMessage(), 0, 300))
                            ->danger()
                            ->send();
                    }
                }),
            Action::make('cancel')
                ->label('Cancelar pedido')
                ->icon('heroicon-o-x-circle')
                ->color('danger')
                ->requiresConfirmation()
                ->visible(fn (): bool => $this->getRecord()->status->isEditable()
                    && ! $this->getRecord()->sale()->exists()
                    && (bool) auth()->user()?->can('update', $this->getRecord()))
                ->action(function (): void {
                    app(SaleService::class)->cancelOrder($this->getRecord(), auth()->user());

                    Notification::make()
                        ->title('Pedido cancelado')
                        ->warning()
                        ->send();

                    $this->redirect(SalesOrderResource::getUrl('index'));
                }),
            DeleteAction::make(),
        ];
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $data['updated_by'] = auth()->id();

        if (! SalesOrderResource::isCardPaymentMethod($data['payment_method_id'] ?? $record->payment_method_id)) {
            $data['card_brand_id'] = null;
        }

        $record->update($data);

        return app(SaleService::class)->recalculateTotals($record->refresh(), auth()->user());
    }
}
