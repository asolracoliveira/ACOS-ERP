<?php

namespace App\Modules\Vendas\Filament\Resources;

use App\Filament\Concerns\UsesSentenceCaseLabels;
use App\Filament\Support\MoneyInput;
use App\Modules\Core\Models\Customer;
use App\Modules\Core\Models\Seller;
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

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Cliente e negociação')
                    ->schema([
                        Forms\Components\Select::make('customer_id')
                            ->label('Cliente')
                            ->options(fn (): array => Customer::query()
                                ->where('company_id', Filament::getTenant()?->getKey())
                                ->orderBy('name')
                                ->pluck('name', 'id')
                                ->all())
                            ->searchable()
                            ->required()
                            ->native(false),
                        Forms\Components\Select::make('seller_id')
                            ->label('Vendedor')
                            ->options(fn (): array => Seller::query()
                                ->where('company_id', Filament::getTenant()?->getKey())
                                ->orderBy('name')
                                ->pluck('name', 'id')
                                ->all())
                            ->searchable()
                            ->nullable()
                            ->native(false),
                        Forms\Components\DatePicker::make('issue_date')
                            ->label('Data do pedido')
                            ->default(fn (): string => today()->toDateString())
                            ->required(),
                        Forms\Components\DatePicker::make('expected_delivery_date')
                            ->label('Prazo de entrega')
                            ->nullable(),
                        Forms\Components\Select::make('payment_method_id')
                            ->label('Forma de pagamento')
                            ->options(fn (): array => PaymentMethod::query()
                                ->where('company_id', Filament::getTenant()?->getKey())
                                ->where('is_active', true)
                                ->orderBy('name')
                                ->pluck('name', 'id')
                                ->all())
                            ->searchable()
                            ->nullable()
                            ->native(false),
                        Forms\Components\TextInput::make('payment_terms')
                            ->label('Condições / prazos de pagamento')
                            ->placeholder('Ex.: 30/60/90 dias')
                            ->maxLength(255),
                        Forms\Components\TextInput::make('installments')
                            ->label('Parcelas')
                            ->numeric()
                            ->integer()
                            ->minValue(1)
                            ->maxValue(120)
                            ->default(1)
                            ->required(),
                        Forms\Components\DatePicker::make('first_due_date')
                            ->label('1º vencimento')
                            ->default(fn (): string => today()->toDateString())
                            ->nullable(),
                        Forms\Components\TextInput::make('interval_days')
                            ->label('Intervalo entre parcelas (dias)')
                            ->numeric()
                            ->integer()
                            ->minValue(1)
                            ->maxValue(365)
                            ->default(30)
                            ->required(),
                        Forms\Components\Textarea::make('negotiation_notes')
                            ->label('Informações da negociação')
                            ->rows(3)
                            ->columnSpanFull(),
                    ])
                    ->columns(3),
                Section::make('Valores')
                    ->schema([
                        MoneyInput::make('discount_cents', 'Desconto')
                            ->default(0)
                            ->helperText('O total é recalculado a partir dos itens do pedido ao salvar.'),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('number', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('number')
                    ->label('Nº')
                    ->formatStateUsing(fn (int|string $state): string => sprintf('#%04d', (int) $state))
                    ->sortable(),
                Tables\Columns\TextColumn::make('customer.name')
                    ->label('Cliente')
                    ->searchable()
                    ->wrap(),
                Tables\Columns\TextColumn::make('seller.name')
                    ->label('Vendedor')
                    ->placeholder('—')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (?SalesOrderStatus $state): string => $state?->label() ?? '—')
                    ->color(fn (?SalesOrderStatus $state): string => $state?->color() ?? 'gray'),
                Tables\Columns\TextColumn::make('issue_date')
                    ->label('Data')
                    ->date('d/m/Y')
                    ->sortable(),
                Tables\Columns\TextColumn::make('paymentMethod.name')
                    ->label('Forma de pagamento')
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('payment_terms')
                    ->label('Condições / prazos')
                    ->placeholder('—')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('installments')
                    ->label('Parcelas')
                    ->formatStateUsing(fn (int|string $state): string => ((int) $state).'x'),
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
                    ->sortable(),
                Tables\Columns\TextColumn::make('sale.number')
                    ->label('Venda')
                    ->formatStateUsing(fn (int|string|null $state): string => $state !== null ? sprintf('#%04d', (int) $state) : '—')
                    ->placeholder('—')
                    ->toggleable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Status')
                    ->options(SalesOrderStatus::options()),
                Tables\Filters\TrashedFilter::make(),
            ])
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
                    ->modalDescription(fn (SalesOrder $record): string => 'Ao confirmar, o pedido será convertido em venda com todos os itens, prazos e condições de pagamento.')
                    ->visible(fn (SalesOrder $record): bool => (bool) auth()->user()?->can('confirm', $record))
                    ->action(function (SalesOrder $record): void {
                        abort_unless((bool) auth()->user()?->can('confirm', $record), 403);

                        $sale = app(SaleService::class)->confirmOrder($record, auth()->user());

                        Notification::make()
                            ->title('Pedido confirmado')
                            ->body(sprintf('Venda #%04d gerada com sucesso.', $sale->number))
                            ->success()
                            ->send();
                    }),
                Action::make('cancel')
                    ->label('Cancelar pedido')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->iconButton()
                    ->requiresConfirmation()
                    ->visible(fn (SalesOrder $record): bool => (bool) auth()->user()?->can('update', $record)
                        && $record->status === SalesOrderStatus::Draft)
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
