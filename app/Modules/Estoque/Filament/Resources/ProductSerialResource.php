<?php

namespace App\Modules\Estoque\Filament\Resources;

use App\Filament\Concerns\UsesSentenceCaseLabels;
use App\Modules\Estoque\Filament\Resources\ProductSerialResource\Pages;
use App\Modules\Estoque\Models\Product;
use App\Modules\Estoque\Models\ProductSerial;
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
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Unique;

class ProductSerialResource extends Resource
{
    use UsesSentenceCaseLabels;

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $model = ProductSerial::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-qr-code';

    protected static string|\UnitEnum|null $navigationGroup = 'Estoque';

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'Número de série';

    protected static ?string $pluralModelLabel = 'Números de série';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Número de série')
                    ->schema([
                        Forms\Components\Select::make('product_id')
                            ->label('Produto')
                            ->relationship(
                                name: 'product',
                                titleAttribute: 'name',
                                modifyQueryUsing: fn (Builder $query): Builder => $query
                                    ->where('company_id', Filament::getTenant()?->getKey()),
                            )
                            ->getOptionLabelFromRecordUsing(
                                fn (Product $record): string => "{$record->sku} — {$record->name}"
                            )
                            ->searchable(['sku', 'name'])
                            ->preload()
                            ->required()
                            ->live()
                            ->afterStateUpdated(fn (Set $set) => $set('product_batch_id', null)),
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
                            ->nullable(),
                        Forms\Components\TextInput::make('serial_number')
                            ->label('Número de série')
                            ->required()
                            ->maxLength(64)
                            ->helperText('Aceita letras, números, ponto, hífen, barra e sublinhado. O valor é salvo em maiúsculas.')
                            ->rules(['regex:/^[A-Za-z0-9._\/-]+$/'])
                            ->dehydrateStateUsing(
                                fn (?string $state): ?string => filled($state)
                                    ? Str::upper(trim($state))
                                    : null
                            )
                            ->unique(
                                ignoreRecord: true,
                                modifyRuleUsing: function (Unique $rule): Unique {
                                    $tenant = Filament::getTenant();

                                    return $tenant
                                        ? $rule->where('company_id', $tenant->getKey())
                                        : $rule;
                                },
                            )
                            ->extraInputAttributes([
                                'class' => 'uppercase',
                                'autocomplete' => 'off',
                                'spellcheck' => 'false',
                            ]),
                        Forms\Components\Select::make('status')
                            ->label('Status')
                            ->options(ProductSerial::statusOptions())
                            ->default(ProductSerial::STATUS_IN_STOCK)
                            ->required()
                            ->native(false)
                            ->selectablePlaceholder(false),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->stackedOnMobile()
            ->columns([
                Tables\Columns\TextColumn::make('serial_number')
                    ->label('Número de série')
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->wrap(),
                Tables\Columns\TextColumn::make('product.sku')
                    ->label('Código')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('product.name')
                    ->label('Produto')
                    ->searchable()
                    ->wrap(),
                Tables\Columns\TextColumn::make('batch.code')
                    ->label('Lote')
                    ->placeholder('—')
                    ->visibleFrom('xl')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => ProductSerial::statusLabel($state))
                    ->color(fn (?string $state): string => ProductSerial::statusColor($state)),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Criado em')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make(),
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
            ->emptyStateIcon('heroicon-o-qr-code')
            ->emptyStateHeading('Nenhum número de série registrado')
            ->emptyStateDescription('Os números de série permitem rastrear itens serializados no estoque.');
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
            'index' => Pages\ListProductSerials::route('/'),
            'create' => Pages\CreateProductSerial::route('/create'),
            'edit' => Pages\EditProductSerial::route('/{record}/edit'),
        ];
    }
}
