<?php

namespace App\Modules\Financeiro\Filament\Resources;

use App\Filament\Concerns\UsesSentenceCaseLabels;
use App\Modules\Financeiro\Enums\AnticipationMode;
use App\Modules\Financeiro\Enums\CardFeeBearer;
use App\Modules\Financeiro\Enums\CardPaymentMethod;
use App\Modules\Financeiro\Enums\SettlementPlan;
use App\Modules\Financeiro\Filament\Resources\AcquirerResource\Pages;
use App\Modules\Financeiro\Models\Acquirer;
use App\Modules\Financeiro\Models\AcquirerBrand;
use App\Modules\Financeiro\Models\CardBrand;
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
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Unique;

class AcquirerResource extends Resource
{
    use UsesSentenceCaseLabels;

    protected static ?string $model = Acquirer::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-building-storefront';

    protected static string|\UnitEnum|null $navigationGroup = 'Financeiro';

    protected static ?int $navigationSort = 6;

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

    /**
     * @return list<string>
     */
    public static function normalizeCardBrandIds(mixed $value): array
    {
        $ids = array_values(array_unique(array_filter(
            is_array($value) ? $value : [],
            fn (mixed $id): bool => is_string($id) && $id !== '',
        )));

        if ($ids === []) {
            return [];
        }

        return CardBrand::withTrashed()
            ->whereIn('id', $ids)
            ->pluck('id')
            ->map(fn (mixed $id): string => (string) $id)
            ->values()
            ->all();
    }

    public static function validateFeeOverlaps(mixed $value, callable $fail): void
    {
        $rows = [];

        foreach (is_array($value) ? $value : [] as $row) {
            if (! is_array($row) || blank($row['card_type'] ?? null) || blank($row['fee_percent'] ?? null)) {
                continue;
            }

            $from = max(1, (int) ($row['installment_from'] ?? 1));
            $to = max($from, (int) ($row['installment_to'] ?? $from));
            $brands = static::normalizeCardBrandIds($row['cardBrands'] ?? []);
            sort($brands);

            $rows[] = [
                'type' => (string) $row['card_type'],
                'from' => $from,
                'to' => $to,
                'brands' => $brands,
            ];
        }

        foreach ($rows as $i => $a) {
            foreach ($rows as $j => $b) {
                if ($j <= $i || $a['type'] !== $b['type']) {
                    continue;
                }

                if ($a['to'] < $b['from'] || $b['to'] < $a['from']) {
                    continue;
                }

                $bothGeneric = $a['brands'] === [] && $b['brands'] === [];
                $sameSpecificBrand = $a['brands'] !== [] && $b['brands'] !== [] && array_intersect($a['brands'], $b['brands']) !== [];

                if ($bothGeneric || $sameSpecificBrand) {
                    $fail('Já existe taxa para o mesmo tipo e bandeira sobrepondo o intervalo de parcelas '.max($a['from'], $b['from']).' a '.min($a['to'], $b['to']).'.');

                    return;
                }
            }
        }
    }

