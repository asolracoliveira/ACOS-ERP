<?php

namespace App\Modules\Vendas\Filament\Resources;

use App\Filament\Concerns\UsesSentenceCaseLabels;
use App\Modules\Core\Models\Company;
use App\Modules\Financeiro\Enums\CardFeeBearer;
use App\Modules\Financeiro\Models\PaymentMethod;
use App\Modules\Vendas\Enums\SaleItemType;
use App\Modules\Vendas\Filament\Resources\SaleResource\Pages;
use App\Modules\Vendas\Models\Sale;
use Filament\Actions\ViewAction;
use Filament\Facades\Filament;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class SaleResource extends Resource
{
    use UsesSentenceCaseLabels;

    protected static ?string $model = Sale::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-shopping-cart';

    protected static string|\UnitEnum|null $navigationGroup = 'Vendas';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'Venda';

    protected static ?string $pluralModelLabel = 'Vendas';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Dados da venda')
                    ->schema([
                        TextEntry::make('number')
                            ->label('Venda')
                            ->formatStateUsing(fn (int|string $state): string => sprintf('#%04d', (int) $state)),
                        TextEntry::make('sales_order_number')
                            ->label('Pedido de origem')
                            ->formatStateUsing(fn (int|string|null $state): string => $state !== null ? sprintf('#%04d', (int) $state) : '—'),
                        TextEntry::make('confirmed_at')
                            ->label('Confirmada em')
                            ->dateTime('d/m/Y H:i'),
                        TextEntry::make('customer.name')
                            ->label('Cliente'),
                        TextEntry::make('seller.name')
                            ->label('Vendedor')
                            ->placeholder('—'),
                        TextEntry::make('issue_date')
                            ->label('Data do pedido')
                            ->date('d/m/Y'),
                        TextEntry::make('sale_time')
                            ->label('Hora da venda')
                            ->placeholder('—'),
                    ])
                    ->columns(3),
                Section::make('Condições da negociação')
                    ->schema([
                        TextEntry::make('paymentMethod.name')
                            ->label('Forma de pagamento')
                            ->placeholder('—'),
                        TextEntry::make('acquirer.name')
                            ->label('Adquirente')
                            ->placeholder('—'),
                        TextEntry::make('cardBrand.name')
                            ->label('Bandeira')
                            ->placeholder('—'),
                        TextEntry::make('acquirer_nsu')
                            ->label('Identificador/NSU da adquirente')
                            ->placeholder('—'),
                        TextEntry::make('payment_terms')
                            ->label('Condições / prazos de pagamento')
                            ->placeholder('—'),
                        TextEntry::make('installments')
                            ->label('Parcelas')
                            ->formatStateUsing(fn (int|string $state): string => ((int) $state).'x'),
                        TextEntry::make('first_due_date')
                            ->label('1º vencimento')
                            ->date('d/m/Y')
                            ->placeholder('—'),
                        TextEntry::make('interval_days')
                            ->label('Intervalo entre parcelas')
                            ->formatStateUsing(fn (int|string $state): string => ((int) $state).' dias'),
                        TextEntry::make('expected_delivery_date')
                            ->label('Prazo de entrega')
                            ->date('d/m/Y')
                            ->placeholder('—'),
                        TextEntry::make('products_total_cents')
                            ->label('Total em produtos')
                            ->money('BRL', divideBy: 100),
                        TextEntry::make('services_total_cents')
                            ->label('Total em serviços')
                            ->money('BRL', divideBy: 100),
                        TextEntry::make('discount_cents')
                            ->label('Desconto')
                            ->money('BRL', divideBy: 100),
                        TextEntry::make('total_cents')
                            ->label('Total da venda')
                            ->money('BRL', divideBy: 100),
                        TextEntry::make('negotiation_notes')
                            ->label('Informações da negociação')
                            ->placeholder('—')
                            ->columnSpanFull(),
                    ])
                    ->columns(3),
                Section::make('Conciliação de cartões')
                    ->columnSpanFull()
                    ->visible(fn (?Sale $record): bool => $record !== null && $record->cardReconciliations()->exists())
                    ->schema([
                        RepeatableEntry::make('cardReconciliations')
                            ->hiddenLabel()
                            ->schema([
                                TextEntry::make('acquirer.name')
                                    ->label('Adquirente')
                                    ->placeholder('—'),
                                TextEntry::make('cardBrand.name')
                                    ->label('Bandeira')
                                    ->placeholder('—'),
                                TextEntry::make('total_installments')
                                    ->label('Parcelas')
                                    ->formatStateUsing(fn (int|string $state): string => ((int) $state).'x'),
                                TextEntry::make('expected_compensation_date')
                                    ->label('Compensação prevista')
                                    ->date('d/m/Y')
                                    ->placeholder('—'),
                                TextEntry::make('expected_gross_amount_cents')
                                    ->label('Bruto previsto')
                                    ->money('BRL', divideBy: 100),
                                TextEntry::make('expected_fee_amount_cents')
                                    ->label('Taxa prevista')
                                    ->money('BRL', divideBy: 100),
                                TextEntry::make('expected_fee_percent')
                                    ->label('Taxa prevista (%)')
                                    ->formatStateUsing(fn (mixed $state): string => $state !== null ? number_format((float) $state, 2, ',', '.').'%' : '—'),
                                TextEntry::make('fee_bearer')
                                    ->label('Quem paga')
                                    ->formatStateUsing(fn (?CardFeeBearer $state): string => $state?->label() ?? '—'),
                                TextEntry::make('expected_net_amount_cents')
                                    ->label('Líquido previsto')
                                    ->money('BRL', divideBy: 100),
                                TextEntry::make('status')
                                    ->label('Status')
                                    ->formatStateUsing(fn (mixed $state): string => is_object($state) && method_exists($state, 'label') ? $state->label() : '—'),
                            ])
                            ->columns(4),
                    ]),
                Section::make('Itens da venda')
                    ->columnSpanFull()
                    ->schema([
                        RepeatableEntry::make('items')
                            ->hiddenLabel()
                            ->schema([
                                TextEntry::make('type')
                                    ->label('Tipo')
                                    ->formatStateUsing(fn (?SaleItemType $state): string => $state?->label() ?? '—'),
                                TextEntry::make('description')
                                    ->label('Descrição'),
                                TextEntry::make('quantity')
                                    ->label('Quantidade'),
                                TextEntry::make('unit_price_cents')
                                    ->label('Valor unitário')
                                    ->money('BRL', divideBy: 100),
                                TextEntry::make('subtotal_cents')
                                    ->label('Subtotal')
                                    ->money('BRL', divideBy: 100),
                            ])
                            ->columns(5),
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
                Tables\Columns\TextColumn::make('sales_order_number')
                    ->label('Pedido')
                    ->formatStateUsing(fn (int|string|null $state): string => $state !== null ? sprintf('#%04d', (int) $state) : '—')
                    ->placeholder('—')
                    ->visibleFrom('lg'),
                Tables\Columns\TextColumn::make('customer.name')
                    ->label('Cliente')
                    ->searchable()
                    ->wrap(),
                Tables\Columns\TextColumn::make('seller.name')
                    ->label('Vendedor')
                    ->placeholder('—')
                    ->wrap()
                    ->visibleFrom('lg')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('issue_date')
                    ->label('Data')
                    ->date('d/m/Y')
                    ->sortable()
                    ->visibleFrom('md'),
                Tables\Columns\TextColumn::make('paymentMethod.name')
                    ->label('Forma de pagamento')
                    ->placeholder('—')
                    ->wrap()
                    ->visibleFrom('xl'),
                Tables\Columns\TextColumn::make('payment_terms')
                    ->label('Condições / prazos')
                    ->placeholder('—')
                    ->wrap()
                    ->visibleFrom('xl')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('installments')
                    ->label('Parcelas')
                    ->formatStateUsing(fn (int|string $state): string => ((int) $state).'x')
                    ->visibleFrom('md'),
                Tables\Columns\TextColumn::make('first_due_date')
                    ->label('1º vencimento')
                    ->date('d/m/Y')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('total_cents')
                    ->label('Total')
                    ->money('BRL', divideBy: 100)
                    ->sortable(),
                Tables\Columns\TextColumn::make('confirmed_at')
                    ->label('Confirmada em')
                    ->dateTime('d/m/Y H:i')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('payment_method_id')
                    ->label('Forma de pagamento')
                    ->options(fn (): array => Filament::getTenant() instanceof Company
                        ? PaymentMethod::orderedOptions(Filament::getTenant(), onlyActive: false)
                        : []),
                Tables\Filters\TrashedFilter::make(),
            ])
            ->recordActions([
                ViewAction::make()
                    ->label('Ver detalhes')
                    ->iconButton(),
            ])
            ->emptyStateIcon('heroicon-o-shopping-cart')
            ->emptyStateHeading('Nenhuma venda registrada')
            ->emptyStateDescription('Confirme um pedido de venda para gerar automaticamente a venda com todos os dados da negociação.');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSales::route('/'),
            'view' => Pages\ViewSale::route('/{record}'),
        ];
    }
}
