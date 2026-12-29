<?php

namespace App\Modules\Financeiro\Filament\Resources;

use App\Filament\Concerns\UsesSentenceCaseLabels;
use App\Modules\Core\Enums\CompanyRole;
use App\Modules\Core\Filament\Support\CadastroBulkActions;
use App\Modules\Core\Models\Company;
use App\Modules\Financeiro\Enums\PaymentMethodPurpose;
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

    protected static ?int $navigationSort = 4;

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
                            ->unique(
                                ignoreRecord: true,
                                modifyRuleUsing: function (Unique $rule): Unique {
                                    $tenant = Filament::getTenant();

                                    return $tenant
                                        ? $rule->where('company_id', $tenant->getKey())->whereNull('deleted_at')
                                        : $rule->whereNull('deleted_at');
                                },
                            )
                            ->columnSpan(['default' => 12, 'sm' => 6, 'lg' => 4]),
                        Forms\Components\TextInput::make('type')
                            ->label('Tipo')
                            ->placeholder('Selecione ou digite um tipo')
                            ->datalist(fn (): array => Filament::getTenant() instanceof Company
                                ? array_values(PaymentMethod::typeOptions(Filament::getTenant()))
                                : [])
                            ->required()
                            ->maxLength(30)
                            ->dehydrateStateUsing(fn (?string $state): string => trim((string) $state))
                            ->columnSpan(['default' => 12, 'sm' => 6, 'lg' => 3]),
                        Forms\Components\Select::make('purpose')
                            ->label('Finalidade')
                            ->options(PaymentMethodPurpose::options())
                            ->default(PaymentMethodPurpose::Both->value)
                            ->required()
                            ->native(false)
                            ->columnSpan(['default' => 12, 'sm' => 6, 'lg' => 3]),
                        Forms\Components\Toggle::make('is_active')
                            ->label('Ativo')
                            ->default(true)
                            ->columnSpan(['default' => 12, 'sm' => 6, 'lg' => 2]),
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
                    ->placeholder('—')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('purpose')
                    ->label('Finalidade')
                    ->formatStateUsing(fn (mixed $state): string => $state instanceof PaymentMethodPurpose
                        ? $state->label()
                        : (PaymentMethodPurpose::tryFrom((string) $state)?->label() ?? '—'))
                    ->placeholder('—')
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
                    ...CadastroBulkActions::toggle('Meio de pagamento', 'Meios de pagamento'),
                    DeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateIcon('heroicon-o-credit-card')
            ->emptyStateHeading('Nenhum meio de pagamento cadastrado')
            ->emptyStateDescription('Cadastre dinheiro, PIX, cartão e outras formas de pagamento e recebimento.');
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
