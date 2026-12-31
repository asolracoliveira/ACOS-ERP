<?php

namespace App\Modules\Estoque\Filament\Resources;

use App\Filament\Concerns\UsesSentenceCaseLabels;
use App\Modules\Estoque\Enums\ProductType;
use App\Modules\Estoque\Filament\Resources\StockMovementResource\Pages;
use App\Modules\Estoque\Models\Product;
use App\Modules\Estoque\Models\ProductSerial;
use App\Modules\Estoque\Models\StockMovement;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Facades\Filament;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class StockMovementResource extends Resource
{
    use UsesSentenceCaseLabels;

    protected static ?string $model = StockMovement::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-arrows-right-left';

    protected static string|\UnitEnum|null $navigationGroup = 'Estoque';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'Movimentação';

    protected static ?string $pluralModelLabel = 'Movimentações';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Movimentação')
                    ->schema([
                        Forms\Components\Select::make('type')
                            ->label('Tipo')
                            ->options([
                                StockMovement::TYPE_IN => 'Entrada',
                                StockMovement::TYPE_OUT => 'Saída',
                            ])
                            ->default(StockMovement::TYPE_IN)
                            ->required()
                            ->live()
                            ->native(false),
                        Forms\Components\DateTimePicker::make('occurred_at')
                            ->label('Data/hora')
                            ->default(now())
                            ->seconds(false)
                            ->required(),
                        Forms\Components\Select::make('warehouse_id')
                            ->label('Armazém')
                            ->relationship(
                                name: 'warehouse',
                                titleAttribute: 'name',
                                modifyQueryUsing: fn (Builder $query): Builder => $query
                                    ->where('company_id', Filament::getTenant()?->getKey()),
                            )
                            ->searchable()
                            ->preload()
                            ->required(),
                        Forms\Components\Select::make('product_id')
                            ->label('Produto')
                            ->relationship(
                                name: 'product',
                                titleAttribute: 'name',
                                modifyQueryUsing: fn (Builder $query): Builder => $query
                                    ->where('company_id', Filament::getTenant()?->getKey())
                                    ->where('type', ProductType::Product->value),
                            )
                            ->getOptionLabelFromRecordUsing(
                                fn (Product $record): string => "{$record->sku} — {$record->name}"
                            )
                            ->searchable(['sku', 'name'])
                            ->preload()
                            ->required()
                            ->live()
                            ->afterStateUpdated(function (Set $set): void {
                                $set('product_batch_id', null);
                                $set('product_serial_id', null);
                            }),
                        Forms\Components\Select::make('product_batch_id')
                            ->label('Lote (opcional)')
                            ->relationship(
                                name: 'batch',
                                titleAttribute: 'code',
                                modifyQueryUsing: function (Builder $query, Get $get): Builder {
                                    return $query
                                        ->where('company_id', Filament::getTenant()?->getKey())
                                        ->when(
                                            $get('product_id'),
                                            fn (Builder $query, string $productId): Builder => $query
                                                ->where('product_id', $productId),
                                        );
                                },
                            )
                            ->searchable()
                            ->preload()
                            ->nullable()
                            ->helperText('Obrigatório quando o produto controla lotes.'),
                        Forms\Components\Select::make('product_serial_id')
                            ->label('Número de série (opcional)')
                            ->relationship(
                                name: 'serial',
                                titleAttribute: 'serial_number',
                                modifyQueryUsing: function (Builder $query, Get $get): Builder {
                                    return $query
                                        ->where('company_id', Filament::getTenant()?->getKey())
                                        ->when(
                                            $get('product_id'),
                                            fn (Builder $query, string $productId): Builder => $query
                                                ->where('product_id', $productId),
                                        )
                                        ->when(
                                            $get('type') === StockMovement::TYPE_OUT,
                                            fn (Builder $query): Builder => $query
                                                ->where('status', ProductSerial::STATUS_IN_STOCK),
                                        );
                                },
                            )
                            ->searchable()
                            ->preload()
                            ->nullable()
                            ->live()
                            ->afterStateUpdated(fn (Set $set, ?string $state) => filled($state) ? $set('quantity', 1) : null)
                            ->helperText('Obrigatório quando o produto controla séries; a saída marca a série como vendida.'),
                        Forms\Components\TextInput::make('quantity')
                            ->label('Quantidade')
                            ->numeric()
                            ->step(0.001)
                            ->minValue(0.001)
                            ->default(1)
                            ->required()
                            ->helperText('Séries controladas exigem quantidade 1.'),
                        Forms\Components\TextInput::make('unit_cost_cents')
                            ->label('Custo unitário')
                            ->numeric()
                            ->minValue(0)
                            ->default(0)
                            ->visible(fn (Get $get): bool => $get('type') === StockMovement::TYPE_IN)
                            ->helperText('Valor em centavos (entradas).'),
                        Forms\Components\Textarea::make('notes')
                            ->label('Observações')
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('occurred_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('occurred_at')
                    ->label('Data/hora')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
                Tables\Columns\TextColumn::make('type')
                    ->label('Tipo')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => StockMovement::typeOptions()[$state] ?? (string) $state)
                    ->color(fn (?string $state): string => StockMovement::typeColor($state)),
                Tables\Columns\TextColumn::make('product.sku')
                    ->label('SKU')
                    ->searchable()
                    ->sortable()
                    ->visibleFrom('xl'),
                Tables\Columns\TextColumn::make('product.name')
                    ->label('Produto')
                    ->searchable()
                    ->wrap(),
                Tables\Columns\TextColumn::make('warehouse.name')
                    ->label('Armazém')
                    ->searchable()
                    ->sortable()
                    ->visibleFrom('xl'),
                Tables\Columns\TextColumn::make('quantity')
                    ->label('Quantidade')
                    ->numeric(decimalPlaces: 3)
                    ->sortable(),
                Tables\Columns\TextColumn::make('serial.serial_number')
                    ->label('Série')
                    ->placeholder('—')
                    ->visibleFrom('2xl')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('unit_cost_cents')
                    ->label('Custo unitário')
                    ->money('BRL', divideBy: 100)
                    ->placeholder('—')
                    ->visibleFrom('xl')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('notes')
                    ->label('Observações')
                    ->limit(40)
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('type')
                    ->label('Tipo')
                    ->options(StockMovement::typeOptions()),
                Tables\Filters\TrashedFilter::make(),
            ])
            ->recordActions([
                DeleteAction::make(),
                RestoreAction::make(),
                ForceDeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateIcon('heroicon-o-arrows-right-left')
            ->emptyStateHeading('Nenhuma movimentação registrada')
            ->emptyStateDescription('Registre entradas, saídas e transferências para acompanhar o estoque.');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListStockMovements::route('/'),
            'create' => Pages\CreateStockMovement::route('/create'),
        ];
    }
}
