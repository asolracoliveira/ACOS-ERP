<?php

namespace App\Modules\Financeiro\Filament\Resources;

use App\Filament\Concerns\UsesSentenceCaseLabels;
use App\Filament\Support\MoneyInput;
use App\Modules\Core\Models\Company;
use App\Modules\Financeiro\Enums\CardPaymentMethod;
use App\Modules\Financeiro\Enums\CardReconciliationStatus;
use App\Modules\Financeiro\Filament\Resources\CardReconciliationResource\Pages;
use App\Modules\Financeiro\Models\Acquirer;
use App\Modules\Financeiro\Models\CardBrand;
use App\Modules\Financeiro\Models\CardReconciliation;
use App\Modules\Financeiro\Services\CardReconciliationImportService;
use App\Modules\Financeiro\Services\CardReconciliationService;
use App\Support\Money;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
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
use Filament\Forms\Components\Placeholder;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;
use Throwable;

class CardReconciliationResource extends Resource
{
    use UsesSentenceCaseLabels;

    protected static ?string $model = CardReconciliation::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-check';

    protected static string|\UnitEnum|null $navigationGroup = 'Financeiro';

    protected static ?int $navigationSort = 12;

    protected static ?string $modelLabel = 'Lançamento de cartão';

    protected static ?string $pluralModelLabel = 'Conciliação de cartões';

