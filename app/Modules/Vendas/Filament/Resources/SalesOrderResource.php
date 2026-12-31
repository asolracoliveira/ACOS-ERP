<?php

namespace App\Modules\Vendas\Filament\Resources;

use App\Filament\Concerns\UsesSentenceCaseLabels;
use App\Filament\Support\MoneyInput;
use App\Modules\Core\Models\Company;
use App\Modules\Core\Models\Customer;
use App\Modules\Core\Models\Seller;
use App\Modules\Financeiro\Enums\FinancialEntryDirection;
use App\Modules\Financeiro\Enums\SettlementPlan;
use App\Modules\Financeiro\Models\Acquirer;
use App\Modules\Financeiro\Models\CardBrand;
use App\Modules\Financeiro\Models\PaymentMethod;
use App\Modules\Vendas\Enums\SalesOrderStatus;
use App\Modules\Vendas\Filament\Resources\SalesOrderResource\Pages;
use App\Modules\Vendas\Filament\Resources\SalesOrderResource\RelationManagers\ItemsRelationManager;
use App\Modules\Vendas\Models\SalesOrder;
use App\Modules\Vendas\Services\SaleService;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Facades\Filament;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class SalesOrderResource extends Resource
{
    use UsesSentenceCaseLabels;

    protected static ?string $model = SalesOrder::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static string|\UnitEnum|null $navigationGroup = 'Vendas';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'Pedido de venda';

    protected static ?string $pluralModelLabel = 'Pedidos de venda';

    public static function isCardPaymentMethod(mixed $paymentMethodId): bool
    {
        if (blank($paymentMethodId)) {
            return false;
        }

        return PaymentMethod::query()->find($paymentMethodId)?->isCard() ?? false;
    }

    protected static function selectedAcquirerPlan(mixed $acquirerId): ?SettlementPlan
    {
        if (blank($acquirerId)) {
            return null;
        }

        return Acquirer::query()->find($acquirerId)?->settlementPlan();
    }

    protected static function usesAdvanceCardPlan(Get $get): bool
    {
        if (! static::isCardPaymentMethod($get('payment_method_id'))) {
            return false;
        }

        return in_array(static::selectedAcquirerPlan($get('acquirer_id')), [
            SettlementPlan::Immediate,
            SettlementPlan::BusinessDays,
        ], true);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Negociação do pedido')
                    ->schema([
                        Forms\Components\Select::make('status')
                            ->label('Status')
                            ->options(SalesOrderStatus::options())
                            ->default(SalesOrderStatus::Orcamento->value)
                            ->required()
                            ->native(false)
                            ->columnSpan(['default' => 12, 'sm' => 6, 'lg' => 3]),
                        Forms\Components\Select::make('customer_id')
                            ->label('Cliente')
                            ->options(fn (): array => Customer::query()
                                ->where('company_id', Filament::getTenant()?->getKey())
                                ->orderBy('name')
                                ->pluck('name', 'id')
                                ->all())
                            ->searchable()
                            ->required()
                            ->native(false)
                            ->columnSpan(['default' => 12, 'sm' => 6, 'lg' => 6]),
                        Forms\Components\Select::make('seller_id')
                            ->label('Vendedor')
                            ->options(fn (): array => Seller::query()
                                ->where('company_id', Filament::getTenant()?->getKey())
                                ->orderBy('name')
                                ->pluck('name', 'id')
                                ->all())
                            ->searchable()
                            ->nullable()
                            ->native(false)
                            ->columnSpan(['default' => 12, 'sm' => 6, 'lg' => 3]),
                        Forms\Components\DatePicker::make('issue_date')
                            ->label('Data do pedido')
                            ->default(fn (): string => today()->toDateString())
                            ->required()
                            ->columnSpan(['default' => 12, 'sm' => 6, 'lg' => 3]),
                        Forms\Components\DatePicker::make('expected_delivery_date')
                            ->label('Prazo de entrega')
                            ->nullable()
                            ->columnSpan(['default' => 12, 'sm' => 6, 'lg' => 3]),
                        Forms\Components\Select::make('payment_method_id')
                            ->label('Forma de pagamento')
                            ->options(fn (): array => Filament::getTenant() instanceof Company
                                ? PaymentMethod::orderedOptions(Filament::getTenant(), direction: FinancialEntryDirection::Receivable)
                                : [])
                            ->searchable()
                            ->nullable()
                            ->live()
                            ->native(false)
                            ->columnSpan(['default' => 12, 'sm' => 6, 'lg' => 3]),
                        Forms\Components\Select::make('acquirer_id')
                            ->label('Adquirente')
                            ->placeholder(fn (): string => Acquirer::activeOptions() === []
                                ? 'Nenhum adquirente ativo nesta empresa'
                                : 'Selecione o adquirente')
                            ->options(fn (?SalesOrder $record = null): array => Acquirer::activeOptions($record?->acquirer))
                            ->searchable()
                            ->allowHtml()
                            ->live()
                            ->native(false)
                            ->visible(fn (Get $get): bool => static::isCardPaymentMethod($get('payment_method_id')))
                            ->required(fn (Get $get): bool => static::isCardPaymentMethod($get('payment_method_id')))
                            ->helperText(fn (): string => Acquirer::activeOptions() === []
                                ? 'Nenhum adquirente ativo nesta empresa. Ative a marca desejada em Financeiro › Adquirentes › Novo adquirente.'
                                : 'Usado para gerar automaticamente as parcelas na Conciliação de cartões.')
                            ->columnSpan(['default' => 12, 'sm' => 6, 'lg' => 3]),
                        Forms\Components\Select::make('card_brand_id')
                            ->label('Bandeira')
                            ->placeholder('Selecione a bandeira')
                            ->options(fn (?SalesOrder $record = null): array => CardBrand::activeOptions($record?->cardBrand))
                            ->searchable()
                            ->allowHtml()
                            ->native(false)
                            ->visible(fn (Get $get): bool => static::isCardPaymentMethod($get('payment_method_id')))
                            ->required(fn (Get $get): bool => static::isCardPaymentMethod($get('payment_method_id')))
                            ->helperText('Usada para definir a taxa e a bandeira nas parcelas da Conciliação de cartões.')
                            ->columnSpan(['default' => 12, 'sm' => 6, 'lg' => 3]),
                        Forms\Components\TextInput::make('installments')
                            ->label('Parcelas')
                            ->numeric()
                            ->integer()
                            ->minValue(1)
                            ->maxValue(120)
                            ->default(1)
                            ->required()
                            ->columnSpan(['default' => 12, 'sm' => 6, 'lg' => 3]),
                        Forms\Components\TextInput::make('payment_terms')
                            ->label('Condições / prazos de pagamento')
                            ->placeholder('Ex.: 30/60/90 dias')
                            ->maxLength(255)
                            ->columnSpan(['default' => 12, 'sm' => 6, 'lg' => 3]),
                        Forms\Components\DatePicker::make('first_due_date')
                            ->label('1º vencimento')
                            ->default(fn (): string => today()->toDateString())
                            ->nullable()
                            ->visible(fn (Get $get): bool => ! static::usesAdvanceCardPlan($get))
                            ->helperText('Não usado em planos Na hora/D+N dias úteis (a compensação é calculada pela data da venda + dias úteis).')
                            ->columnSpan(['default' => 12, 'sm' => 6, 'lg' => 3]),
                        Forms\Components\TextInput::make('interval_days')
                            ->label('Intervalo entre parcelas (dias)')
                            ->numeric()
                            ->integer()
                            ->minValue(1)
                            ->maxValue(365)
                            ->default(30)
                            ->required(fn (Get $get): bool => ! static::usesAdvanceCardPlan($get))
                            ->visible(fn (Get $get): bool => ! static::usesAdvanceCardPlan($get))
                            ->columnSpan(['default' => 12, 'sm' => 6, 'lg' => 3]),
                        MoneyInput::make('discount_cents', 'Desconto')
                            ->default(0)
                            ->helperText('O total é recalculado a partir dos itens do pedido ao salvar.')
                            ->columnSpan(['default' => 12, 'sm' => 6, 'lg' => 3]),
                        Forms\Components\TextInput::make('sale_time')
                            ->label('Hora da venda')
                            ->type('time')
                            ->nullable()
                            ->helperText('Opcional — usada como filtro no relatório de conferência.')
                            ->columnSpan(['default' => 12, 'sm' => 6, 'lg' => 3]),
                        Forms\Components\TextInput::make('acquirer_nsu')
                            ->label('Identificador/NSU da adquirente')
                            ->placeholder('Opcional')
                            ->maxLength(120)
                            ->helperText('Opcional — identificador/NSU que aparece no relatório da adquirente; ajuda no casamento automático.')
                            ->columnSpan(['default' => 12, 'sm' => 6, 'lg' => 3]),
                        Forms\Components\Textarea::make('negotiation_notes')
                            ->label('Informações da negociação')
                            ->rows(3)
                            ->columnSpan(['default' => 12, 'sm' => 6, 'lg' => 12]),
                    ])
                    ->columns(12)
                    ->dense()
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->searchable(false)
            ->columnManager(false)
            ->reorderableColumns()
            ->defaultSort('number', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('number')
                    ->label('Nº')
                    ->formatStateUsing(fn (int|string $state): string => sprintf('#%04d', (int) $state))
                    ->sortable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('customer.name')
                    ->label('Cliente')
                    ->wrap()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('seller.name')
                    ->label('Vendedor')
                    ->placeholder('—')
                    ->wrap()
                    ->visibleFrom('xl')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (?SalesOrderStatus $state): string => $state?->label() ?? '—')
                    ->color(fn (?SalesOrderStatus $state): string => $state?->color() ?? 'gray')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('issue_date')
                    ->label('Data')
                    ->date('d/m/Y')
                    ->sortable()
                    ->visibleFrom('md')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('paymentMethod.name')
                    ->label('Forma de pagamento')
                    ->placeholder('—')
                    ->wrap()
                    ->visibleFrom('2xl')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('acquirer.name')
                    ->label('Adquirente')
                    ->placeholder('—')
                    ->wrap()
                    ->visibleFrom('2xl')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('payment_terms')
                    ->label('Condições / prazos')
                    ->placeholder('—')
                    ->wrap()
                    ->visibleFrom('2xl')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('installments')
                    ->label('Parcelas')
                    ->formatStateUsing(fn (int|string $state): string => ((int) $state).'x')
                    ->visibleFrom('md')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('first_due_date')
                    ->label('1º vencimento')
                    ->date('d/m/Y')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('expected_delivery_date')
                    ->label('Prazo de entrega')
                    ->date('d/m/Y')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('total_cents')
                    ->label('Total')
                    ->money('BRL', divideBy: 100)
                    ->sortable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('sale.number')
                    ->label('Venda')
                    ->formatStateUsing(fn (int|string|null $state): string => $state !== null ? sprintf('#%04d', (int) $state) : '—')
                    ->placeholder('—')
                    ->visibleFrom('xl')
                    ->toggleable(),
            ])
            ->filters([])
            ->recordActions([
                EditAction::make()
                    ->iconButton()
                    ->visible(fn (SalesOrder $record): bool => (bool) auth()->user()?->can('update', $record)),
                Action::make('confirm')
                    ->label('Confirmar pedido')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->iconButton()
                    ->requiresConfirmation()
                    ->modalHeading('Confirmar pedido de venda')
                    ->modalDescription('Ao confirmar, o pedido será convertido em venda com todos os itens, prazos e condições de pagamento.')
                    ->visible(fn (SalesOrder $record): bool => (bool) auth()->user()?->can('confirm', $record))
                    ->action(function (SalesOrder $record): void {
                        abort_unless((bool) auth()->user()?->can('confirm', $record), 403);

                        $sale = app(SaleService::class)->confirmOrder($record, auth()->user());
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
                    }),
                Action::make('reopenForCorrection')
                    ->label('Reabrir para correção')
                    ->icon('heroicon-o-arrow-uturn-left')
                    ->color('warning')
                    ->iconButton()
                    ->tooltip('Reabrir pedido para correção')
                    ->requiresConfirmation()
                    ->modalHeading('Reabrir pedido para correção')
                    ->modalDescription('A venda gerada, a agenda/lançamentos da Conciliação de cartões e os títulos do Contas a Receber sem baixa serão desfeitos. O pedido voltará para edição como Orçamento. Se a conciliação já tiver sido realizada ou houver título baixado, a reabertura será bloqueada.')
                    ->modalSubmitActionLabel('Reabrir pedido')
                    ->visible(fn (SalesOrder $record): bool => (bool) auth()->user()?->can('reopen', $record))
                    ->action(function (SalesOrder $record, $livewire): void {
                        abort_unless((bool) auth()->user()?->can('reopen', $record), 403);

                        try {
                            app(SaleService::class)->reopenOrderForCorrection($record, auth()->user());

                            Notification::make()
                                ->title('Pedido reaberto para correção')
                                ->body('Edite os itens ou valores e confirme o pedido novamente.')
                                ->success()
                                ->send();

                            $livewire->redirect(SalesOrderResource::getUrl('edit', ['record' => $record]), navigate: false);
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
                    ->iconButton()
                    ->requiresConfirmation()
                    ->visible(fn (SalesOrder $record): bool => (bool) auth()->user()?->can('update', $record)
                        && $record->status->isEditable()
                        && ! $record->sale()->exists())
                    ->action(function (SalesOrder $record): void {
                        abort_unless((bool) auth()->user()?->can('update', $record), 403);

                        app(SaleService::class)->cancelOrder($record, auth()->user());

                        Notification::make()
                            ->title('Pedido cancelado')
                            ->warning()
                            ->send();
                    }),
                Action::make('openSale')
                    ->label('Abrir venda')
                    ->icon('heroicon-o-shopping-cart')
                    ->iconButton()
                    ->url(fn (SalesOrder $record): ?string => $record->sale
                        ? SaleResource::getUrl('view', ['record' => $record->sale])
                        : null)
                    ->visible(fn (SalesOrder $record): bool => $record->sale !== null),
                DeleteAction::make()
                    ->iconButton(),
                RestoreAction::make()
                    ->iconButton()
                    ->color('success'),
                ForceDeleteAction::make()
                    ->iconButton(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateIcon('heroicon-o-clipboard-document-list')
            ->emptyStateHeading('Nenhum pedido de venda cadastrado')
            ->emptyStateDescription('Crie pedidos de venda, inclua itens e negocie prazos e formas de pagamento para convertê-los em venda.');
    }

    public static function getRelations(): array
    {
        return [
            ItemsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSalesOrders::route('/'),
            'create' => Pages\CreateSalesOrder::route('/create'),
            'edit' => Pages\EditSalesOrder::route('/{record}/edit'),
        ];
    }
}
