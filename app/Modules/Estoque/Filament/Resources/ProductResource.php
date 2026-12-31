<?php

namespace App\Modules\Estoque\Filament\Resources;

use App\Filament\Concerns\UsesSentenceCaseLabels;
use App\Filament\Support\MoneyInput;
use App\Modules\Core\Filament\Support\CadastroBulkActions;
use App\Modules\Core\Models\Company;
use App\Modules\Estoque\Enums\ProductType;
use App\Modules\Estoque\Filament\Resources\ProductResource\Pages;
use App\Modules\Estoque\Models\Product;
use App\Modules\Estoque\Models\ProductBrand;
use App\Modules\Estoque\Models\ProductCategory;
use App\Modules\Estoque\Models\StockMovement;
use App\Modules\Estoque\Models\Warehouse;
use App\Modules\Estoque\Services\Stock\StockMovementService;
use App\Support\Money;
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
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rules\Unique;

class ProductResource extends Resource
{
    use UsesSentenceCaseLabels;

    protected static ?string $model = Product::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-cube';

    protected static string|\UnitEnum|null $navigationGroup = 'Estoque';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'Produto';

    protected static ?string $pluralModelLabel = 'Produtos';

    /**
     * @return array<string, int|string>
     */
    protected static function span(int $lg, int $sm = 6): array
    {
        return ['default' => 12, 'sm' => $sm, 'lg' => $lg];
    }

    protected static function moneyField(string $name, string $label): Forms\Components\TextInput
    {
        return Forms\Components\TextInput::make($name)
            ->label($label)
            ->prefix('R$')
            ->inputMode('decimal')
            ->placeholder('0,00')
            ->default(0)
            ->required()
            ->formatStateUsing(fn (mixed $state): string => Money::formatCents(
                Money::toCents(is_float($state) || is_int($state) || is_string($state) ? $state : 0)
            ))
            ->dehydrateStateUsing(fn (mixed $state): string => number_format(
                Money::toCents(is_float($state) || is_int($state) || is_string($state) ? $state : 0) / 100,
                2,
                '.',
                '',
            ))
            ->live(onBlur: true);
    }

    public static function marginSummary(mixed $costState, mixed $priceState): string
    {
        $costCents = is_int($costState)
            ? $costState
            : Money::toCents(is_string($costState) || is_float($costState) ? $costState : 0);
        $priceCents = is_int($priceState)
            ? $priceState
            : Money::toCents(is_string($priceState) || is_float($priceState) ? $priceState : 0);

        if ($priceCents <= 0) {
            return '—';
        }

        $margin = round((($priceCents - $costCents) / $priceCents) * 100, 1);

        $summary = 'Margem '.number_format($margin, 1, ',', '.').'%';

        if ($costCents > 0) {
            $markup = round((($priceCents - $costCents) / $costCents) * 100, 1);
            $summary .= ' · Markup '.number_format($markup, 1, ',', '.').'%';
        }

        return $summary;
    }