    protected static ?string $navigationLabel = 'Conciliação de cartões';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['acquirer.fees.cardBrands', 'cardBrand', 'sale']);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Dados do lançamento')
                    ->schema([
                        Forms\Components\Select::make('acquirer_id')
                            ->label('Adquirente')
                            ->placeholder('Selecione o adquirente')
                            ->options(fn (?CardReconciliation $record = null): array => Acquirer::activeOptions($record?->acquirer))
                            ->searchable()
                            ->allowHtml()
                            ->required()
                            ->native(false)
                            ->columnSpan(['default' => 12, 'sm' => 6, 'lg' => 6]),
                        Forms\Components\Select::make('payment_method')
                            ->label('Forma de recebimento')
                            ->options(CardPaymentMethod::options())
                            ->default(CardPaymentMethod::Credit->value)
                            ->required()
                            ->native(false)
                            ->columnSpan(['default' => 12, 'sm' => 6, 'lg' => 3]),
                        Forms\Components\Select::make('card_brand_id')
                            ->label('Bandeira')
                            ->placeholder('Selecione a bandeira')
                            ->options(fn (?CardReconciliation $record = null): array => CardBrand::activeOptions($record?->cardBrand))
                            ->searchable()
                            ->allowHtml()
                            ->native(false)
                            ->columnSpan(['default' => 12, 'sm' => 6, 'lg' => 3]),
                        Forms\Components\TextInput::make('sale_number')
                            ->label('Venda')
                            ->placeholder('Ex.: 403')
                            ->maxLength(40)
                            ->columnSpan(['default' => 12, 'sm' => 6, 'lg' => 3]),
                        Forms\Components\DatePicker::make('emission_date')
                            ->label('Emissão')
                            ->default(fn (): string => today()->toDateString())
                            ->required()
                            ->columnSpan(['default' => 12, 'sm' => 6, 'lg' => 3]),
                        Forms\Components\DatePicker::make('due_date')
                            ->label('Vencimento')
                            ->default(fn (): string => today()->toDateString())
                            ->minDate(fn (Get $get): ?string => filled($get('emission_date')) ? (string) $get('emission_date') : null)
                            ->required()
                            ->columnSpan(['default' => 12, 'sm' => 6, 'lg' => 3]),
                        Forms\Components\TextInput::make('installment_number')
                            ->label('Parcela')
                            ->numeric()
                            ->integer()
                            ->minValue(1)
                            ->maxValue(fn (Get $get): int => max(1, (int) ($get('total_installments') ?: 1)))
                            ->default(1)
                            ->required()
                            ->columnSpan(['default' => 12, 'sm' => 6, 'lg' => 3]),
                        Forms\Components\TextInput::make('total_installments')
                            ->label('Total de parcelas')
                            ->numeric()
                            ->integer()
                            ->minValue(1)
                            ->default(1)
                            ->required()
                            ->columnSpan(['default' => 12, 'sm' => 6, 'lg' => 3]),
                        MoneyInput::make('gross_amount_cents', 'Valor bruto')
                            ->default(0)
                            ->live()
                            ->required()
                            ->columnSpan(['default' => 12, 'sm' => 6, 'lg' => 3]),
                        MoneyInput::make('fee_amount_cents', 'Taxa')
                            ->default(0)
                            ->live()
                            ->required()
                            ->columnSpan(['default' => 12, 'sm' => 6, 'lg' => 3]),
                        Placeholder::make('net_preview')
                            ->label('Valor líquido')
                            ->content(fn (Get $get): string => 'R$ '.Money::formatCents(
                                Money::toCents($get('gross_amount_cents')) - Money::toCents($get('fee_amount_cents')),
                            ))
                            ->columnSpan(['default' => 12, 'sm' => 6, 'lg' => 3]),
                        Placeholder::make('actual_fee_preview')
                            ->label('Taxa real (%)')
                            ->content(function (Get $get): string {
                                $gross = Money::toCents($get('gross_amount_cents'));
                                $fee = Money::toCents($get('fee_amount_cents'));
                                $percent = $gross > 0 ? $fee / $gross * 100 : 0;

                                return number_format($percent, 2, ',', '.').'%';
                            })
                            ->columnSpan(['default' => 12, 'sm' => 6, 'lg' => 3]),
                        Forms\Components\DatePicker::make('compensation_date')
                            ->label('Compensação')
                            ->nullable()
                            ->helperText('Preencha para marcar como conciliado ou use a ação Conciliar na lista.')
                            ->columnSpan(['default' => 12, 'sm' => 6, 'lg' => 3]),
                        Forms\Components\Textarea::make('notes')
                            ->label('Observações')
                            ->rows(2)
                            ->columnSpan(['default' => 12, 'sm' => 12, 'lg' => 6]),
                    ])
                    ->columns(12)
                    ->dense()
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        $canManage = fn (): bool => (bool) auth()->user()?->can('create', CardReconciliation::class);

        return $table
            ->searchable(false)
            ->columnManager(false)
            ->reorderableColumns()
            ->defaultSort('due_date')
            ->columns([
                Tables\Columns\TextColumn::make('acquirer_id')
                    ->label('Adquirente')
                    ->state(function (CardReconciliation $record): HtmlString {
                        $acquirer = $record->acquirer;

                        if ($acquirer === null) {
                            return new HtmlString('—');
                        }

                        return new HtmlString(
                            '<span class="acos-bank-cell">'.$acquirer->logoHtml(50).'<span class="acos-bank-cell-name">'.e($acquirer->name).'</span></span>'
                        );
                    })
                    ->html()
                    ->wrap()
                    ->extraCellAttributes(['style' => 'min-width: 132px; white-space: nowrap;'])
                    ->extraHeaderAttributes(['style' => 'min-width: 132px;'])
                    ->toggleable(),
                Tables\Columns\TextColumn::make('emission_date')
                    ->label('Emissão')
                    ->state(fn (CardReconciliation $record): HtmlString => new HtmlString(
                        '<span class="acos-reconciliation-cell">'
                        .'<span class="acos-reconciliation-title">'.e($record->emission_date?->format('d/m/Y') ?? '—').'</span>'
                        .($record->emission_time ? '<span class="acos-reconciliation-subtitle">'.e($record->emission_time).'</span>' : '')
                        .'</span>'
                    ))
                    ->html()
                    ->sortable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('due_date')
                    ->label('Vencimento')
                    ->state(fn (CardReconciliation $record): HtmlString => new HtmlString(
                        '<span class="acos-reconciliation-cell">'
                        .'<span class="acos-reconciliation-title">'.e($record->due_date?->format('d/m/Y') ?? '—').'</span>'
                        .'<span class="acos-reconciliation-subtitle">'.($record->total_installments > 1 ? ((int) $record->total_installments).'x' : 'Parcela '.e($record->installmentLabel())).'</span>'
                        .'</span>'
                    ))
                    ->html()
                    ->sortable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('payment_method')
                    ->label('Forma de recebimento')
                    ->state(fn (CardReconciliation $record): HtmlString => new HtmlString(
                        '<span class="acos-reconciliation-cell">'
                        .'<span class="acos-reconciliation-title">'.e($record->payment_method?->label() ?? '—').'</span>'
                        .'<span class="acos-reconciliation-subtitle">'.e($record->saleLabel()).'</span>'
                        .'</span>'
                    ))
                    ->html()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('card_brand_id')
                    ->label('Bandeira')
                    ->state(function (CardReconciliation $record): HtmlString {
                        $brand = $record->cardBrand;

                        if ($brand === null) {
                            return new HtmlString('—');
                        }

                        return new HtmlString(
                            '<span class="acos-bank-cell">'.$brand->logoHtml(50).'<span class="acos-bank-cell-name">'.e($brand->name).'</span></span>'
                        );
                    })
                    ->html()
                    ->wrap()
                    ->extraCellAttributes(['style' => 'min-width: 132px; white-space: nowrap;'])
                    ->extraHeaderAttributes(['style' => 'min-width: 132px;'])
                    ->toggleable(),
                Tables\Columns\TextColumn::make('compensation_date')
                    ->label('Compensação')
                    ->state(fn (CardReconciliation $record): HtmlString => new HtmlString(
                        '<span class="acos-reconciliation-cell">'
                        .'<span class="acos-reconciliation-title">'.e($record->compensation_date?->format('d/m/Y') ?? '—').'</span>'
                        .'<span class="acos-reconciliation-subtitle">'.e($record->status?->label() ?? '—').'</span>'
                        .'</span>'
                    ))
                    ->html()
                    ->sortable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('gross_amount_cents')
                    ->label('Valor bruto')
                    ->state(function (CardReconciliation $record): HtmlString {
                        $actual = $record->actualGrossCents();
                        $subtitle = $record->hasRealized() && $record->hasExpected()
                            ? '<span class="acos-reconciliation-subtitle">Previsto R$ '.e(Money::formatCents((int) $record->expected_gross_amount_cents)).'</span>'
                            : '';

                        return new HtmlString(
                            '<span class="acos-reconciliation-cell">'
                            .'<span class="acos-reconciliation-title">R$ '.e(Money::formatCents($actual)).'</span>'
                            .$subtitle
                            .'</span>'
                        );
                    })
                    ->html()
                    ->sortable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('actual_fee_percent')
                    ->label('Taxa real')
                    ->state(function (CardReconciliation $record): HtmlString {
                        $hasRealized = $record->hasRealized();
                        $hasExpected = $record->hasExpected();

                        if ($hasRealized) {
                            $percent = $record->actualFeePercent();
                            $feeCents = (int) $record->realized_fee_amount_cents;
                            $subtitle = 'R$ '.Money::formatCents($feeCents);

                            if ($hasExpected) {
                                $expectedPercent = $record->expectedFeePercent();
                                $expectedFee = $record->expectedFeeCents();
                                $subtitle .= ' · Prevista '.($expectedPercent !== null ? number_format($expectedPercent, 2, ',', '.').'%' : '—')
                                    .($expectedFee !== null ? ' · R$ '.Money::formatCents($expectedFee) : '');
                            }

                            if ($record->fee_bearer !== null) {
                                $subtitle .= ' · '.$record->fee_bearer->shortLabel();
                            }
                        } elseif ($hasExpected) {
                            $percent = $record->expectedFeePercent() ?? 0.0;
                            $feeCents = (int) $record->expected_fee_amount_cents;
                            $subtitle = 'R$ '.Money::formatCents($feeCents).($record->fee_bearer ? ' · '.$record->fee_bearer->shortLabel() : '');
                        } else {
                            $percent = (float) $record->actual_fee_percent;
                            $feeCents = (int) $record->fee_amount_cents;
                            $subtitle = 'R$ '.Money::formatCents($feeCents).($record->fee_bearer ? ' · '.$record->fee_bearer->shortLabel() : '');
                        }

                        return new HtmlString(
                            '<span class="acos-reconciliation-cell">'
                            .'<span class="acos-reconciliation-title">'.e(number_format($percent, 2, ',', '.')).'%</span>'
                            .'<span class="acos-reconciliation-subtitle">'.e($subtitle).'</span>'
                            .'</span>'
                        );
                    })
                    ->html()
                    ->sortable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('comparison')
                    ->label('Comparação')
                    ->state(function (CardReconciliation $record): HtmlString {
                        $expected = $record->expectedFeePercent();

                        if ($expected === null) {
                            return new HtmlString(
                                '<span class="acos-reconciliation-cell">'
                                .'<span class="acos-reconciliation-title">—</span>'
                                .'<span class="acos-reconciliation-subtitle">Sem taxa cadastrada</span>'
                                .'</span>'
                            );
                        }

                        if ($record->hasExpected() && ! $record->hasRealized()) {
                            return new HtmlString(
                                '<span class="acos-reconciliation-cell">'
                                .'<span class="acos-reconciliation-title">Prevista '.e(number_format($expected, 2, ',', '.')).'%</span>'
                                .'<span class="acos-reconciliation-subtitle">Aguardando relatório</span>'
                                .'</span>'
                            );
                        }

                        $difference = (int) $record->feeDifferenceCents();
                        $roundingOnly = $record->hasRoundingOnlyFeeDifference();
                        $differenceText = $roundingOnly
                            ? 'Igual à prevista'
                            : ($difference > 0 ? '+' : '-').'R$ '.Money::formatCents(abs($difference)).($difference > 0 ? ' acima' : ' abaixo');
                        $differenceClass = $roundingOnly
                            ? ''
                            : ($difference > 0 ? ' acos-reconciliation-diff--danger' : ($difference < 0 ? ' acos-reconciliation-diff--success' : ''));
                        $roundingTitle = $roundingOnly && $difference !== 0 ? ' title="Diferença considerada arredondamento de centavos"' : '';

                        return new HtmlString(
                            '<span class="acos-reconciliation-cell">'
                            .'<span class="acos-reconciliation-title">Prevista '.e(number_format($expected, 2, ',', '.')).'%</span>'
                            .'<span class="acos-reconciliation-subtitle acos-reconciliation-diff'.$differenceClass.'"'.$roundingTitle.'>'.e($differenceText).'</span>'
                            .'</span>'
                        );
                    })
                    ->html()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('net_amount_cents')
                    ->label('Valor líquido')
                    ->state(function (CardReconciliation $record): HtmlString {
                        $actual = $record->actualNetCents();
                        $subtitle = $record->hasRealized() && $record->hasExpected()
                            ? '<span class="acos-reconciliation-subtitle">Previsto R$ '.e(Money::formatCents((int) $record->expected_net_amount_cents)).'</span>'
                            : '';

                        return new HtmlString(
                            '<span class="acos-reconciliation-cell">'
                            .'<span class="acos-reconciliation-title">R$ '.e(Money::formatCents($actual)).'</span>'
                            .$subtitle
                            .'</span>'
                        );
                    })
                    ->html()
                    ->sortable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('acquirer_nsu')
                    ->label('NSU/Identificador')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Criado em')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([])
            ->recordActions([
                Action::make('linkSale')
                    ->label('Vincular venda')
                    ->icon('heroicon-o-link')
                    ->color('primary')
                    ->iconButton()
                    ->tooltip('Vincular venda')
                    ->modalHeading('Vincular venda ao lançamento sem vínculo')
                    ->modalDescription('Selecione a venda prevista correspondente. O lançamento sem vínculo será absorvido pela venda, sem duplicar.')
                    ->modalSubmitActionLabel('Vincular e conciliar')
                    ->visible(fn (CardReconciliation $record): bool => $record->status === CardReconciliationStatus::Unlinked
                        && (bool) auth()->user()?->can('update', $record))
                    ->schema([
                        Forms\Components\Select::make('target_id')
                            ->label('Venda lançada')
                            ->placeholder('Selecione a venda')
                            ->options(fn (): array => static::linkTargetOptions())
                            ->searchable()
                            ->required()
                            ->native(false),
                    ])
                    ->action(function (CardReconciliation $record, array $data): void {
                        $target = CardReconciliation::query()
                            ->where('company_id', $record->company_id)
                            ->find($data['target_id'] ?? null);

                        if ($target === null) {
                            Notification::make()
                                ->title('Venda não encontrada')
                                ->danger()
                                ->send();

                            return;
                        }

                        try {
                            app(CardReconciliationService::class)->linkUnlinked($record, $target, auth()->user());

                            Notification::make()
                                ->title('Venda vinculada')
                                ->body('Lançamento sem vínculo conciliado com a venda selecionada.')
                                ->success()
                                ->send();
                        } catch (Throwable $exception) {
                            Notification::make()
                                ->title('Não foi possível vincular')
                                ->body(mb_substr($exception->getMessage(), 0, 300))
                                ->danger()
                                ->send();
                        }
                    }),
                Action::make('reconcile')
                    ->label('Conciliar')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->iconButton()
                    ->tooltip('Conciliar lançamento')
                    ->modalHeading('Conciliar lançamento')
                    ->modalDescription(fn (CardReconciliation $record): string => 'Informe a data de compensação para marcar o lançamento como conciliado.')
                    ->modalSubmitActionLabel('Conciliar')
                    ->visible(fn (CardReconciliation $record): bool => $record->status === CardReconciliationStatus::Pending
                        && (bool) auth()->user()?->can('update', $record))
                    ->schema([
                        Forms\Components\DatePicker::make('compensation_date')
                            ->label('Compensação')
                            ->default(fn (): string => today()->toDateString())
                            ->required(),
                    ])
                    ->action(function (CardReconciliation $record, array $data): void {
                        app(CardReconciliationService::class)->reconcile($record, $data['compensation_date'], auth()->user());

                        Notification::make()
                            ->title('Lançamento conciliado')
                            ->success()
                            ->send();
                    }),
                Action::make('reopen')
                    ->label('Reabrir')
                    ->icon('heroicon-o-arrow-uturn-left')
                    ->color('warning')
                    ->iconButton()
                    ->tooltip('Reabrir lançamento')
                    ->requiresConfirmation()
                    ->modalHeading('Reabrir lançamento')
                    ->modalDescription('O lançamento voltará para pendente e a compensação será limpa.')
                    ->visible(fn (CardReconciliation $record): bool => $record->status === CardReconciliationStatus::Reconciled
                        && (bool) auth()->user()?->can('update', $record))
                    ->action(function (CardReconciliation $record): void {
                        app(CardReconciliationService::class)->reopen($record);

                        Notification::make()
                            ->title('Lançamento reaberto')
                            ->warning()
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
                Action::make('generateReport')
                    ->label('Relatório para conferência')
                    ->icon('heroicon-o-document-arrow-down')
                    ->color('gray')
                    ->modalHeading('Relatório para conferência (previstos)')
                    ->modalDescription('Gera o relatório somente dos lançamentos previstos, sem logos, em CSV, Excel, OFX ou PDF, para comparar com o relatório da adquirente antes de importar.')
                    ->modalSubmitActionLabel('Gerar relatório')
                    ->schema([
                        Forms\Components\Select::make('format')
                            ->label('Formato')
                            ->options(['csv' => 'CSV', 'xlsx' => 'Excel (.xlsx)', 'ofx' => 'OFX', 'pdf' => 'PDF'])
                            ->default('csv')
                            ->required()
                            ->native(false),
                        Forms\Components\DatePicker::make('start_date')
                            ->label('Emissão de')
                            ->default(fn (): string => today()->startOfMonth()->toDateString())
                            ->required(),
                        Forms\Components\DatePicker::make('end_date')
                            ->label('Emissão até')
                            ->default(fn (): string => today()->endOfMonth()->toDateString())
                            ->required(),
                        Forms\Components\Select::make('acquirer_id')
                            ->label('Adquirente')
                            ->placeholder('Todos')
                            ->options(fn (): array => Acquirer::activeOptions())
                            ->searchable()
                            ->allowHtml()
                            ->native(false),
                        Forms\Components\Select::make('card_brand_id')
                            ->label('Bandeira')
                            ->placeholder('Todas')
                            ->options(fn (): array => CardBrand::activeOptions())
                            ->searchable()
                            ->allowHtml()
                            ->native(false),
                        Forms\Components\Select::make('payment_method')
                            ->label('Forma')
                            ->placeholder('Todas')
                            ->options(CardPaymentMethod::options())
                            ->native(false),
                    ])
                    ->action(function (array $data, $livewire): void {
                        $company = Filament::getTenant();

                        if (! $company instanceof Company) {
                            return;
                        }

                        $params = array_filter([
                            'company' => $company->getKey(),
                            'format' => $data['format'] ?? 'csv',
                            'start_date' => $data['start_date'] ?? null,
                            'end_date' => $data['end_date'] ?? null,
                            'acquirer_id' => $data['acquirer_id'] ?? null,
                            'card_brand_id' => $data['card_brand_id'] ?? null,
                            'payment_method' => $data['payment_method'] ?? null,
                        ], fn (mixed $value): bool => filled($value));

                        $livewire->redirect(route('card-reconciliations.report', $params), navigate: false);
                    }),
                Action::make('importCsv')
                    ->label('Importar CSV')
                    ->icon('heroicon-o-arrow-up-tray')
                    ->color('gray')
                    ->visible($canManage)
                    ->modalHeading('Importar lançamentos de cartão (CSV)')
                    ->modalDescription(new HtmlString('Envie o CSV da adquirente. Colunas obrigatórias: Forma de Recebimento (Crédito, Débito ou PIX); Emissão; Valor Bruto; e Taxa ou Valor Líquido — além de Adquirente, salvo quando você selecionar o Adquirente do arquivo ou houver um único adquirente ativo. Opcionais: Venda; Bandeira (nome ou código do catálogo, ex.: Visa, Master, 002); Parcela (ex.: 1/3); Vencimento (padrão = Emissão); Compensação; Observações. Relatórios nativos da InfinitePay (Data e hora, Meio - Meio, Meio - Bandeira, Meio - Parcelas, Valor (R$), Líquido (R$), Taxa Aplicada - Valor(R$)) também são reconhecidos. Sem a coluna Taxa, o sistema calcula a taxa real por Valor Bruto − Valor Líquido e compara com as taxas cadastradas no adquirente. Use ;, , ou tabulação como separador. <a href="'.e(asset('templates/conciliacao-cartoes-modelo.csv')).'" download style="text-decoration:underline;font-weight:600">Baixar modelo padrão de CSV</a>.'))
                    ->modalSubmitActionLabel('Importar')
                    ->schema([
                        Forms\Components\Select::make('acquirer_id')
                            ->label('Adquirente do arquivo')
                            ->placeholder('Detectar pelo CSV ou único adquirente ativo')
                            ->options(fn (): array => Acquirer::activeOptions())
                            ->searchable()
                            ->allowHtml()
                            ->native(false)
                            ->helperText('Opcional — use quando o CSV não tiver a coluna Adquirente (ex.: relatório da própria InfinitePay). Com apenas um adquirente ativo, ele é usado automaticamente.')
                            ->columnSpanFull(),
                        Forms\Components\FileUpload::make('file')
                            ->label('Arquivo CSV')
                            ->validationAttribute('Arquivo CSV')
                            ->disk('local')
                            ->directory('card-imports/'.(Filament::getTenant()?->getKey() ?? 'tmp'))
                            ->visibility('private')
                            ->helperText('Formato CSV com cabeçalho na primeira linha.')
                            ->required(),
                    ])
                    ->action(function (array $data): void {
                        $company = Filament::getTenant();

                        if (! $company instanceof Company) {
                            return;
                        }

                        try {
                            $state = $data['file'] ?? null;
                            $path = is_array($state) ? (string) reset($state) : (string) $state;
                            abort_if($path === '', 422);

                            $acquirer = filled($data['acquirer_id'] ?? null)
                                ? Acquirer::query()->where('company_id', $company->getKey())->find($data['acquirer_id'])
                                : null;

                            $content = Storage::disk('local')->get($path);
                            $result = app(CardReconciliationImportService::class)->importCsv($company, (string) $content, auth()->user(), $acquirer);
                            Storage::disk('local')->delete($path);

                            $matched = (int) ($result['matched'] ?? 0);
                            $unlinked = (int) ($result['unlinked'] ?? 0);
                            $body = "{$result['imported']} importado(s), {$result['duplicates']} duplicado(s).";
                            if ($matched > 0 || $unlinked > 0) {
                                $body .= " {$matched} conciliado(s) com venda, {$unlinked} sem vínculo.";
                            }

                            if ($result['errors'] !== []) {
                                $body .= ' '.count($result['errors']).' linha(s) com erro: '.$result['errors'][0];
                            }

                            Notification::make()
                                ->title('Importação concluída')
                                ->body(mb_substr($body, 0, 300))
                                ->{$result['imported'] > 0 ? 'success' : 'warning'}()
                                ->send();
                        } catch (Throwable $exception) {
                            Notification::make()
                                ->title('Falha na importação')
                                ->body(mb_substr($exception->getMessage(), 0, 300))
                                ->danger()
                                ->send();
                        }
                    }),
                BulkAction::make('reconcileSelected')
                    ->label('Conciliar selecionados')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible($canManage)
                    ->authorizeIndividualRecords('update')
                    ->modalHeading('Conciliar selecionados')
                    ->modalDescription('Informe a data de compensação dos lançamentos pendentes selecionados. Lançamentos já conciliados são ignorados.')
                    ->modalSubmitActionLabel('Conciliar selecionados')
                    ->schema([
                        Forms\Components\DatePicker::make('compensation_date')
                            ->label('Compensação')
                            ->default(fn (): string => today()->toDateString())
                            ->required(),
                    ])
                    ->action(function (array $data, Collection $records): void {
                        $count = app(CardReconciliationService::class)->reconcileMany($records, $data['compensation_date'], auth()->user());

                        Notification::make()
                            ->title($count > 0 ? 'Lançamentos conciliados' : 'Nenhum lançamento pendente')
                            ->body($count > 0 ? "{$count} lançamento(s) conciliado(s)." : 'Os registros selecionados já estavam conciliados.')
                            ->{$count > 0 ? 'success' : 'warning'}()
                            ->send();
                    })
                    ->deselectRecordsAfterCompletion(),
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->authorizeIndividualRecords('delete'),
                    RestoreBulkAction::make()
                        ->authorizeIndividualRecords('restore'),
                    ForceDeleteBulkAction::make()
                        ->authorizeIndividualRecords('forceDelete'),
                ]),
            ])
            ->emptyStateIcon('heroicon-o-credit-card')
            ->emptyStateHeading('Nenhum lançamento de cartão')
            ->emptyStateDescription('Importe o CSV da adquirente para calcular a taxa real cobrada e comparar com as taxas cadastradas, ou cadastre um lançamento manualmente.');
    }

    /**
     * @return array<string, string>
     */
    protected static function linkTargetOptions(): array
    {
        $companyId = Filament::getTenant()?->getKey();

        if (blank($companyId)) {
            return [];
        }

        return CardReconciliation::query()
            ->where('company_id', $companyId)
            ->whereNotNull('sale_id')
            ->whereNotNull('expected_gross_amount_cents')
            ->whereNull('realized_gross_amount_cents')
            ->with(['acquirer', 'cardBrand'])
            ->orderByDesc('emission_date')
            ->orderByDesc('sale_number')
            ->limit(200)
            ->get()
            ->mapWithKeys(function (CardReconciliation $record): array {
                $label = sprintf(
                    'Venda #%s · %s · %s · %s · %sx · Bruto R$ %s · Líquido R$ %s',
                    $record->sale_number,
                    $record->emission_date?->format('d/m/Y') ?? '—',
                    $record->acquirer?->name ?? '—',
                    $record->cardBrand?->name ?? '—',
                    $record->total_installments,
                    Money::formatCents((int) $record->expected_gross_amount_cents),
                    Money::formatCents((int) $record->expected_net_amount_cents),
                );

                return [$record->getKey() => $label];
            })
            ->all();
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCardReconciliations::route('/'),
            'create' => Pages\CreateCardReconciliation::route('/create'),
            'edit' => Pages\EditCardReconciliation::route('/{record}/edit'),
        ];
    }
}
