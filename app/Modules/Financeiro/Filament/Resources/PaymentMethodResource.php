<?php

namespace App\Modules\Financeiro\Filament\Resources;

use App\Filament\Concerns\UsesSentenceCaseLabels;
use App\Modules\Core\Enums\CompanyRole;
use App\Modules\Core\Filament\Support\CadastroBulkActions;
use App\Modules\Core\Models\Company;
use App\Modules\Financeiro\Enums\PaymentMethodType;
use App\Modules\Financeiro\Filament\Resources\PaymentMethodResource\Pages;
use App\Modules\Financeiro\Models\PaymentMethod;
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
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Validation\Rules\Unique;

class PaymentMethodResource extends Resource
{
    use UsesSentenceCaseLabels;

    protected static ?string $model = PaymentMethod::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-credit-card';

    protected static string|\UnitEnum|null $navigationGroup = 'Financeiro';

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'Meio de pagamento';

    protected static ?string $pluralModelLabel = 'Meios de pagamento';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Identificação do meio de pagamento')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('Nome')
                            ->required()
                            ->maxLength(255)
                            ->disabled(fn (?PaymentMethod $record): bool => (bool) $record?->is_system)
                            ->unique(
                                ignoreRecord: true,
                                modifyRuleUsing: function (Unique $rule): Unique {
                                    $tenant = Filament::getTenant();

                                    return $tenant
                                        ? $rule->where('company_id', $tenant->getKey())->whereNull('deleted_at')
                                        : $rule->whereNull('deleted_at');
                                },
                            )
                            ->columnSpan(['default' => 12, 'sm' => 6, 'lg' => 6]),
                        Forms\Components\Select::make('type')
                            ->label('Tipo')
                            ->options(PaymentMethodType::options())
                            ->default(PaymentMethodType::Pix->value)
                            ->required()
                            ->native(false)
                            ->disabled(fn (?PaymentMethod $record): bool => (bool) $record?->is_system)
                            ->columnSpan(['default' => 12, 'sm' => 6, 'lg' => 3]),
                        Forms\Components\Toggle::make('is_active')
                            ->label('Ativo')
                            ->default(true)
                            ->columnSpan(['default' => 12, 'sm' => 6, 'lg' => 3]),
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
            ->defaultSort('position')
            ->reorderable(
                'position',
                condition: fn (): bool => self::canReorderPaymentMethods(),
            )
            ->authorizeReorder(fn (): bool => self::canReorderPaymentMethods())
            ->reorderRecordsTriggerAction(fn (Action $action): Action => $action->hidden())
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Nome')
                    ->sortable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('type')
                    ->label('Tipo')
                    ->formatStateUsing(fn (?PaymentMethodType $state): string => $state?->label() ?? '—')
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
                    ->iconButton()
                    ->visible(fn (PaymentMethod $record): bool => ! $record->is_system),
                RestoreAction::make()
                    ->iconButton()
                    ->color('success'),
                ForceDeleteAction::make()
                    ->iconButton()
                    ->visible(fn (PaymentMethod $record): bool => $record->trashed() && ! $record->is_system),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    ...CadastroBulkActions::toggle('Meio de pagamento', 'Meios de pagamento'),
                    DeleteBulkAction::make()
                        ->authorizeIndividualRecords('delete'),
                    RestoreBulkAction::make()
                        ->authorizeIndividualRecords('restore'),
                    ForceDeleteBulkAction::make()
                        ->authorizeIndividualRecords('forceDelete'),
                ]),
            ])
            ->emptyStateIcon('heroicon-o-credit-card')
            ->emptyStateHeading('Nenhum meio de pagamento cadastrado')
            ->emptyStateDescription('Cadastre dinheiro, PIX, cartão e outras formas de recebimento.');
    }

    public static function canReorderPaymentMethods(): bool
    {
        $user = auth()->user();
        $tenant = Filament::getTenant();

        return $user !== null
            && $tenant instanceof Company
            && in_array($user->companyRole($tenant), [CompanyRole::Admin, CompanyRole::Gestor, CompanyRole::Financeiro], true);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPaymentMethods::route('/'),
            'create' => Pages\CreatePaymentMethod::route('/create'),
            'edit' => Pages\EditPaymentMethod::route('/{record}/edit'),
        ];
    }
}
