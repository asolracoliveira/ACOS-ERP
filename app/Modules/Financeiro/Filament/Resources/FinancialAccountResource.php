<?php

namespace App\Modules\Financeiro\Filament\Resources;

use App\Filament\Concerns\UsesSentenceCaseLabels;
use App\Filament\Support\MoneyInput;
use App\Modules\Financeiro\Enums\FinancialAccountType;
use App\Modules\Financeiro\Filament\Resources\FinancialAccountResource\Pages;
use App\Modules\Financeiro\Models\FinancialAccount;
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
                Section::make('Conta financeira')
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
                                        ? $rule->where('company_id', $tenant->getKey())
                                        : $rule;
                                },
                            ),
                        Forms\Components\Select::make('type')
                            ->label('Tipo')
                            ->options(FinancialAccountType::options())
                            ->default(FinancialAccountType::Bank->value)
                            ->required()
                            ->native(false),
                        Forms\Components\TextInput::make('bank_name')
                            ->label('Banco')
                            ->maxLength(255),
                        Forms\Components\TextInput::make('agency')
                            ->label('Agência')
                            ->maxLength(20),
                        Forms\Components\TextInput::make('account_number')
                            ->label('Número da conta')
                            ->maxLength(30),
                        MoneyInput::make('initial_balance_cents', 'Saldo inicial')
                            ->default(0),
                        Forms\Components\Toggle::make('is_active')
                            ->label('Ativa')
                            ->default(true),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Nome')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('type')
                    ->label('Tipo')
                    ->formatStateUsing(fn (?FinancialAccountType $state): string => $state?->label() ?? '—'),
                Tables\Columns\TextColumn::make('bank_name')
                    ->label('Banco')
                    ->placeholder('—')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('account_number')
                    ->label('Conta')
                    ->placeholder('—')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('initial_balance_cents')
                    ->label('Saldo inicial')
                    ->money('BRL', divideBy: 100),
                Tables\Columns\IconColumn::make('is_active')
                    ->label('Ativa')
                    ->boolean(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('type')
                    ->label('Tipo')
                    ->options(FinancialAccountType::options()),
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('Ativa'),
                Tables\Filters\TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
                RestoreAction::make(),
                ForceDeleteAction::make(),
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