    public static function form(Schema $schema): Schema
    {
        $tenantId = fn (): ?string => Filament::getTenant()?->getKey();

        $isStockProduct = fn (Get $get): bool => $get('type') !== ProductType::Service->value;

        return $schema
            ->components([
                Section::make('Dados do produto')
                    ->schema([
                        Forms\Components\TextInput::make('sku')
                            ->label('SKU')
                            ->placeholder('Automático (ex.: 0001)')
                            ->maxLength(30)
                            ->regex('/^\d{4,}$/')
                            ->validationMessages([
                                'regex' => 'O código deve conter somente números, com pelo menos 4 dígitos (ex.: 0001).',
                            ])
                            ->unique(
                                ignoreRecord: true,
                                modifyRuleUsing: function (Unique $rule) use ($tenantId): Unique {
                                    $tenant = $tenantId();

                                    return $tenant ? $rule->where('company_id', $tenant) : $rule;
                                },
                            )
                            ->columnSpan(self::span(2)),
                        Forms\Components\Select::make('type')
                            ->label('Tipo')
                            ->options(ProductType::options())
                            ->default(ProductType::Product->value)
                            ->required()
                            ->live()
                            ->native(false)
                            ->afterStateUpdated(function (Set $set, ?string $state): void {
                                if ($state !== ProductType::Service->value) {
                                    return;
                                }

                                $set('manages_batches', false);
                                $set('manages_serials', false);
                                $set('min_stock', 0);
                                $set('location_units', []);
                                $set('location_shelf', null);
                                $set('location_number', null);
                            })
                            ->columnSpan(self::span(2)),
                        Forms\Components\TextInput::make('name')
                            ->label('Nome')
                            ->required()
                            ->maxLength(255)
                            ->columnSpan(self::span(6)),
                        Forms\Components\Toggle::make('is_active')
                            ->label('Ativo')
                            ->default(true)
                            ->columnSpan(self::span(2)),
                        Forms\Components\Select::make('category_id')
                            ->label('Categoria')
                            ->relationship(
                                name: 'category',
                                titleAttribute: 'name',
                                modifyQueryUsing: fn (Builder $query): Builder => $query
                                    ->where('company_id', $tenantId())
                                    ->orderBy('name'),
                            )
                            ->searchable()
                            ->preload()
                            ->native(false)
                            ->nullable()
                            ->createOptionForm([
                                Forms\Components\TextInput::make('name')
                                    ->label('Nome da categoria')
                                    ->required()
                                    ->maxLength(255),
                            ])
                            ->createOptionUsing(function (array $data) use ($tenantId): string {
                                $category = ProductCategory::create([
                                    'company_id' => $tenantId(),
                                    'name' => trim((string) $data['name']),
                                    'is_active' => true,
                                ]);

                                return $category->getKey();
                            })
                            ->columnSpan(self::span(3)),
                        Forms\Components\Select::make('brand_id')
                            ->label('Marca')
                            ->relationship(
                                name: 'brand',
                                titleAttribute: 'name',
                                modifyQueryUsing: fn (Builder $query): Builder => $query
                                    ->where('company_id', $tenantId())
                                    ->orderBy('name'),
                            )
                            ->searchable()
                            ->preload()
                            ->native(false)
                            ->nullable()
                            ->createOptionForm([
                                Forms\Components\TextInput::make('name')
                                    ->label('Nome da marca')
                                    ->required()
                                    ->maxLength(255),
                            ])
                            ->createOptionUsing(function (array $data) use ($tenantId): string {
                                $brand = ProductBrand::create([
                                    'company_id' => $tenantId(),
                                    'name' => trim((string) $data['name']),
                                    'is_active' => true,
                                ]);

                                return $brand->getKey();
                            })
                            ->columnSpan(self::span(3)),
                        Forms\Components\Select::make('supplier_id')
                            ->label('Fornecedor')
                            ->relationship(
                                name: 'supplier',
                                titleAttribute: 'name',
                                modifyQueryUsing: fn (Builder $query): Builder => $query
                                    ->where('company_id', $tenantId())
                                    ->orderBy('name'),
                            )
                            ->searchable()
                            ->preload()
                            ->native(false)
                            ->nullable()
                            ->columnSpan(self::span(4)),
                        Forms\Components\TextInput::make('unit')
                            ->label('Unidade')
                            ->default('un')
                            ->required()
                            ->maxLength(10)
                            ->datalist(['UN', 'KG', 'G', 'L', 'ML', 'CX', 'PC', 'M', 'M²', 'M³', 'DZ', 'PAR'])
                            ->columnSpan(self::span(2)),
                        Forms\Components\TextInput::make('barcode')
                            ->label('Código de barras')
                            ->maxLength(255)
                            ->columnSpan(self::span(4)),
                        Forms\Components\TextInput::make('ncm')
                            ->label('NCM')
                            ->maxLength(8)
                            ->visible($isStockProduct)
                            ->columnSpan(self::span(2)),
                        Forms\Components\TextInput::make('cest')
                            ->label('CEST')
                            ->maxLength(7)
                            ->visible($isStockProduct)
                            ->columnSpan(self::span(2)),
                        Forms\Components\Toggle::make('manages_batches')
                            ->label('Controla lotes')
                            ->default(false)
                            ->visible($isStockProduct)
                            ->columnSpan(self::span(2)),
                        Forms\Components\Toggle::make('manages_serials')
                            ->label('Controla números de série')
                            ->default(false)
                            ->helperText('Ative e salve para gerenciar o Controle de unidades abaixo.')
                            ->visible($isStockProduct)
                            ->columnSpan(self::span(2)),
                        static::moneyField('cost_cents', 'Custo')
                            ->columnSpan(self::span(3)),
                        static::moneyField('price_cents', 'Preço de venda')
                            ->columnSpan(self::span(3)),
                        TextEntry::make('margin_display')
                            ->label('Margem / markup')
                            ->state(fn (Get $get): string => static::marginSummary($get('cost_cents'), $get('price_cents')))
                            ->columnSpan(self::span(3)),
                        Forms\Components\TextInput::make('min_stock')
                            ->label('Estoque mínimo')
                            ->numeric()
                            ->minValue(0)
                            ->default(0)
                            ->visible($isStockProduct)
                            ->columnSpan(self::span(3)),
                        Forms\Components\Select::make('location_units')
                            ->label('Unidades')
                            ->multiple()
                            ->options(Product::LOCATION_UNITS)
                            ->native(false)
                            ->visible($isStockProduct)
                            ->helperText('Onde o produto fica armazenado (pode marcar mais de uma).')
                            ->columnSpan(self::span(4)),
                        Forms\Components\TextInput::make('location_shelf')
                            ->label('Prateleira / Corredor')
                            ->placeholder('Ex.: A')
                            ->maxLength(255)
                            ->visible($isStockProduct)
                            ->columnSpan(self::span(4)),
                        Forms\Components\TextInput::make('location_number')
                            ->label('Número')
                            ->placeholder('Ex.: 22')
                            ->maxLength(50)
                            ->visible($isStockProduct)
                            ->columnSpan(self::span(2)),
                        Forms\Components\TextInput::make('current_stock_display')
                            ->label('Estoque atual')
                            ->disabled()
                            ->dehydrated(false)
                            ->formatStateUsing(fn (mixed $record): string => $record instanceof Product
                                ? number_format($record->stockBalance(), 3, ',', '.')
                                : '0,000')
                            ->visible($isStockProduct)
                            ->columnSpan(self::span(2)),
                        Forms\Components\Textarea::make('description')
                            ->label('Descrição')
                            ->rows(3)
                            ->columnSpanFull(),
                    ])
                    ->columns(12)
                    ->dense()
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->stackedOnMobile()
            ->searchable(false)
            ->columnManager(false)
            ->reorderableColumns()
            ->defaultSort('name')
            ->columns([
                Tables\Columns\TextColumn::make('sku')
                    ->label('SKU')
                    ->searchable()
                    ->sortable()
                    ->toggleable()
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('name')
                    ->label('Nome')
                    ->searchable()
                    ->sortable()
                    ->toggleable()
                    ->wrap(),
                Tables\Columns\TextColumn::make('type')
                    ->label('Tipo')
                    ->badge()
                    ->formatStateUsing(fn (?ProductType $state): string => $state?->label() ?? 'Produto')
                    ->color(fn (?ProductType $state): string => $state === ProductType::Service ? 'warning' : 'info')
                    ->toggleable()
                    ->visibleFrom('md'),
                Tables\Columns\TextColumn::make('category.name')
                    ->label('Categoria')
                    ->placeholder('—')
                    ->toggleable()
                    ->visibleFrom('lg'),
                Tables\Columns\TextColumn::make('brand.name')
                    ->label('Marca')
                    ->placeholder('—')
                    ->toggleable()
                    ->visibleFrom('xl'),
                Tables\Columns\TextColumn::make('unit')
                    ->label('Unidade')
                    ->toggleable()
                    ->visibleFrom('xl'),
                Tables\Columns\TextColumn::make('price_cents')
                    ->label('Preço')
                    ->money('BRL')
                    ->sortable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('cost_cents')
                    ->label('Custo')
                    ->money('BRL')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->visibleFrom('2xl'),
                Tables\Columns\TextColumn::make('margin')
                    ->label('Margem')
                    ->state(fn (Product $record): string => $record->marginPercent() !== null
                        ? number_format($record->marginPercent(), 1, ',', '.').'%'
                        : '—')
                    ->toggleable()
                    ->visibleFrom('xl'),
                Tables\Columns\TextColumn::make('stock_balance')
                    ->label('Estoque')
                    ->state(fn (Product $record): string => $record->tracksStock()
                        ? number_format($record->stockBalance(), 3, ',', '.')
                        : '—')
                    ->description(fn (Product $record): ?string => $record->isLowStock() ? 'Estoque baixo' : null)
                    ->color(fn (Product $record): string => $record->isLowStock() ? 'danger' : 'gray')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('min_stock')
                    ->label('Mínimo')
                    ->numeric(decimalPlaces: 3)
                    ->toggleable()
                    ->visibleFrom('xl'),
                Tables\Columns\IconColumn::make('is_active')
                    ->label('Ativo')
                    ->boolean()
                    ->toggleable()
                    ->visibleFrom('lg'),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Criado em')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->recordActions([
                Action::make('adjustStock')
                    ->label('Ajustar estoque')
                    ->icon('heroicon-o-arrows-up-down')
                    ->iconButton()
                    ->visible(fn (Product $record): bool => ! $record->trashed()
                        && $record->tracksStock()
                        && (bool) auth()->user()?->can('update', $record))
                    ->modalHeading(fn (Product $record): string => 'Ajustar estoque — '.$record->name)
                    ->modalSubmitActionLabel('Registrar movimentação')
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
                        Forms\Components\Select::make('warehouse_id')
                            ->label('Armazém / Unidade')
                            ->options(function (): array {
                                $company = Filament::getTenant();

                                if ($company instanceof Company) {
                                    Warehouse::ensureDefaults($company);
                                }

                                return Warehouse::query()
                                    ->where('company_id', Filament::getTenant()?->getKey())
                                    ->orderByRaw("CASE WHEN code = 'MATRIZ' THEN 0 WHEN code = 'FILIAL' THEN 1 ELSE 2 END")
                                    ->orderBy('name')
                                    ->pluck('name', 'id')
                                    ->all();
                            })
                            ->default(function (): ?string {
                                $company = Filament::getTenant();

                                if (! $company instanceof Company) {
                                    return null;
                                }

                                Warehouse::ensureDefaults($company);

                                return Warehouse::query()
                                    ->where('company_id', $company->getKey())
                                    ->orderByRaw("CASE WHEN code = 'MATRIZ' THEN 0 WHEN code = 'FILIAL' THEN 1 ELSE 2 END")
                                    ->value('id');
                            })
                            ->required()
                            ->native(false),
                        Forms\Components\TextInput::make('quantity')
                            ->label('Quantidade')
                            ->numeric()
                            ->step(0.001)
                            ->minValue(0.001)
                            ->default(1)
                            ->required(),
                        MoneyInput::make('unit_cost_cents', 'Custo unitário (opcional)')
                            ->default(0)
                            ->visible(fn (Get $get): bool => $get('type') === StockMovement::TYPE_IN),
                        Forms\Components\Textarea::make('notes')
                            ->label('Observações')
                            ->rows(2)
                            ->columnSpanFull(),
                    ])
                    ->action(function (Product $record, array $data): void {
                        $company = Company::query()->findOrFail($record->company_id);

                        app(StockMovementService::class)->register($company, [
                            'warehouse_id' => (string) $data['warehouse_id'],
                            'product_id' => $record->getKey(),
                            'type' => (string) $data['type'],
                            'quantity' => $data['quantity'],
                            'unit_cost_cents' => ($data['type'] ?? null) === StockMovement::TYPE_IN
                                ? (int) ($data['unit_cost_cents'] ?? 0)
                                : null,
                            'notes' => $data['notes'] ?? null,
                            'occurred_at' => now(),
                        ]);

                        Notification::make()
                            ->title('Estoque ajustado')
                            ->body(sprintf(
                                '%s: saldo atual %s %s.',
                                $record->name,
                                number_format($record->fresh()->stockBalance(), 3, ',', '.'),
                                $record->unit,
                            ))
                            ->success()
                            ->send();
                    }),
                EditAction::make()
                    ->iconButton()
                    ->color('warning'),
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
                    ...CadastroBulkActions::toggle('Produto', 'Produtos'),
                    DeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateIcon('heroicon-o-cube')
            ->emptyStateHeading('Nenhum produto cadastrado')
            ->emptyStateDescription('Cadastre produtos e serviços para usar no estoque, nas vendas e nas ordens de serviço.');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProducts::route('/'),
            'create' => Pages\CreateProduct::route('/create'),
            'edit' => Pages\EditProduct::route('/{record}/edit'),
        ];
    }
}
