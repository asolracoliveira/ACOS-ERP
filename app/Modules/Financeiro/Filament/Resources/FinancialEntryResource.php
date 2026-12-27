<?php

namespace App\Modules\Financeiro\Filament\Resources;

use App\Filament\Concerns\UsesSentenceCaseLabels;
use App\Filament\Support\MoneyInput;
use App\Modules\Core\Models\Customer;
use App\Modules\Core\Models\Supplier;
use App\Modules\Financeiro\Enums\AccountType;
use App\Modules\Financeiro\Enums\FinancialEntryDirection;
use App\Modules\Financeiro\Enums\FinancialEntryStatus;
use App\Modules\Financeiro\Enums\FinancialEntryType;
use App\Modules\Financeiro\Filament\Resources\FinancialEntryResource\Pages;
use App\Modules\Financeiro\Models\ChartOfAccount;
use App\Modules\Financeiro\Models\FinancialAccount;
use App\Modules\Financeiro\Models\FinancialEntry;
use App\Modules\Financeiro\Models\PaymentMethod;
use App\Modules\Financeiro\Services\FinancialEntryService;
use App\Modules\Financeiro\Services\FinancialSettlementService;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class FinancialEntryResource extends Resource
{
    use UsesSentenceCaseLabels;

    protected static ?string $model = FinancialEntry::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-arrows-right-left';

    protected static string|\UnitEnum|null $navigationGroup = 'Financeiro';

    protected static ?int $navigationSort = 4;

    protected static ?string $modelLabel = 'Lançamento financeiro';

    protected static ?string $pluralModelLabel = 'Lançamentos financeiros';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Lançamento')
                    ->schema([
                        Forms\Components\Select::make('type')
                            ->label('Tipo')
                            ->options(FinancialEntryDirection::options())
                            ->default(FinancialEntryDirection::Payable->value)
                            ->required()
                            ->live()
                            ->native(false)
                            ->disabled(fn (?FinancialEntry $record): bool => (bool) $record?->exists),
                        Forms\Components\TextInput::make('description')
                            ->label('Descrição')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),
                        Forms\Components\TextInput::make('document_number')
                            ->label('Número do documento')
                            ->maxLength(60),
                        Forms\Components\DatePicker::make('issue_date')
                            ->label('Data de emissão')
                            ->default(fn (): string => today()->toDateString())
                            ->required(),
                        Forms\Components\DatePicker::make('competence_date')
                            ->label('Competência')
                            ->nullable(),
                        Forms\Components\DatePicker::make('due_date')
                            ->label('Vencimento')
                            ->required(),
                    ])
                    ->columns(2),
                Section::make('Classificação e partes')
                    ->schema([
                        Forms\Components\Select::make('chart_of_account_id')
                            ->label('Conta do plano de contas')
                            ->options(function (Get $get): array {
                                $direction = $get('type');
                                $accountType = $direction === FinancialEntryDirection::Receivable->value
                                    ? AccountType::Income
                                    : AccountType::Expense;

                                return ChartOfAccount::query()
                                    ->where('company_id', Filament::getTenant()?->getKey())
                                    ->where('is_active', true)
                                    ->where('allows_posting', true)
                                    ->where('type', $accountType->value)
                                    ->orderBy('code')
                                    ->get()
                                    ->mapWithKeys(fn (ChartOfAccount $account): array => [
                                        $account->getKey() => "{$account->code} — {$account->name}",
                                    ])
                                    ->all();
                            })
                            ->searchable()
                            ->required()
                            ->native(false)
                            ->disabled(fn (?FinancialEntry $record): bool => (bool) $record?->exists),
                        Forms\Components\Select::make('customer_id')
                            ->label('Cliente')
                            ->options(fn (): array => Customer::query()
                                ->where('company_id', Filament::getTenant()?->getKey())
                                ->where('is_active', true)
                                ->orderBy('position')
                                ->orderBy('name')
                                ->pluck('name', 'id')
                                ->all())
                            ->searchable()
                            ->native(false)
                            ->nullable()
                            ->visible(fn (Get $get): bool => $get('type') === FinancialEntryDirection::Receivable->value)
                            ->required(fn (Get $get): bool => $get('type') === FinancialEntryDirection::Receivable->value)
                            ->disabled(fn (?FinancialEntry $record): bool => (bool) $record?->exists),
                        Forms\Components\Select::make('supplier_id')
                            ->label('Fornecedor')
                            ->options(fn (): array => Supplier::query()
                                ->where('company_id', Filament::getTenant()?->getKey())
                                ->where('is_active', true)
                                ->orderBy('name')
                                ->pluck('name', 'id')
                                ->all())
                            ->searchable()
                            ->native(false)
                            ->nullable()
                            ->visible(fn (Get $get): bool => $get('type') === FinancialEntryDirection::Payable->value)
                            ->required(fn (Get $get): bool => $get('type') === FinancialEntryDirection::Payable->value)
                            ->disabled(fn (?FinancialEntry $record): bool => (bool) $record?->exists),
                    ])
                    ->columns(2),
                Section::make('Valores e condições')
                    ->schema([
                        MoneyInput::make('original_amount_cents', 'Valor original')
                            ->required()
                            ->disabled(fn (?FinancialEntry $record): bool => (bool) $record?->exists),
                        Forms\Components\Select::make('entry_type')
                            ->label('Condição')
                            ->options(FinancialEntryType::options())
                            ->default(FinancialEntryType::OneTime->value)
                            ->required()
                            ->live()
                            ->native(false)
                            ->disabled(fn (?FinancialEntry $record): bool => (bool) $record?->exists),
                        Forms\Components\TextInput::make('total_installments')
                            ->label('Parcelas / repetições')
                            ->numeric()
                            ->integer()
                            ->minValue(2)
                            ->maxValue(120)
                            ->default(2)
                            ->required(fn (Get $get): bool => $get('entry_type') !== FinancialEntryType::OneTime->value)
                            ->visible(fn (Get $get): bool => $get('entry_type') !== FinancialEntryType::OneTime->value)
                            ->disabled(fn (?FinancialEntry $record): bool => (bool) $record?->exists)
                            ->helperText('Para parcelado, o valor original é dividido entre as parcelas. Para recorrente, o valor se repete em cada mês.'),
                        MoneyInput::make('discount_cents', 'Desconto')
                            ->default(0)
                            ->disabled(fn (?FinancialEntry $record): bool => (bool) $record?->exists),
                        MoneyInput::make('interest_cents', 'Juros')
                            ->default(0)
                            ->disabled(fn (?FinancialEntry $record): bool => (bool) $record?->exists),
                        MoneyInput::make('penalty_cents', 'Multa')
                            ->default(0)
                            ->disabled(fn (?FinancialEntry $record): bool => (bool) $record?->exists),
                        Forms\Components\Textarea::make('notes')
                            ->label('Observações')
                            ->rows(3)
                            ->columnSpanFull(),
                    ])
                    ->columns(3),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('due_date', 'asc')
            ->columns([
                Tables\Columns\TextColumn::make('description')
                    ->label('Descrição')
                    ->searchable()
                    ->wrap()
                    ->grow()
                    ->limit(55),
                Tables\Columns\TextColumn::make('type')
                    ->label('Tipo')
                    ->badge()
                    ->formatStateUsing(fn (?FinancialEntryDirection $state): string => $state?->label() ?? '—')
                    ->color(fn (?FinancialEntryDirection $state): string => $state === FinancialEntryDirection::Receivable ? 'success' : 'danger'),
                Tables\Columns\TextColumn::make('chartAccount.name')
                    ->label('Plano de contas')
                    ->formatStateUsing(fn (?string $state, FinancialEntry $record): string => $record->chartAccount
                        ? "{$record->chartAccount->code} — {$state}"
                        : '—')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('party')
                    ->label('Cliente / Fornecedor')
                    ->state(fn (FinancialEntry $record): string => $record->customer?->name ?? $record->supplier?->name ?? '—')
                    ->placeholder('—')
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        return $query->where(function (Builder $query) use ($search): void {
                            $query->whereHas('customer', fn (Builder $query): Builder => $query->where('name', 'like', "%{$search}%"))
                                ->orWhereHas('supplier', fn (Builder $query): Builder => $query->where('name', 'like', "%{$search}%"));
                        });
                    }),
                Tables\Columns\TextColumn::make('due_date')
                    ->label('Vencimento')
                    ->date('d/m/Y')
                    ->sortable(),
                Tables\Columns\TextColumn::make('original_amount_cents')
                    ->label('Valor')
                    ->money('BRL', divideBy: 100)
                    ->sortable(),
                Tables\Columns\TextColumn::make('settled_amount_cents')
                    ->label('Baixado')
                    ->money('BRL', divideBy: 100),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (?FinancialEntryStatus $state): string => $state?->label() ?? '—')
                    ->color(fn (?FinancialEntryStatus $state): string => $state?->color() ?? 'gray'),
                Tables\Columns\TextColumn::make('installment_number')
                    ->label('Parcela')
                    ->formatStateUsing(fn (mixed $state, FinancialEntry $record): string => "{$record->installment_number}/{$record->total_installments}")
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('entry_type')
                    ->label('Condição')
                    ->formatStateUsing(fn (?FinancialEntryType $state): string => $state?->label() ?? '—')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('type')
                    ->label('Tipo')
                    ->options(FinancialEntryDirection::options()),
                Tables\Filters\SelectFilter::make('status')
                    ->label('Status')
                    ->options(FinancialEntryStatus::options()),
                Tables\Filters\Filter::make('overdue')
                    ->label('Vencidas')
                    ->query(fn (Builder $query): Builder => $query
                        ->whereDate('due_date', '<', today())
                        ->whereIn('status', [
                            FinancialEntryStatus::Open->value,
                            FinancialEntryStatus::PartiallySettled->value,
                        ])),
            ])
            ->recordActions([
                Action::make('settle')
                    ->label('Baixar')
                    ->icon('heroicon-o-banknotes')
                    ->color('success')
                    ->visible(fn (FinancialEntry $record): bool => (bool) auth()->user()?->can('settle', $record))
                    ->schema([
                        MoneyInput::make('amount_cents', 'Valor da baixa')
                            ->required(),
                        Forms\Components\DatePicker::make('settlement_date')
                            ->label('Data da baixa')
                            ->default(fn (): string => today()->toDateString())
                            ->required(),
                        Forms\Components\Select::make('payment_method_id')
                            ->label('Meio de pagamento')
                            ->options(fn (): array => PaymentMethod::query()
                                ->where('company_id', Filament::getTenant()?->getKey())
                                ->where('is_active', true)
                                ->orderBy('name')
                                ->pluck('name', 'id')
                                ->all())
                            ->searchable()
                            ->required()
                            ->native(false),
                        Forms\Components\Select::make('financial_account_id')
                            ->label('Conta financeira')
                            ->options(fn (): array => FinancialAccount::query()
                                ->where('company_id', Filament::getTenant()?->getKey())
                                ->where('is_active', true)
                                ->orderBy('name')
                                ->pluck('name', 'id')
                                ->all())
                            ->searchable()
                            ->required()
                            ->native(false),
                        MoneyInput::make('interest_cents', 'Juros')
                            ->default(0),
                        MoneyInput::make('penalty_cents', 'Multa')
                            ->default(0),
                        MoneyInput::make('discount_cents', 'Desconto')
                            ->default(0),
                        Forms\Components\Textarea::make('notes')
                            ->label('Observações')
                            ->rows(2),
                    ])
                    ->action(function (FinancialEntry $record, array $data): void {
                        abort_unless((bool) auth()->user()?->can('settle', $record), 403);

                        app(FinancialSettlementService::class)->settle($record, $data, auth()->user());

                        Notification::make()
                            ->title('Baixa registrada')
                            ->success()
                            ->send();
                    }),
                EditAction::make()
                    ->iconButton(),
                Action::make('cancel')
                    ->label('Cancelar')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->iconButton()
                    ->tooltip('Cancelar lançamento')
                    ->modalHeading('Cancelar lançamento')
                    ->modalDescription('O lançamento será mantido no histórico com status cancelado.')
                    ->visible(fn (FinancialEntry $record): bool => $record->status !== FinancialEntryStatus::Cancelled
                        && ! $record->settlements()->exists()
                        && (bool) auth()->user()?->can('update', $record))
                    ->action(function (FinancialEntry $record): void {
                        abort_unless((bool) auth()->user()?->can('update', $record), 403);

                        app(FinancialEntryService::class)->cancel($record, auth()->user());

                        Notification::make()
                            ->title('Lançamento cancelado')
                            ->warning()
                            ->send();
                    }),
            ])
            ->emptyStateIcon('heroicon-o-arrows-right-left')
            ->emptyStateHeading('Nenhum lançamento financeiro encontrado')
            ->emptyStateDescription('Ajuste os filtros ou crie um novo lançamento a receber ou a pagar.');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListFinancialEntries::route('/'),
            'create' => Pages\CreateFinancialEntry::route('/create'),
            'edit' => Pages\EditFinancialEntry::route('/{record}/edit'),
        ];
    }
}
