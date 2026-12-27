<?php

namespace App\Modules\Financeiro\Filament\Resources;

use App\Filament\Concerns\UsesSentenceCaseLabels;
use App\Filament\Support\MoneyInput;
use App\Modules\Core\Models\Company;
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

    protected static ?string $modelLabel = 'Conta a pagar ou a receber';

    protected static ?string $pluralModelLabel = 'Contas a pagar e receber';

    protected static ?string $navigationLabel = 'Contas a pagar e receber';

    public static function form(Schema $schema): Schema
    {
        $isEdit = fn (?FinancialEntry $record): bool => (bool) $record?->exists;

        return $schema
            ->components([
                Section::make('Dados da conta')
                    ->schema([
                        Forms\Components\Select::make('type')
                            ->label('Tipo')
                            ->options(FinancialEntryDirection::options())
                            ->default(FinancialEntryDirection::Payable->value)
                            ->required()
                            ->live()
                            ->native(false)
                            ->disabled($isEdit)
                            ->columnSpan(['default' => 12, 'sm' => 6, 'lg' => 3]),
                        Forms\Components\TextInput::make('description')
                            ->label('Descrição')
                            ->required()
                            ->maxLength(255)
                            ->columnSpan(['default' => 12, 'sm' => 12, 'lg' => 6]),
                        Forms\Components\TextInput::make('document_number')
                            ->label('Número do documento')
                            ->maxLength(60)
                            ->columnSpan(['default' => 12, 'sm' => 6, 'lg' => 3]),
                        Forms\Components\DatePicker::make('issue_date')
                            ->label('Data de emissão')
                            ->default(fn (): string => today()->toDateString())
                            ->required()
                            ->columnSpan(['default' => 12, 'sm' => 6, 'lg' => 3]),
                        Forms\Components\DatePicker::make('competence_date')
                            ->label('Competência')
                            ->nullable()
                            ->columnSpan(['default' => 12, 'sm' => 6, 'lg' => 3]),
                        Forms\Components\DatePicker::make('due_date')
                            ->label('Vencimento')
                            ->required()
                            ->columnSpan(['default' => 12, 'sm' => 6, 'lg' => 3]),
                        Forms\Components\Select::make('entry_type')
                            ->label('Condição')
                            ->options(FinancialEntryType::options())
                            ->default(FinancialEntryType::OneTime->value)
                            ->required()
                            ->live()
                            ->native(false)
                            ->disabled($isEdit)
                            ->columnSpan(['default' => 12, 'sm' => 6, 'lg' => 3]),
                        Forms\Components\Select::make('customer_id')
                            ->label('Cliente')
                            ->options(fn (): array => Customer::query()
                                ->where('company_id', Filament::getTenant()?->getKey())
                                ->where('is_active', true)
                                ->orderBy('name')
                                ->pluck('name', 'id')
                                ->all())
                            ->searchable()
                            ->native(false)
                            ->nullable()
                            ->visible(fn (Get $get): bool => $get('type') === FinancialEntryDirection::Receivable->value)
                            ->required(fn (Get $get): bool => $get('type') === FinancialEntryDirection::Receivable->value)
                            ->disabled($isEdit)
                            ->columnSpan(['default' => 12, 'sm' => 6, 'lg' => 6]),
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
                            ->disabled($isEdit)
                            ->columnSpan(['default' => 12, 'sm' => 6, 'lg' => 6]),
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
                            ->disabled($isEdit)
                            ->columnSpan(['default' => 12, 'sm' => 6, 'lg' => 6]),
                        MoneyInput::make('original_amount_cents', 'Valor original')
                            ->required()
                            ->disabled($isEdit)
                            ->columnSpan(['default' => 12, 'sm' => 6, 'lg' => 3]),
                        Forms\Components\TextInput::make('total_installments')
                            ->label('Parcelas / repetições')
                            ->numeric()
                            ->integer()
                            ->minValue(2)
                            ->maxValue(120)
                            ->default(2)
                            ->required(fn (Get $get): bool => $get('entry_type') !== FinancialEntryType::OneTime->value)
                            ->visible(fn (Get $get): bool => $get('entry_type') !== FinancialEntryType::OneTime->value)
                            ->disabled($isEdit)
                            ->columnSpan(['default' => 12, 'sm' => 6, 'lg' => 3]),
                        MoneyInput::make('discount_cents', 'Desconto')
                            ->default(0)
                            ->disabled($isEdit)
                            ->columnSpan(['default' => 12, 'sm' => 6, 'lg' => 3]),
                        MoneyInput::make('interest_cents', 'Juros')
                            ->default(0)
                            ->disabled($isEdit)
                            ->columnSpan(['default' => 12, 'sm' => 6, 'lg' => 3]),
                        MoneyInput::make('penalty_cents', 'Multa')
                            ->default(0)
                            ->disabled($isEdit)
                            ->columnSpan(['default' => 12, 'sm' => 6, 'lg' => 3]),
                        Forms\Components\Textarea::make('notes')
                            ->label('Observações')
                            ->rows(2)
                            ->columnSpan(['default' => 12, 'sm' => 12, 'lg' => 9]),
                    ])
                    ->columns(12)
                    ->dense()
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->searchable(false)
            ->columnManager(false)
            ->reorderableColumns()
            ->defaultSort('due_date')
            ->columns([
                Tables\Columns\TextColumn::make('description')
                    ->label('Descrição')
                    ->wrap()
                    ->grow()
                    ->limit(55)
                    ->toggleable(),
                Tables\Columns\TextColumn::make('type')
                    ->label('Tipo')
                    ->badge()
                    ->formatStateUsing(fn (?FinancialEntryDirection $state): string => $state?->label() ?? '—')
                    ->color(fn (?FinancialEntryDirection $state): string => $state === FinancialEntryDirection::Receivable ? 'success' : 'danger')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('party')
                    ->label('Cliente / Fornecedor')
                    ->state(fn (FinancialEntry $record): string => $record->customer?->name ?? $record->supplier?->name ?? '—')
                    ->placeholder('—')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('due_date')
                    ->label('Vencimento')
                    ->date('d/m/Y')
                    ->sortable()
                    ->color(fn (FinancialEntry $record): ?string => $record->isOverdue() ? 'danger' : null)
                    ->toggleable(),
                Tables\Columns\TextColumn::make('original_amount_cents')
                    ->label('Valor')
                    ->formatStateUsing(fn (mixed $state): string => 'R$ '.Money::formatCents((int) $state))
                    ->sortable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('settled_amount_cents')
                    ->label('Baixado')
                    ->formatStateUsing(fn (mixed $state): string => 'R$ '.Money::formatCents((int) $state))
                    ->toggleable(),
                Tables\Columns\TextColumn::make('remaining_cents')
                    ->label('Saldo')
                    ->state(fn (FinancialEntry $record): string => 'R$ '.Money::formatCents($record->remainingAmountCents()))
                    ->sortable(query: fn (Builder $query, string $direction): Builder => $query->orderByRaw(
                        '(original_amount_cents - settled_amount_cents) '.($direction === 'asc' ? 'asc' : 'desc'),
                    ))
                    ->toggleable(),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (?FinancialEntryStatus $state): string => $state?->label() ?? '—')
                    ->color(fn (?FinancialEntryStatus $state): string => $state?->color() ?? 'gray')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('installment_number')
                    ->label('Parcela')
                    ->formatStateUsing(fn (mixed $state, FinancialEntry $record): string => "{$record->installment_number}/{$record->total_installments}")
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('entry_type')
                    ->label('Condição')
                    ->formatStateUsing(fn (?FinancialEntryType $state): string => $state?->label() ?? '—')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('chartAccount.name')
                    ->label('Plano de contas')
                    ->formatStateUsing(fn (?string $state, FinancialEntry $record): string => $record->chartAccount
                        ? "{$record->chartAccount->code} — {$state}"
                        : '—')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('document_number')
                    ->label('Documento')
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
                Action::make('settle')
                    ->label('Baixar')
                    ->tooltip('Baixar')
                    ->icon('heroicon-o-banknotes')
                    ->color('success')
                    ->iconButton()
                    ->visible(fn (FinancialEntry $record): bool => (bool) auth()->user()?->can('settle', $record))
                    ->modalHeading(fn (FinancialEntry $record): string => $record->type === FinancialEntryDirection::Receivable
                        ? 'Baixar conta a receber'
                        : 'Baixar conta a pagar')
                    ->modalDescription(fn (FinancialEntry $record): string => $record->description.' — saldo em aberto de R$ '.Money::formatCents($record->remainingAmountCents()).'.')
                    ->modalSubmitActionLabel('Registrar baixa')
                    ->schema([
                        MoneyInput::make('amount_cents', 'Valor da baixa')
                            ->default(fn (FinancialEntry $record): int => $record->remainingAmountCents())
                            ->required(),
                        Forms\Components\DatePicker::make('settlement_date')
                            ->label('Data da baixa')
                            ->default(fn (): string => today()->toDateString())
                            ->required(),
                        Forms\Components\Select::make('payment_method_id')
                            ->label('Meio de pagamento')
                            ->options(fn (FinancialEntry $record): array => Filament::getTenant() instanceof Company
                                ? PaymentMethod::orderedOptions(Filament::getTenant(), direction: $record->type)
                                : [])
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
                    ->iconButton()
                    ->color('warning')
                    ->visible(fn (FinancialEntry $record): bool => (bool) auth()->user()?->can('update', $record)),
                Action::make('cancel')
                    ->label('Cancelar')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->iconButton()
                    ->tooltip('Cancelar conta')
                    ->modalHeading('Cancelar conta')
                    ->modalDescription('A conta será mantida no histórico com status cancelado.')
                    ->visible(fn (FinancialEntry $record): bool => $record->status !== FinancialEntryStatus::Cancelled
                        && ! $record->settlements()->exists()
                        && (bool) auth()->user()?->can('update', $record))
                    ->action(function (FinancialEntry $record): void {
                        abort_unless((bool) auth()->user()?->can('update', $record), 403);

                        app(FinancialEntryService::class)->cancel($record, auth()->user());

                        Notification::make()
                            ->title('Conta cancelada')
                            ->warning()
                            ->send();
                    }),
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
                    DeleteBulkAction::make()
                        ->authorizeIndividualRecords('delete'),
                    RestoreBulkAction::make()
                        ->authorizeIndividualRecords('restore'),
                    ForceDeleteBulkAction::make()
                        ->authorizeIndividualRecords('forceDelete'),
                ]),
            ])
            ->emptyStateIcon('heroicon-o-arrows-right-left')
            ->emptyStateHeading('Nenhuma conta a pagar ou a receber cadastrada')
            ->emptyStateDescription('Cadastre contas a pagar e a receber para controlar vencimentos e baixas.');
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
