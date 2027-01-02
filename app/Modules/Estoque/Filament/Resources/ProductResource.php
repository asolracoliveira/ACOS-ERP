<?php

namespace App\Modules\Estoque\Filament\Resources;

use App\Filament\Concerns\UsesSentenceCaseLabels;
use App\Filament\Support\MoneyInput;
use App\Modules\Core\Filament\Support\CadastroBulkActions;
use App\Modules\Core\Models\Company;
use App\Modules\Estoque\Enums\ProductKind;
use App\Modules\Estoque\Filament\Resources\ProductResource\Pages;
use App\Modules\Estoque\Models\Product;
use App\Modules\Estoque\Models\ProductBrand;
use App\Modules\Estoque\Models\ProductCategory;
use App\Modules\Estoque\Models\ProductUnit;
use App\Modules\Estoque\Models\StockMovement;
use App\Modules\Estoque\Models\Warehouse;
use App\Modules\Estoque\Services\ProductBarcodeService;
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
use Filament\Support\Enums\Width;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\Rules\Unique;
use Illuminate\Validation\ValidationException;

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

    public static function applyCatalogSearch(Builder $query, string $term): Builder
    {
        $term = trim($term);

        if ($term === '') {
            return $query;
        }

        return $query->where(function (Builder $query) use ($term): void {
            $like = "%{$term}%";

            $query->where('products.sku', 'like', $like)
                ->orWhere('products.name', 'like', $like)
                ->orWhere('products.barcode', 'like', $like)
                ->orWhere('products.description', 'like', $like)
                ->orWhereHas('category', fn (Builder $categoryQuery): Builder => $categoryQuery->where('name', 'like', $like))
                ->orWhereHas('subcategory', fn (Builder $subcategoryQuery): Builder => $subcategoryQuery->where('name', 'like', $like))
                ->orWhereHas('brand', fn (Builder $brandQuery): Builder => $brandQuery->where('name', 'like', $like));
        });
    }

    public static function form(Schema $schema): Schema
    {
        $tenantId = fn (): ?string => Filament::getTenant()?->getKey();

        return $schema
            ->components([
                Section::make('Dados do produto')
                    ->schema([
                        Forms\Components\TextInput::make('sku')
                            ->label('Código')
                            ->placeholder('Ex.: 0001')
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
                            ->columnSpan(self::span(1)),
                        Forms\Components\TextInput::make('name')
                            ->label('Nome do Produto')
                            ->required()
                            ->maxLength(255)
                            ->columnSpan(self::span(5)),
                        Forms\Components\TextInput::make('barcode')
                            ->label('Código de barras')
                            ->maxLength(255)
                            ->suffixAction(
                                Action::make('generateBarcode')
                                    ->label('Gerar código de barras')
                                    ->tooltip('Gerar código de barras')
                                    ->icon(new HtmlString('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true" style="width: 1.25rem; height: 1.25rem;"><path stroke-linecap="round" d="M4 5v14M6.5 5v14M9 5v14M12 5v14M15 5v14M17.5 5v14M20 5v14"/></svg>'))
                                    ->action(function (Set $set): void {
                                        $tenant = Filament::getTenant();

                                        if (! $tenant instanceof Company) {
                                            return;
                                        }

                                        $barcode = app(ProductBarcodeService::class)->generateEan8($tenant);

                                        $set('barcode', $barcode);

                                        Notification::make()
                                            ->title('Código de barras gerado')
                                            ->body($barcode)
                                            ->success()
                                            ->send();
                                    })
                            )
                            ->columnSpan(self::span(2)),
                        Forms\Components\TextInput::make('ncm')
                            ->label('Código NCM')
                            ->maxLength(8)
                            ->columnSpan(self::span(1)),
                        Forms\Components\TextInput::make('cest')
                            ->label('CEST')
                            ->maxLength(7)
                            ->columnSpan(self::span(1)),
                        Forms\Components\Toggle::make('is_active')
                            ->label('Ativo')
                            ->default(true)
                            ->extraFieldWrapperAttributes(['style' => 'display: grid; height: 100%; place-content: center; justify-items: center;'])
                            ->columnSpan(self::span(1)),
                        Forms\Components\TextInput::make('created_at_display')
                            ->label('Data cadastro')
                            ->disabled()
                            ->dehydrated(false)
                            ->formatStateUsing(fn (mixed $record): string => $record instanceof Product && $record->created_at !== null
                                ? $record->created_at->format('d/m/Y')
                                : now()->format('d/m/Y'))
                            ->columnSpan(self::span(1)),
                        Forms\Components\Select::make('kind')
                            ->label('Tipo')
                            ->options(ProductKind::options())
                            ->default(ProductKind::Simple->value)
                            ->required()
                            ->live()
                            ->native(false)
                            ->suffixAction(
                                Action::make('productComposition')
                                    ->label('Composição de produtos e variações')
                                    ->tooltip('Composição de produtos e variações')
                                    ->icon('heroicon-o-squares-2x2')
                                    ->iconButton()
                                    ->color('gray')
                                    ->visible(fn (Get $get): bool => in_array($get('kind'), [
                                        ProductKind::Variable->value,
                                        ProductKind::Kit->value,
                                    ], true))
                                    ->modalHeading('Composição de produtos e variações')
                                    ->modalDescription('Gerencie as variações do produto ou os produtos que compõem o kit.')
                                    ->modalWidth(Width::ThreeExtraLarge)
                                    ->modalSubmitAction(false)
                                    ->modalCancelActionLabel('Fechar')
                                    ->modalContent(fn (mixed $record) => view('filament.resources.products.composition-modal', [
                                        'product' => $record instanceof Product ? $record : null,
                                    ]))
                            )
                            ->columnSpan(self::span(3)),
                        Forms\Components\Select::make('category_id')
                            ->label('Categoria')
                            ->placeholder('Selecione')
                            ->relationship(
                                name: 'category',
                                titleAttribute: 'name',
                                modifyQueryUsing: fn (Builder $query): Builder => $query
                                    ->where('company_id', $tenantId())
                                    ->whereNull('parent_id')
                                    ->orderBy('position')
                                    ->orderBy('name'),
                            )
                            ->searchable()
                            ->preload()
                            ->native(false)
                            ->nullable()
                            ->live()
                            ->afterStateUpdated(fn (Set $set) => $set('subcategory_id', null))
                            ->createOptionForm([
                                Forms\Components\Hidden::make('name')->default('manager'),
                            ])
                            ->createOptionUsing(function (): string {
                                return '';
                            })
                            ->createOptionAction(function (Action $action) use ($tenantId): Action {
                                return $action
                                    ->label('Gerenciar categorias')
                                    ->modalHeading('Categoria de produtos')
                                    ->modalDescription('Crie, edite, reordene, exclua categorias ou crie sub-categorias utilizando até 4 níveis. Arraste as categorias para movê-las entre os níveis.')
                                    ->modalWidth(Width::ThreeExtraLarge)
                                    ->modalSubmitAction(false)
                                    ->modalCancelAction(false)
                                    ->modalContent(fn () => view('filament.resources.products.category-manager-modal', [
                                        'companyId' => $tenantId(),
                                    ]));
                            })
                            ->columnSpan(self::span(2)),
                        Forms\Components\Select::make('subcategory_id')
                            ->label('Subcategoria')
                            ->placeholder('Selecione')
                            ->options(function (Get $get) use ($tenantId): array {
                                $categoryId = $get('category_id');

                                if (blank($categoryId)) {
                                    return [];
                                }

                                return ProductCategory::descendantOptions((string) $tenantId(), (string) $categoryId);
                            })
                            ->searchable()
                            ->preload()
                            ->native(false)
                            ->nullable()
                            ->disabled(fn (Get $get): bool => blank($get('category_id')))
                            ->createOptionForm([
                                Forms\Components\TextInput::make('name')
                                    ->label('Nome da subcategoria')
                                    ->required()
                                    ->maxLength(255),
                            ])
                            ->createOptionUsing(function (array $data, Get $get) use ($tenantId): string {
                                $categoryId = $get('category_id');

                                if (blank($categoryId)) {
                                    throw ValidationException::withMessages([
                                        'category_id' => 'Selecione a categoria antes de cadastrar uma subcategoria.',
                                    ]);
                                }

                                $subcategory = ProductCategory::create([
                                    'company_id' => $tenantId(),
                                    'parent_id' => $categoryId,
                                    'position' => ProductCategory::nextPosition((string) $tenantId(), (string) $categoryId),
                                    'name' => trim((string) $data['name']),
                                    'is_active' => true,
                                ]);

                                return $subcategory->getKey();
                            })
                            ->rule(function (Get $get) use ($tenantId): \Closure {
                                return function (string $attribute, mixed $value, \Closure $fail) use ($get, $tenantId): void {
                                    if (blank($value)) {
                                        return;
                                    }

                                    $categoryId = $get('category_id');

                                    $selected = filled($categoryId)
                                        ? ProductCategory::withTrashed()
                                            ->where('company_id', $tenantId())
                                            ->whereKey($value)
                                            ->first()
                                        : null;

                                    $valid = $selected instanceof ProductCategory
                                        && $selected->isDescendantOf((string) $categoryId);

                                    if (! $valid) {
                                        $fail('Selecione uma subcategoria vinculada à categoria escolhida.');
                                    }
                                };
                            })
                            ->columnSpan(self::span(2)),
                        Forms\Components\Select::make('brand_id')
                            ->label('Marca')
                            ->placeholder('Selecione')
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
                            ->columnSpan(self::span(2)),
                        Forms\Components\Select::make('unit')
                            ->label('Unidade')
                            ->options(fn (): array => ProductUnit::optionsForCompany((string) $tenantId()))
                            ->default('un')
                            ->required()
                            ->searchable()
                            ->native(false)
                            ->selectablePlaceholder(false)
                            ->placeholder('Selecione')
                            ->extraFieldWrapperAttributes(['class' => 'acos-unit-field'])
                            ->createOptionForm([
                                Forms\Components\TextInput::make('name')
                                    ->label('Unidade de medida')
                                    ->placeholder('Ex.: CX')
                                    ->required()
                                    ->maxLength(10),
                            ])
                            ->createOptionUsing(function (array $data) use ($tenantId): string {
                                $name = ProductUnit::normalizeName((string) $data['name']);

                                if ($name === '') {
                                    throw ValidationException::withMessages([
                                        'name' => 'Informe a unidade de medida.',
                                    ]);
                                }

                                $unit = ProductUnit::withTrashed()->firstOrCreate(
                                    ['company_id' => $tenantId(), 'name' => $name],
                                    ['is_active' => true],
                                );

                                if ($unit->trashed()) {
                                    $unit->restore();
                                }

                                return $unit->name;
                            })
                            ->columnSpan(self::span(1)),
                        Forms\Components\Select::make('sell_on_ecommerce')
                            ->label('Vender no e-commerce')
                            ->options([
                                '1' => 'Sim, liberado',
                                '0' => 'Não, bloqueado',
                            ])
                            ->default('0')
                            ->required()
                            ->selectablePlaceholder(false)
                            ->native(false)
                            ->formatStateUsing(fn (mixed $state): string => $state ? '1' : '0')
                            ->dehydrateStateUsing(fn (mixed $state): bool => (string) $state === '1' || $state === true || $state === 1)
                            ->columnSpan(self::span(2)),
                        Forms\Components\Textarea::make('description')
                            ->label('Descrição')
                            ->rows(3)
                            ->columnSpanFull(),
                        Forms\Components\Select::make('supplier_id')
                            ->label('Fornecedor')
                            ->placeholder('Selecione')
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
                        static::moneyField('cost_cents', 'Custo')
                            ->columnSpan(self::span(4)),
                        static::moneyField('price_cents', 'Preço de venda')
                            ->columnSpan(self::span(4)),
                        TextEntry::make('margin_display')
                            ->label('Margem / markup')
                            ->state(fn (Get $get): string => static::marginSummary($get('cost_cents'), $get('price_cents')))
                            ->columnSpan(self::span(4)),
                        Forms\Components\TextInput::make('min_stock')
                            ->label('Estoque mínimo')
                            ->numeric()
                            ->minValue(0)
                            ->default(0)
                            ->columnSpan(self::span(4)),
                        Forms\Components\TextInput::make('current_stock_display')
                            ->label('Estoque atual')
                            ->disabled()
                            ->dehydrated(false)
                            ->formatStateUsing(fn (mixed $record): string => $record instanceof Product
                                ? number_format($record->stockBalance(), 3, ',', '.')
                                : '0,000')
                            ->columnSpan(self::span(4)),
                        Forms\Components\Toggle::make('manages_batches')
                            ->label('Controla lotes')
                            ->default(false)
                            ->columnSpan(self::span(6)),
                        Forms\Components\Toggle::make('manages_serials')
                            ->label('Controla números de série')
                            ->default(false)
                            ->live()
                            ->afterLabel([
                                Action::make('manageUnits')
                                    ->label('Gerenciar unidades')
                                    ->icon('heroicon-o-qr-code')
                                    ->color('gray')
                                    ->outlined()
                                    ->button()
                                    ->visible(fn (Get $get): bool => (bool) $get('manages_serials'))
                                    ->extraAttributes(function (mixed $record): array {
                                        $count = $record instanceof Product ? $record->serials()->count() : 0;

                                        return [
                                            'class' => 'acos-manage-units-btn',
                                            'data-count' => (string) $count,
                                            'aria-label' => 'Gerenciar unidades ('.$count.')',
                                        ];
                                    })
                                    ->modalHeading('Controle de unidades')
                                    ->modalDescription(fn (mixed $record): string => $record instanceof Product
                                        ? $record->name.' · Código '.$record->sku
                                        : '')
                                    ->modalIcon('heroicon-o-qr-code')
                                    ->modalWidth(Width::SevenExtraLarge)
                                    ->extraModalWindowAttributes(['class' => 'acos-units-modal'])
                                    ->modalSubmitAction(false)
                                    ->modalCancelAction(fn (Action $action): Action => $action->label('Concluir')->color('primary'))
                                    ->modalContent(fn (mixed $record) => view('filament.resources.products.units-modal', [
                                        'product' => $record instanceof Product ? $record : null,
                                    ])),
                            ])
                            ->columnSpan(self::span(6)),
                        Forms\Components\Select::make('location_units')
                            ->label('Unidades')
                            ->placeholder('Selecione')
                            ->multiple()
                            ->options(Product::LOCATION_UNITS)
                            ->native(false)
                            ->helperText('Onde o produto fica armazenado (pode marcar mais de uma).')
                            ->columnSpan(self::span(4)),
                        Forms\Components\TextInput::make('location_shelf')
                            ->label('Prateleira / Corredor')
                            ->placeholder('Ex.: A')
                            ->maxLength(255)
                            ->columnSpan(self::span(4)),
                        Forms\Components\TextInput::make('location_number')
                            ->label('Número')
                            ->placeholder('Ex.: 22')
                            ->maxLength(50)
                            ->columnSpan(self::span(4)),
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
            ->searchUsing(fn (Builder $query, string $search): Builder => static::applyCatalogSearch($query, $search))
            ->columnManager(false)
            ->reorderableColumns()
            ->defaultSort('name')
            ->columns([
                Tables\Columns\TextColumn::make('sku')
                    ->label('Código')
                    ->searchable()
                    ->sortable()
                    ->toggleable()
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('name')
                    ->label('Nome do Produto')
                    ->searchable()
                    ->sortable()
                    ->toggleable()
                    ->wrap(),
                Tables\Columns\TextColumn::make('category.name')
                    ->label('Categoria')
                    ->placeholder('—')
                    ->toggleable()
                    ->visibleFrom('lg'),
                Tables\Columns\TextColumn::make('subcategory.name')
                    ->label('Subcategoria')
                    ->placeholder('—')
                    ->toggleable()
                    ->visibleFrom('xl'),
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
                    ->state(fn (Product $record): string => number_format($record->stockBalance(), 3, ',', '.'))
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
