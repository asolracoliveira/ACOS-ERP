<?php

namespace App\Modules\Financeiro\Filament\Resources;

use App\Filament\Concerns\UsesSentenceCaseLabels;
use App\Modules\Financeiro\Enums\BankTransactionStatus;
use App\Modules\Financeiro\Filament\Resources\BankTransactionResource\Pages;
use App\Modules\Financeiro\Models\BankTransaction;
use App\Modules\Financeiro\Models\FinancialSettlement;
use App\Modules\Financeiro\Services\BankIntegration\BankReconciliationService;
use App\Support\Money;
use Filament\Actions\Action;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Throwable;

class BankTransactionResource extends Resource
{
    use UsesSentenceCaseLabels;

    protected static ?string $model = BankTransaction::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-arrow-path';

    protected static string|\UnitEnum|null $navigationGroup = 'Financeiro';

    protected static ?int $navigationSort = 9;

    protected static ?string $modelLabel = 'Lançamento bancário';

    protected static ?string $pluralModelLabel = 'Conciliação bancária';

    protected static ?string $navigationLabel = 'Conciliação bancária';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->stackedOnMobile()
            ->searchable(false)
            ->columnManager(false)
            ->reorderableColumns()
            ->defaultSort('transaction_date', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('transaction_date')
                    ->label('Data')
                    ->date('d/m/Y')
                    ->sortable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('financialAccount.name')
                    ->label('Conta financeira')
                    ->placeholder('—')
                    ->visibleFrom('md')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('description')
                    ->label('Descrição')
                    ->wrap()
                    ->grow()
                    ->limit(55)
                    ->toggleable(),
                Tables\Columns\TextColumn::make('counterparty_name')
                    ->label('Contraparte')
                    ->placeholder('—')
                    ->wrap()
                    ->visibleFrom('xl')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('counterparty_document')
                    ->label('Documento')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('category')
                    ->label('Categoria')
                    ->placeholder('—')
                    ->wrap()
                    ->visibleFrom('xl')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('amount_cents')
                    ->label('Valor')
                    ->formatStateUsing(fn (mixed $state): string => ((int) $state < 0 ? '-' : '').'R$ '.Money::formatCents(abs((int) $state)))
                    ->color(fn (BankTransaction $record): string => $record->amount_cents >= 0 ? 'success' : 'danger')
                    ->sortable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (mixed $state): string => $state?->label() ?? '—')
                    ->color(fn (mixed $state): string => $state?->color() ?? 'gray')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('provider')
                    ->label('Origem')
                    ->formatStateUsing(fn (mixed $state): string => $state?->label() ?? '—')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('matchedEntry.description')
                    ->label('Baixa vinculada')
                    ->placeholder('—')
                    ->limit(40)
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Importado em')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([])
            ->recordActions([
                Action::make('reconcile')
                    ->label('Conciliar')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->iconButton()
                    ->tooltip('Conciliar com baixa financeira')
                    ->visible(fn (BankTransaction $record): bool => $record->status === BankTransactionStatus::Pending
                        && (bool) auth()->user()?->can('update', $record)
                        && app(BankReconciliationService::class)->suggestions($record)->isNotEmpty())
                    ->schema([
                        Forms\Components\Select::make('financial_settlement_id')
                            ->label('Baixa financeira')
                            ->options(fn (BankTransaction $record): array => app(BankReconciliationService::class)
                                ->suggestions($record)
                                ->mapWithKeys(fn (FinancialSettlement $settlement): array => [
                                    $settlement->getKey() => sprintf(
                                        '%s — %s — R$ %s',
                                        $settlement->financialEntry?->description ?? 'Baixa financeira',
                                        $settlement->settlement_date?->format('d/m/Y') ?? '—',
                                        Money::formatCents($settlement->amount_cents),
                                    ),
                                ])
                                ->all())
                            ->searchable()
                            ->required()
                            ->native(false),
                    ])
                    ->action(function (BankTransaction $record, array $data): void {
                        try {
                            $settlement = FinancialSettlement::query()
                                ->where('company_id', $record->company_id)
                                ->findOrFail($data['financial_settlement_id']);

                            app(BankReconciliationService::class)->reconcile($record, $settlement);

                            Notification::make()
                                ->title('Lançamento conciliado')
                                ->success()
                                ->send();
                        } catch (Throwable $exception) {
                            Notification::make()
                                ->title('Não foi possível conciliar')
                                ->body(mb_substr($exception->getMessage(), 0, 300))
                                ->danger()
                                ->send();
                        }
                    }),
                Action::make('ignore')
                    ->label('Ignorar')
                    ->icon('heroicon-o-no-symbol')
                    ->color('gray')
                    ->iconButton()
                    ->tooltip('Ignorar lançamento')
                    ->requiresConfirmation()
                    ->visible(fn (BankTransaction $record): bool => $record->status === BankTransactionStatus::Pending
                        && (bool) auth()->user()?->can('update', $record))
                    ->action(function (BankTransaction $record): void {
                        app(BankReconciliationService::class)->ignore($record);

                        Notification::make()
                            ->title('Lançamento ignorado')
                            ->warning()
                            ->send();
                    }),
                Action::make('reopen')
                    ->label('Reabrir')
                    ->icon('heroicon-o-arrow-uturn-left')
                    ->color('warning')
                    ->iconButton()
                    ->tooltip('Reabrir conciliação')
                    ->visible(fn (BankTransaction $record): bool => $record->status !== BankTransactionStatus::Pending
                        && (bool) auth()->user()?->can('update', $record))
                    ->action(function (BankTransaction $record): void {
                        app(BankReconciliationService::class)->reopen($record);

                        Notification::make()
                            ->title('Lançamento reaberto')
                            ->success()
                            ->send();
                    }),
            ])
            ->emptyStateIcon('heroicon-o-arrow-path')
            ->emptyStateHeading('Nenhum lançamento bancário importado')
            ->emptyStateDescription('Sincronize uma conexão do Banco Inter ou importe um extrato OFX/CSV para começar a conciliar.');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBankTransactions::route('/'),
        ];
    }
}
