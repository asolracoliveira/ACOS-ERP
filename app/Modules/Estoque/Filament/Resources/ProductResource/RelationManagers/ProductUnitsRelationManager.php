<?php

namespace App\Modules\Estoque\Filament\Resources\ProductResource\RelationManagers;

use App\Filament\Support\MoneyReais;
use App\Modules\Core\Models\Supplier;
use App\Modules\Estoque\Models\Product;
use App\Modules\Estoque\Models\ProductSerial;
use App\Modules\Estoque\Services\ProductUnitService;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Enums\Width;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ProductUnitsRelationManager extends RelationManager
{
    protected static string $relationship = 'serials';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return 'Controle de unidades';
    }

    public function table(Table $table): Table
    {
        return $table
            ->searchPlaceholder('Pesquisar por série, código ACOtech, fornecedor, nota, lote ou localização')
            ->searchUsing(function (Builder $query, string $search): Builder {
                $like = "%{$search}%";

                return $query->where(function (Builder $query) use ($like): void {
                    $query->where('product_serials.serial_number', 'like', $like)
                        ->orWhere('product_serials.acotech_code', 'like', $like)
                        ->orWhere('product_serials.invoice_number', 'like', $like)
                        ->orWhere('product_serials.location', 'like', $like)
                        ->orWhereHas('supplier', fn (Builder $supplierQuery): Builder => $supplierQuery->where('name', 'like', $like))
                        ->orWhereHas('batch', fn (Builder $batchQuery): Builder => $batchQuery->where('code', 'like', $like));
                });
            })
            ->header(fn () => view('filament.resources.products.units-summary', [
                'counts' => $this->unitCounts(),
            ]))
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('acotech_code')
                    ->label('Código ACOtech')
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('serial_number')
                    ->label('Número de série')
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->wrap()
                    ->description(fn (ProductSerial $record): string => ProductSerial::conditionLabel($record->condition)),
                Tables\Columns\TextColumn::make('status')
                    ->label('Situação')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => ProductSerial::statusLabel($state))
                    ->color(fn (?string $state): string => ProductSerial::statusColor($state)),
                Tables\Columns\TextColumn::make('supplier.name')
                    ->label('Origem')
                    ->placeholder('—')
                    ->description(fn (ProductSerial $record): ?string => filled($record->invoice_number) ? 'NF '.$record->invoice_number : null)
                    ->wrap(),
                Tables\Columns\TextColumn::make('purchased_at')
                    ->label('Compra / garantia')
                    ->date('d/m/Y')
                    ->placeholder('—')
                    ->description(fn (ProductSerial $record): ?string => $record->warranty_until !== null
                        ? 'Garantia: '.$record->warranty_until->format('d/m/Y')
                        : null),
                Tables\Columns\TextColumn::make('location')
                    ->label('Localização')
                    ->formatStateUsing(fn (?string $state, ProductSerial $record): string => $record->locationDisplay())
                    ->placeholder('—')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('tracking')
                    ->label('Rastreamento')
                    ->state(fn (ProductSerial $record): string => $record->trackingLabel())
                    ->toggleable(),
                Tables\Columns\TextColumn::make('batch.code')
                    ->label('Lote')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Criado em')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Situação')
                    ->options(ProductSerial::statusOptions())
                    ->native(false),
            ])
            ->toolbarActions([
                Action::make('createUnit')
                    ->label('Nova unidade')
                    ->icon('heroicon-o-plus')
                    ->visible(fn (): bool => $this->canManageUnits())
                    ->modalHeading('Nova unidade')
                    ->modalDescription('Informe o número de série do fabricante ou deixe em branco para gerar um número interno (INT-000001, INT-000002…).')
                    ->modalSubmitActionLabel('Salvar unidade')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                Forms\Components\TextInput::make('serial_number')
                                    ->label('Número de série do fabricante (opcional)')
                                    ->placeholder('Deixe vazio para gerar número interno')
                                    ->helperText('Quando vazio, o sistema gera o número interno automaticamente.')
                                    ->maxLength(255)
                                    ->columnSpanFull(),
                                ...$this->metadataFields(),
                            ]),
                    ])
                    ->action(function (array $data): void {
                        /** @var Product $product */
                        $product = $this->getOwnerRecord();

                        $unit = app(ProductUnitService::class)->create($product, $data);

                        Notification::make()
                            ->title('Unidade cadastrada')
                            ->body($unit->acotech_code.' · '.$unit->serial_number)
                            ->success()
                            ->send();
                    }),
                Action::make('bulkEntry')
                    ->label('Entrada em lote')
                    ->icon('heroicon-o-squares-plus')
                    ->color('gray')
                    ->visible(fn (): bool => $this->canManageUnits())
                    ->modalHeading('Entrada em lote de unidades')
                    ->modalDescription('Gere uma sequência interna ou informe os números de série do fabricante (um por linha). A origem, compra e garantia valem para todas as unidades geradas.')
                    ->modalSubmitActionLabel('Cadastrar unidades')
                    ->modalWidth(Width::ThreeExtraLarge)
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                Forms\Components\Select::make('entry_mode')
                                    ->label('Origem dos números de série')
                                    ->options([
                                        'internal' => 'Gerar sequência interna',
                                        'manufacturer' => 'Informar números do fabricante',
                                    ])
                                    ->default('internal')
                                    ->required()
                                    ->live()
                                    ->native(false)
                                    ->columnSpanFull(),
                                Forms\Components\TextInput::make('prefix')
                                    ->label('Prefixo')
                                    ->default('INT')
                                    ->maxLength(20)
                                    ->helperText('Ex.: INT gera INT-000001, INT-000002…')
                                    ->visible(fn (Get $get): bool => $get('entry_mode') === 'internal')
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function (Set $set, ?string $state): void {
                                        /** @var Product $product */
                                        $product = $this->getOwnerRecord();

                                        $set('start_number', app(ProductUnitService::class)->nextInternalNumber($product, (string) $state));
                                    })
                                    ->required(fn (Get $get): bool => $get('entry_mode') === 'internal'),
                                Forms\Components\TextInput::make('start_number')
                                    ->label('Número inicial')
                                    ->numeric()
                                    ->integer()
                                    ->minValue(1)
                                    ->default(function (): int {
                                        /** @var Product $product */
                                        $product = $this->getOwnerRecord();

                                        return app(ProductUnitService::class)->nextInternalNumber($product, 'INT');
                                    })
                                    ->visible(fn (Get $get): bool => $get('entry_mode') === 'internal')
                                    ->required(fn (Get $get): bool => $get('entry_mode') === 'internal'),
                                Forms\Components\TextInput::make('quantity')
                                    ->label('Quantidade')
                                    ->numeric()
                                    ->integer()
                                    ->minValue(1)
                                    ->maxValue(500)
                                    ->default(1)
                                    ->visible(fn (Get $get): bool => $get('entry_mode') === 'internal')
                                    ->required(fn (Get $get): bool => $get('entry_mode') === 'internal'),
                                Forms\Components\Textarea::make('serial_numbers')
                                    ->label('Números de série do fabricante')
                                    ->placeholder("000003058504\n000003058505")
                                    ->helperText('Um por linha (ou separados por vírgula).')
                                    ->rows(5)
                                    ->visible(fn (Get $get): bool => $get('entry_mode') === 'manufacturer')
                                    ->required(fn (Get $get): bool => $get('entry_mode') === 'manufacturer')
                                    ->columnSpanFull(),
                                ...$this->metadataFields(),
                            ]),
                    ])
                    ->action(function (array $data): void {
                        /** @var Product $product */
                        $product = $this->getOwnerRecord();

                        $units = app(ProductUnitService::class)->createBatch($product, $data);

                        Notification::make()
                            ->title(count($units) === 1 ? 'Unidade cadastrada' : count($units).' unidades cadastradas')
                            ->success()
                            ->send();
                    }),
            ])
            ->recordActions([
                Action::make('history')
                    ->label('Ficha da unidade')
                    ->icon('heroicon-o-clock')
                    ->iconButton()
                    ->modalHeading(fn (ProductSerial $record): string => 'Ficha da unidade '.$record->acotech_code)
                    ->modalWidth(Width::ThreeExtraLarge)
                    ->modalContent(fn (ProductSerial $record) => view('filament.resources.products.unit-history', [
                        'serial' => $record->loadMissing(['supplier', 'product', 'serviceOrder', 'batch']),
                        'events' => $record->events()->with(['user', 'serviceOrder'])->get(),
                    ])),
                Action::make('editUnit')
                    ->label('Editar')
                    ->icon('heroicon-o-pencil-square')
                    ->iconButton()
                    ->visible(fn (): bool => $this->canManageUnits())
                    ->modalHeading(fn (ProductSerial $record): string => 'Editar unidade '.$record->acotech_code)
                    ->modalSubmitActionLabel('Salvar unidade')
                    ->fillForm(fn (ProductSerial $record): array => [
                        'serial_number' => $record->serial_number,
                        'condition' => $record->condition,
                        'status' => $record->status,
                        'supplier_id' => $record->supplier_id,
                        'invoice_number' => $record->invoice_number,
                        'purchased_at' => $record->purchased_at?->toDateString(),
                        'warranty_until' => $record->warranty_until?->toDateString(),
                        'location' => $record->location,
                        'cost_cents' => $record->cost_cents,
                        'notes' => $record->notes,
                    ])
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                Forms\Components\TextInput::make('serial_number')
                                    ->label('Número de série')
                                    ->required()
                                    ->maxLength(255)
                                    ->columnSpanFull(),
                                ...$this->metadataFields(),
                            ]),
                    ])
                    ->action(function (ProductSerial $record, array $data): void {
                        app(ProductUnitService::class)->update($record, $data);

                        Notification::make()
                            ->title('Unidade atualizada')
                            ->body($record->acotech_code.' · '.$record->serial_number)
                            ->success()
                            ->send();
                    }),
            ])
            ->emptyStateIcon('heroicon-o-qr-code')
            ->emptyStateHeading('Nenhuma unidade cadastrada')
            ->emptyStateDescription('Use “Nova unidade” ou “Entrada em lote” para cadastrar os números de série deste produto.');
    }

    /**
     * @return list<Forms\Components\Field>
     */
    protected function metadataFields(): array
    {
        $tenantId = fn (): ?string => Filament::getTenant()?->getKey();

        return [
            Forms\Components\Select::make('condition')
                ->label('Condição')
                ->options(ProductSerial::conditionOptions())
                ->default(ProductSerial::CONDITION_NEW)
                ->required()
                ->native(false),
            Forms\Components\Select::make('status')
                ->label('Situação')
                ->options(ProductSerial::statusOptions())
                ->default(ProductSerial::STATUS_IN_STOCK)
                ->required()
                ->native(false),
            Forms\Components\Select::make('supplier_id')
                ->label('Fornecedor (origem)')
                ->options(fn (): array => Supplier::query()
                    ->where('company_id', $tenantId())
                    ->orderBy('name')
                    ->pluck('name', 'id')
                    ->all())
                ->searchable()
                ->preload()
                ->native(false)
                ->nullable(),
            Forms\Components\TextInput::make('invoice_number')
                ->label('Nota fiscal')
                ->maxLength(60)
                ->nullable(),
            Forms\Components\DatePicker::make('purchased_at')
                ->label('Data da compra')
                ->nullable(),
            Forms\Components\DatePicker::make('warranty_until')
                ->label('Garantia até')
                ->nullable(),
            Forms\Components\TextInput::make('location')
                ->label('Localização')
                ->placeholder('Ex.: Prateleira A · Nº 22')
                ->maxLength(255)
                ->nullable()
                ->helperText('Se vazio, exibe a localização do produto.'),
            MoneyReais::input('cost_cents', 'Custo unitário')
                ->default(0),
            Forms\Components\Textarea::make('notes')
                ->label('Observações')
                ->rows(2)
                ->nullable()
                ->columnSpanFull(),
        ];
    }

    /**
     * @return array{available: int, in_service: int, sold: int, unavailable: int}
     */
    protected function unitCounts(): array
    {
        /** @var Product $product */
        $product = $this->getOwnerRecord();

        $counts = ProductSerial::query()
            ->where('company_id', $product->company_id)
            ->where('product_id', $product->getKey())
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return [
            'available' => (int) ($counts[ProductSerial::STATUS_IN_STOCK] ?? 0),
            'in_service' => (int) ($counts[ProductSerial::STATUS_RESERVED] ?? 0),
            'sold' => (int) ($counts[ProductSerial::STATUS_SOLD] ?? 0),
            'unavailable' => (int) ($counts[ProductSerial::STATUS_DEFECTIVE] ?? 0),
        ];
    }

    protected function canManageUnits(): bool
    {
        $owner = $this->getOwnerRecord();

        return (bool) auth()->user()?->can('update', $owner);
    }
}
