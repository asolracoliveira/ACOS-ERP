<?php

namespace App\Modules\Financeiro\Filament\Resources;

use App\Filament\Concerns\UsesSentenceCaseLabels;
use App\Modules\Financeiro\Enums\AccountType;
use App\Modules\Financeiro\Filament\Resources\ChartOfAccountResource\Pages;
use App\Modules\Financeiro\Models\ChartOfAccount;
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

class ChartOfAccountResource extends Resource
{
    use UsesSentenceCaseLabels;

    protected static ?string $model = ChartOfAccount::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-list-bullet';

    protected static string|\UnitEnum|null $navigationGroup = 'Financeiro';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'Conta contábil';

    protected static ?string $pluralModelLabel = 'Plano de contas';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Conta contábil')
                    ->schema([
                        Forms\Components\TextInput::make('code')
                            ->label('Código')
                            ->required()
                            ->maxLength(30)
                            ->unique(
                                ignoreRecord: true,
                                modifyRuleUsing: function (Unique $rule): Unique {
                                    $tenant = Filament::getTenant();

                                    return $tenant
                                        ? $rule->where('company_id', $tenant->getKey())
                                        : $rule;
                                },
                            ),
                        Forms\Components\TextInput::make('name')
                            ->label('Nome')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\Select::make('type')
                            ->label('Tipo')
                            ->options(AccountType::options())
                            ->default(AccountType::Expense->value)
                            ->required()
                            ->native(false),
                        Forms\Components\Select::make('parent_id')
                            ->label('Conta pai')
                            ->helperText('Opcional. Use para montar a hierarquia do plano de contas.')
                            ->options(function (?ChartOfAccount $record = null): array {
                                return ChartOfAccount::query()
                                    ->where('company_id', Filament::getTenant()?->getKey())
                                    ->when($record, fn ($query) => $query->whereKeyNot($record->getKey()))
                                    ->orderBy('code')
                                    ->get()
                                    ->mapWithKeys(fn (ChartOfAccount $account): array => [
                                        $account->getKey() => "{$account->code} — {$account->name}",
                                    ])
                                    ->all();
                            })
                            ->searchable()
                            ->native(false)
                            ->nullable(),
                        Forms\Components\Toggle::make('allows_posting')
                            ->label('Aceita lançamentos')
                            ->default(true),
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
                Tables\Columns\TextColumn::make('code')
                    ->label('Código')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('name')
                    ->label('Nome')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('type')
                    ->label('Tipo')
                    ->badge()
                    ->formatStateUsing(fn (?AccountType $state): string => $state?->label() ?? '—')
                    ->color(fn (?AccountType $state): string => $state?->color() ?? 'gray'),
                Tables\Columns\TextColumn::make('parent.code')
                    ->label('Conta pai')
                    ->placeholder('—')
                    ->toggleable(),
                Tables\Columns\IconColumn::make('allows_posting')
                    ->label('Aceita lançamentos')
                    ->boolean(),
                Tables\Columns\IconColumn::make('is_active')
                    ->label('Ativa')
                    ->boolean(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('type')
                    ->label('Tipo')
                    ->options(AccountType::options()),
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
            ->emptyStateIcon('heroicon-o-list-bullet')
            ->emptyStateHeading('Nenhuma conta contábil cadastrada')
            ->emptyStateDescription('Organize o plano de contas da empresa por grupos de ativo, passivo, patrimônio líquido, receitas, custos e despesas.');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListChartOfAccounts::route('/'),
            'create' => Pages\CreateChartOfAccount::route('/create'),
            'edit' => Pages\EditChartOfAccount::route('/{record}/edit'),
        ];
    }
}
