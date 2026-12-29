<?php

namespace App\Modules\Financeiro\Filament\Resources;

use App\Filament\Concerns\UsesSentenceCaseLabels;
use App\Filament\Support\MoneyInput;
use App\Modules\Financeiro\Enums\AccountType;
use App\Modules\Financeiro\Enums\FinancialAccountType;
use App\Modules\Financeiro\Filament\Resources\FinancialAccountResource\Pages;
use App\Modules\Financeiro\Models\Bank;
use App\Modules\Financeiro\Models\ChartOfAccount;
use App\Modules\Financeiro\Models\FinancialAccount;
use App\Support\Money;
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
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\Rules\Unique;

class FinancialAccountResource extends Resource
{
    use UsesSentenceCaseLabels;

    protected static ?string $model = FinancialAccount::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-banknotes';

    protected static string|\UnitEnum|null $navigationGroup = 'Financeiro';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'Conta financeira';

    protected static ?string $pluralModelLabel = 'Contas financeiras';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Dados da conta financeira')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('Nome')
                            ->required()
                            ->maxLength(255)
                            ->unique(
                                ignoreRecord: true,
                                modifyRuleUsing: function (Unique $rule): Unique {
                                    $tenant = Filament::getTenant();

                                    return $tenant
                                        ? $rule->where('company_id', $tenant->getKey())->whereNull('deleted_at')
                                        : $rule->whereNull('deleted_at');
                                },
                            )
                            ->columnSpan(['default' => 12, 'sm' => 12, 'lg' => 6]),
                        Forms\Components\Select::make('type')
                            ->label('Tipo')
                            ->options(FinancialAccountType::options())
                            ->default(FinancialAccountType::Bank->value)
                            ->required()
                            ->native(false)
                            ->columnSpan(['default' => 12, 'sm' => 6, 'lg' => 3]),
                        Forms\Components\Select::make('bank_id')
                            ->label('Banco')
                            ->placeholder('Selecione o banco')
                            ->options(fn (?FinancialAccount $record): array => Bank::activeOptions($record?->bank))
                            ->searchable()
                            ->allowHtml()
                            ->native(false)
                            ->nullable()
                            ->columnSpan(['default' => 12, 'sm' => 6, 'lg' => 3]),
                        Forms\Components\TextInput::make('agency')
                            ->label('Agência')
                            ->maxLength(20)
                            ->columnSpan(['default' => 12, 'sm' => 6, 'lg' => 3]),
                        Forms\Components\TextInput::make('account_number')
                            ->label('Número da conta')
                            ->maxLength(30)
                            ->columnSpan(['default' => 12, 'sm' => 6, 'lg' => 3]),
                        MoneyInput::make('initial_balance_cents', 'Saldo inicial')
                            ->default(0)
                            ->columnSpan(['default' => 12, 'sm' => 6, 'lg' => 3]),
                        Forms\Components\Toggle::make('is_active')
                            ->label('Ativa')
                            ->default(true)
                            ->columnSpan(['default' => 12, 'sm' => 6, 'lg' => 3]),
                        Forms\Components\Select::make('chart_of_account_id')
                            ->label('Conta do plano de contas')
                            ->placeholder('Opcional — vínculo com o Ativo')
                            ->options(function (?FinancialAccount $record = null): array {
                                return ChartOfAccount::query()
                                    ->where('company_id', Filament::getTenant()?->getKey())
                                    ->where('type', AccountType::Asset->value)
                                    ->where(function ($query) use ($record): void {
                                        $query->where(function ($query): void {
                                            $query->where('is_active', true)
                                                ->where('allows_posting', true);
                                        });

                                        if ($record?->chart_of_account_id) {
                                            $query->orWhere('id', $record->chart_of_account_id);
                                        }
                                    })
                                    ->orderBy('code')
                                    ->get()
                                    ->mapWithKeys(fn (ChartOfAccount $account): array => [
                                        $account->getKey() => "{$account->code} — {$account->name}",
                                    ])
                                    ->all();
                            })
                            ->searchable()
                            ->native(false)
                            ->nullable()
                            ->columnSpan(['default' => 12, 'sm' => 12, 'lg' => 6]),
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
                    ->label('Nome')
                    ->formatStateUsing(fn (string $state, FinancialAccount $record): HtmlString => new HtmlString(
                        $record->bank !== null
                            ? '<span class="acos-bank-cell">'.$record->bank->logoHtml(50).'<span class="acos-bank-cell-name">'.e($state).'</span></span>'
                            : e($state)
                    ))
                    ->html()
                    ->wrap()
                    ->sortable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('type')
                    ->label('Tipo')
                    ->badge()
                    ->formatStateUsing(fn (?FinancialAccountType $state): string => $state?->label() ?? '—')
                    ->color(fn (?FinancialAccountType $state): string => $state === FinancialAccountType::Bank ? 'info' : 'success')
                    ->visibleFrom('md')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('bank_display')
                    ->label('Banco')
                    ->state(fn (FinancialAccount $record): ?string => $record->bank?->name ?? $record->bank_name)
                    ->placeholder('—')
                    ->wrap()
                    ->visibleFrom('xl')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('agency')
                    ->label('Agência')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('account_number')
                    ->label('Conta')
                    ->placeholder('—')
                    ->visibleFrom('lg')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('initial_balance_cents')
                    ->label('Saldo inicial')
                    ->formatStateUsing(fn (mixed $state): string => 'R$ '.Money::formatCents((int) $state))
                    ->sortable()
                    ->visibleFrom('xl')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('current_balance_cents')
                    ->label('Saldo atual')
                    ->state(fn (FinancialAccount $record): string => 'R$ '.Money::formatCents($record->currentBalanceCents()))
                    ->color(fn (FinancialAccount $record): ?string => $record->currentBalanceCents() < 0 ? 'danger' : null)
                    ->toggleable(),
                Tables\Columns\TextColumn::make('chartAccount.name')
                    ->label('Conta contábil')
                    ->formatStateUsing(fn (?string $state, FinancialAccount $record): string => $record->chartAccount
                        ? "{$record->chartAccount->code} — {$state}"
                        : '—')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\IconColumn::make('is_active')
                    ->label('Ativa')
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
            ->emptyStateIcon('heroicon-o-banknotes')
            ->emptyStateHeading('Nenhuma conta financeira cadastrada')
            ->emptyStateDescription('Cadastre caixas e contas bancárias para registrar recebimentos e pagamentos.');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListFinancialAccounts::route('/'),
            'create' => Pages\CreateFinancialAccount::route('/create'),
            'edit' => Pages\EditFinancialAccount::route('/{record}/edit'),
        ];
    }
}
