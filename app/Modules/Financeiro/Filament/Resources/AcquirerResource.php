<?php

namespace App\Modules\Financeiro\Filament\Resources;

use App\Filament\Concerns\UsesSentenceCaseLabels;
use App\Modules\Financeiro\Enums\CardFeeBearer;
use App\Modules\Financeiro\Enums\CardPaymentMethod;
use App\Modules\Financeiro\Filament\Resources\AcquirerResource\Pages;
use App\Modules\Financeiro\Models\Acquirer;
use App\Modules\Financeiro\Models\AcquirerBrand;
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
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\Rules\Unique;

class AcquirerResource extends Resource
{
    use UsesSentenceCaseLabels;

    protected static ?string $model = Acquirer::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-building-storefront';

    protected static string|\UnitEnum|null $navigationGroup = 'Financeiro';

    protected static ?int $navigationSort = 5;

    protected static ?string $modelLabel = 'Adquirente';

    protected static ?string $pluralModelLabel = 'Adquirentes';

    public static function normalizeFeePercent(mixed $state): float
    {
        $raw = trim((string) $state);

        if (str_contains($raw, ',')) {
            $raw = str_replace(',', '.', str_replace('.', '', $raw));
        }

        return round((float) $raw, 2);
    }

    public static function form(Schema $schema): Schema
    {
        $companyId = fn (): ?string => Filament::getTenant()?->getKey();

        return $schema
            ->components([
                Section::make('Dados do adquirente')
                    ->schema([
                        Forms\Components\Select::make('acquirer_brand_id')
                            ->label('Adquirente do catálogo')
                            ->placeholder('Selecione no catálogo')
                            ->options(fn (?Acquirer $record = null): array => AcquirerBrand::activeOptions($record?->brand))
                            ->searchable()
                            ->allowHtml()
                            ->required()
                            ->live()
                            ->afterStateUpdated(function (Set $set, mixed $state): void {
                                if (blank($state)) {
                                    return;
                                }

                                $brand = AcquirerBrand::query()->find($state);

                                if ($brand !== null) {
                                    $set('name', $brand->name);
                                }
                            })
                            ->helperText('A logo vem do catálogo. Selecione a marca e ajuste o nome exibido para a modalidade (ex.: InfinityPay Tap ou InfinityPay Link).')
                            ->native(false)
                            ->columnSpan(['default' => 12, 'sm' => 6, 'lg' => 4]),
                        Forms\Components\TextInput::make('name')
                            ->label('Nome exibido')
                            ->placeholder('Ex.: InfinityPay Tap')
                            ->required()
                            ->maxLength(255)
                            ->unique(
                                ignoreRecord: true,
                                modifyRuleUsing: fn (Unique $rule): Unique => $rule
                                    ->where('company_id', $companyId())
                                    ->whereNull('deleted_at'),
                            )
                            ->columnSpan(['default' => 12, 'sm' => 6, 'lg' => 4]),
                        Forms\Components\TextInput::make('code')
                            ->label('Código')
                            ->placeholder('Automático se vazio')
                            ->maxLength(10)
                            ->unique(
                                ignoreRecord: true,
                                modifyRuleUsing: fn (Unique $rule): Unique => $rule
                                    ->where('company_id', $companyId())
                                    ->whereNull('deleted_at'),
                            )
                            ->columnSpan(['default' => 12, 'sm' => 4, 'lg' => 2]),
                        Forms\Components\TextInput::make('csv_alias')
                            ->label('Apelido no CSV')
                            ->placeholder('Ex.: InfinityPay')
                            ->maxLength(255)
                            ->helperText('Opcional — nome usado no CSV da adquirente quando for diferente do nome exibido.')
                            ->unique(
                                ignoreRecord: true,
                                modifyRuleUsing: fn (Unique $rule): Unique => $rule
                                    ->where('company_id', $companyId())
                                    ->whereNull('deleted_at'),
                            )
                            ->columnSpan(['default' => 12, 'sm' => 6, 'lg' => 4]),
                        Forms\Components\Toggle::make('is_active')
                            ->label('Ativo')
                            ->default(true)
                            ->columnSpan(['default' => 12, 'sm' => 6, 'lg' => 2]),
                        Forms\Components\Toggle::make('allows_installments')
                            ->label('Parcelamento')
                            ->default(false)
                            ->live()
                            ->columnSpan(['default' => 12, 'sm' => 6, 'lg' => 3]),
                        Forms\Components\TextInput::make('max_installments')
                            ->label('Limite de parcelas')
                            ->numeric()
                            ->integer()
                            ->minValue(1)
                            ->maxValue(120)
                            ->default(1)
                            ->required()
                            ->disabled(fn (Get $get): bool => ! (bool) $get('allows_installments'))
                            ->dehydrated()
                            ->helperText('Com Parcelamento = Não o limite fica em 1.')
                            ->columnSpan(['default' => 12, 'sm' => 6, 'lg' => 3]),
                        Forms\Components\TextInput::make('repayment_days')
                            ->label('Prazo (repasse) em dias')
                            ->numeric()
                            ->integer()
                            ->minValue(1)
                            ->maxValue(365)
                            ->default(30)
                            ->required()
                            ->columnSpan(['default' => 12, 'sm' => 6, 'lg' => 3]),
                        Forms\Components\Placeholder::make('current_logo')
                            ->label('Logo do catálogo')
                            ->content(fn (?Acquirer $record): Htmlable => $record?->brand?->logoUrl()
                                ? new HtmlString('<img src="'.e($record->brand->logoUrl()).'" alt="Logo do adquirente" style="height:72px;max-width:200px;object-fit:contain">')
                                : new HtmlString('<span style="color:#71717a;font-size:0.875rem">Selecione uma marca no catálogo; a logo será exibida automaticamente.</span>'))
                            ->columnSpan(['default' => 12, 'sm' => 12, 'lg' => 3]),
                    ])
                    ->columns(12)
                    ->dense()
                    ->columnSpanFull(),
                Section::make('Taxas por tipo e parcelas')
                    ->description('Cadastre a taxa percentual acordada por tipo de cartão e faixa de parcelas e defina quem paga a taxa: o estabelecimento absorve ou o cliente paga. Ex.: Crédito 1 a 3x com taxa absorvida e 4 a 6x repassada ao cliente. O CSV e as vendas usam estas regras.')
                    ->schema([
                        Forms\Components\Repeater::make('fees')
                            ->label('Taxas cadastradas')
                            ->schema([
                                Forms\Components\Select::make('card_type')
                                    ->label('Tipo')
                                    ->options(CardPaymentMethod::options())
                                    ->default(CardPaymentMethod::Credit->value)
                                    ->required()
                                    ->native(false)
                                    ->columnSpan(['default' => 12, 'sm' => 6, 'lg' => 2]),
                                Forms\Components\TextInput::make('installment_from')
                                    ->label('Parcelas de')
                                    ->numeric()
                                    ->integer()
                                    ->minValue(1)
                                    ->maxValue(120)
                                    ->default(1)
                                    ->required()
                                    ->columnSpan(['default' => 6, 'sm' => 3, 'lg' => 2]),
                                Forms\Components\TextInput::make('installment_to')
                                    ->label('Parcelas até')
                                    ->numeric()
                                    ->integer()
                                    ->minValue(1)
                                    ->maxValue(120)
                                    ->default(1)
                                    ->required()
                                    ->columnSpan(['default' => 6, 'sm' => 3, 'lg' => 2]),
                                Forms\Components\TextInput::make('fee_percent')
                                    ->label('Taxa (%)')
                                    ->placeholder('0,00')
                                    ->required()
                                    ->formatStateUsing(fn (mixed $state): string => number_format((float) ($state ?? 0), 2, ',', '.'))
                                    ->dehydrateStateUsing(fn (mixed $state): float => self::normalizeFeePercent($state))
                                    ->rule('regex:/^\d{1,3}([.,]\d{1,2})?$/')
                                    ->columnSpan(['default' => 12, 'sm' => 6, 'lg' => 2]),
                                Forms\Components\Select::make('fee_bearer')
                                    ->label('Quem paga a taxa?')
                                    ->options(CardFeeBearer::options())
                                    ->default(CardFeeBearer::Merchant->value)
                                    ->required()
                                    ->native(false)
                                    ->columnSpan(['default' => 12, 'sm' => 6, 'lg' => 2]),
                                Forms\Components\Toggle::make('is_active')
                                    ->label('Cartão ativo')
                                    ->default(true)
                                    ->columnSpan(['default' => 12, 'sm' => 6, 'lg' => 2]),
                            ])
                            ->columns(12)
                            ->columnSpanFull()
                            ->defaultItems(0)
                            ->addActionLabel('Adicionar taxa')
                            ->reorderable(false)
                            ->collapsible(false),
                    ])
                    ->columns(12)
                    ->dense()
                    ->columnSpanFull(),
                Section::make('Bandeiras')
                    ->description('Bandeiras de cartão aceitas por este adquirente (opcional).')
                    ->schema([
                        Forms\Components\Repeater::make('brands')
                            ->label('Bandeiras aceitas')
                            ->schema([
                                Forms\Components\TextInput::make('code')
                                    ->label('Cód. bandeira')
                                    ->maxLength(10)
                                    ->columnSpan(['default' => 12, 'sm' => 4, 'lg' => 3]),
                                Forms\Components\TextInput::make('description')
                                    ->label('Descrição')
                                    ->maxLength(100)
                                    ->columnSpan(['default' => 12, 'sm' => 8, 'lg' => 9]),
                            ])
                            ->columns(12)
                            ->columnSpanFull()
                            ->defaultItems(0)
                            ->addActionLabel('Adicionar bandeira')
                            ->reorderable(false)
                            ->collapsible(false),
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
                Tables\Columns\TextColumn::make('name')
                    ->label('Adquirente')
                    ->formatStateUsing(fn (string $state, Acquirer $record): HtmlString => new HtmlString(
                        '<span class="acos-bank-cell">'.$record->logoHtml(50).'<span class="acos-bank-cell-name">'.e($state).'</span></span>'
                    ))
                    ->html()
                    ->wrap()
                    ->sortable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('code')
                    ->label('Código')
                    ->placeholder('—')
                    ->visibleFrom('sm')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('csv_alias')
                    ->label('Apelido no CSV')
                    ->placeholder('—')
                    ->visibleFrom('md')
                    ->toggleable(),
                Tables\Columns\IconColumn::make('is_active')
                    ->label('Ativo')
                    ->boolean()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Criado em')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([])
            ->recordActions([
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
                    DeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateIcon('heroicon-o-building-storefront')
            ->emptyStateHeading('Nenhum adquirente ativado nesta empresa')
            ->emptyStateDescription('Selecione uma marca no catálogo de adquirentes para configurar taxas, parcelas e começar a usar.');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAcquirers::route('/'),
            'create' => Pages\CreateAcquirer::route('/create'),
            'edit' => Pages\EditAcquirer::route('/{record}/edit'),
        ];
    }
}