    /**
     * @return array<int, Forms\Components\TextInput>
     */
    protected static function generationRateInputs(): array
    {
        $inputs = [];

        for ($installment = 1; $installment <= 12; $installment++) {
            $inputs[] = Forms\Components\TextInput::make("rate_{$installment}")
                ->label("{$installment}x")
                ->placeholder('0,00')
                ->rule('regex:/^\d{1,3}([.,]\d{1,2})?$/');
        }

        return $inputs;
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
                            ->label('Dias úteis (D+N)')
                            ->numeric()
                            ->integer()
                            ->minValue(1)
                            ->maxValue(365)
                            ->default(1)
                            ->helperText('Ex.: 1 para “1 Dia Útil”. Usado no plano D+N dias úteis.')
                            ->required()
                            ->columnSpan(['default' => 12, 'sm' => 6, 'lg' => 3]),
                        Forms\Components\Placeholder::make('current_logo')
                            ->label('Logo do catálogo')
                            ->content(fn (?Acquirer $record): Htmlable => $record?->brand?->logoUrl()
                                ? new HtmlString('<img src="'.e($record->brand->logoUrl()).'" alt="Logo do adquirente" style="height:72px;max-width:200px;object-fit:contain">')
                                : new HtmlString('<span style="color:#71717a;font-size:0.875rem">Selecione uma marca no catálogo; a logo será exibida automaticamente.</span>'))
                            ->columnSpan(['default' => 12, 'sm' => 12, 'lg' => 3]),
                        Forms\Components\Select::make('settlement_plan')
                            ->label('Plano de recebimento')
                            ->options(SettlementPlan::options())
                            ->default(SettlementPlan::PerInstallment->value)
                            ->required()
                            ->live()
                            ->native(false)
                            ->helperText('Na hora: mesmo dia; D+N dias úteis: data da venda + dias úteis; Sem antecipação: parcelas nos vencimentos.')
                            ->columnSpan(['default' => 12, 'sm' => 6, 'lg' => 6]),
                        Forms\Components\Select::make('anticipation_mode')
                            ->label('Antecipação')
                            ->options(AnticipationMode::options())
                            ->default(AnticipationMode::Included->value)
                            ->required()
                            ->native(false)
                            ->helperText('Cobrança da taxa de antecipação separada será calculada na Etapa 2.')
                            ->columnSpan(['default' => 12, 'sm' => 6, 'lg' => 6]),
                    ])
                    ->columns(12)
                    ->dense()
                    ->columnSpanFull(),
                Section::make('Taxas por tipo e parcelas')
                    ->key('fees-section')
                    ->description('Cadastre a taxa percentual acordada por tipo — Crédito, Débito ou PIX da maquininha —, bandeiras e faixa de parcelas; defina também quem paga a taxa: o estabelecimento absorve ou o cliente paga. Linhas sem bandeira valem para todas as bandeiras e são usadas como fallback quando não houver taxa específica da bandeira. Use “Gerar parcelas (1x a 12x)” para criar rapidamente uma linha por parcela. O CSV e as vendas usam estas regras.')
                    ->headerActions([
                        Action::make('generateInstallments')
                            ->label('Gerar parcelas (1x a 12x)')
                            ->icon('heroicon-o-squares-2x2')
                            ->color('gray')
                            ->modalHeading('Gerar parcelas 1x a 12x')
                            ->modalDescription('Preencha a taxa de cada parcela desejada. Parcelas em branco não serão geradas; linhas existentes com o mesmo tipo, bandeiras e parcela serão substituídas.')
                            ->modalSubmitActionLabel('Gerar taxas')
                            ->modalWidth(Width::ThreeExtraLarge)
                            ->schema([
                                Grid::make(2)
                                    ->schema([
                                        Forms\Components\Select::make('card_type')
                                            ->label('Tipo')
                                            ->options(CardPaymentMethod::options())
                                            ->default(CardPaymentMethod::Credit->value)
                                            ->required()
                                            ->native(false),
                                        Forms\Components\Select::make('card_brands')
                                            ->label('Bandeiras')
                                            ->multiple()
                                            ->options(fn (): array => CardBrand::activeOptions())
                                            ->allowHtml()
                                            ->searchable()
                                            ->preload()
                                            ->native(false)
                                            ->helperText('Deixe vazio para gerar para todas as bandeiras.'),
                                        Forms\Components\Select::make('fee_bearer')
                                            ->label('Quem paga a taxa?')
                                            ->options(CardFeeBearer::options())
                                            ->default(CardFeeBearer::Merchant->value)
                                            ->required()
                                            ->native(false),
                                        Forms\Components\Toggle::make('is_active')
                                            ->label('Ativo')
                                            ->default(true),
                                    ]),
                                Section::make('Taxa por parcela')
                                    ->schema([
                                        Grid::make(4)
                                            ->schema(static::generationRateInputs()),
                                    ])
                                    ->compact()
                                    ->columns(1),
                            ])
                            ->action(function (array $data, Get $get, Set $set, Action $action): void {
                                $rates = [];

                                for ($installment = 1; $installment <= 12; $installment++) {
                                    $raw = trim((string) ($data["rate_{$installment}"] ?? ''));

                                    if ($raw !== '') {
                                        $rates[$installment] = self::normalizeFeePercent($raw);
                                    }
                                }

                                if ($rates === []) {
                                    Notification::make()
                                        ->title('Informe a taxa de pelo menos uma parcela.')
                                        ->danger()
                                        ->send();

                                    $action->halt();

                                    return;
                                }

                                $fees = $get('fees');
                                $fees = is_array($fees) ? $fees : [];
                                $brandIds = self::normalizeCardBrandIds($data['card_brands'] ?? []);
                                $sortedBrandIds = $brandIds;
                                sort($sortedBrandIds);
                                $type = (string) ($data['card_type'] ?? CardPaymentMethod::Credit->value);
                                $bearer = (string) ($data['fee_bearer'] ?? CardFeeBearer::Merchant->value);
                                $active = (bool) ($data['is_active'] ?? true);

                                foreach ($rates as $installment => $percent) {
                                    foreach ($fees as $key => $row) {
                                        if (! is_array($row) || (string) ($row['card_type'] ?? '') !== $type) {
                                            continue;
                                        }

                                        if ((int) ($row['installment_from'] ?? 1) !== $installment || (int) ($row['installment_to'] ?? 1) !== $installment) {
                                            continue;
                                        }

                                        $rowBrands = self::normalizeCardBrandIds($row['cardBrands'] ?? []);
                                        sort($rowBrands);

                                        if ($rowBrands === $sortedBrandIds) {
                                            unset($fees[$key]);
                                        }
                                    }

                                    $fees[(string) Str::uuid()] = [
                                        'card_type' => $type,
                                        'cardBrands' => $brandIds,
                                        'installment_from' => $installment,
                                        'installment_to' => $installment,
                                        'fee_percent' => number_format($percent, 2, ',', '.'),
                                        'fee_bearer' => $bearer,
                                        'is_active' => $active,
                                    ];
                                }

                                $set('fees', $fees);

                                Notification::make()
                                    ->title(count($rates).' parcela(s) gerada(s).')
                                    ->success()
                                    ->send();
                            }),
                    ])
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
                                    ->label('Ativo')
                                    ->default(true)
                                    ->columnSpan(['default' => 12, 'sm' => 6, 'lg' => 2]),
                                Forms\Components\Select::make('cardBrands')
                                    ->label('Bandeiras')
                                    ->multiple()
                                    ->options(fn (): array => CardBrand::activeOptions())
                                    ->allowHtml()
                                    ->searchable()
                                    ->preload()
                                    ->native(false)
                                    ->helperText('Deixe vazio para valer para todas as bandeiras. Selecione bandeiras específicas para taxas diferentes por bandeira.')
                                    ->columnSpan(['default' => 12, 'sm' => 12, 'lg' => 12]),
                            ])
                            ->columns(12)
                            ->columnSpanFull()
                            ->defaultItems(0)
                            ->addActionLabel('Adicionar taxa')
                            ->reorderable(false)
                            ->collapsible(false)
                            ->rule(function (): \Closure {
                                return function (string $attribute, mixed $value, $fail): void {
                                    AcquirerResource::validateFeeOverlaps($value, $fail);
                                };
                            }),
                    ])
                    ->columns(12)
                    ->dense()
                    ->columnSpanFull(),
                Section::make('Bandeiras aceitas')
                    ->description('Selecione as bandeiras de cartão aceitas por este adquirente. Cadastre novas bandeiras em Financeiro › Catálogo de bandeiras.')
                    ->schema([
                        Forms\Components\Select::make('cardBrands')
                            ->label('Bandeiras aceitas')
                            ->multiple()
                            ->relationship('cardBrands', 'name')
                            ->getOptionLabelFromRecordUsing(fn (CardBrand $record): string => $record->selectLabel(24))
                            ->allowHtml()
                            ->searchable()
                            ->preload()
                            ->native(false)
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
