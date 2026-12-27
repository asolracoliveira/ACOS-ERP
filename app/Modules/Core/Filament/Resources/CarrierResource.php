<?php

namespace App\Modules\Core\Filament\Resources;

use App\Filament\Concerns\UsesSentenceCaseLabels;
use App\Modules\Core\Enums\PersonType;
use App\Modules\Core\Filament\Resources\CarrierResource\Pages;
use App\Modules\Core\Models\Carrier;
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

class CarrierResource extends Resource
{
    use UsesSentenceCaseLabels;

    protected static ?string $model = Carrier::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-truck';

    protected static string|\UnitEnum|null $navigationGroup = 'Cadastros';

    protected static ?int $navigationSort = 4;

    protected static ?string $modelLabel = 'Transportadora';

    protected static ?string $pluralModelLabel = 'Transportadoras';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Identificação')
                    ->schema([
                        Forms\Components\Select::make('person_type')
                            ->label('Tipo de pessoa')
                            ->options(PersonType::options())
                            ->default(PersonType::Individual->value)
                            ->required()
                            ->native(false),
                        Forms\Components\TextInput::make('document')
                            ->label('CPF / CNPJ')
                            ->helperText('Somente números: 11 dígitos (CPF) ou 14 (CNPJ).')
                            ->maxLength(14)
                            ->regex('/^\d{11}$|^\d{14}$/')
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
                            ->label('Nome / Razão social')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),
                        Forms\Components\TextInput::make('trade_name')
                            ->label('Nome fantasia')
                            ->maxLength(255)
                            ->columnSpanFull(),
                        Forms\Components\TextInput::make('email')
                            ->label('E-mail')
                            ->email()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('phone')
                            ->label('Telefone / WhatsApp')
                            ->tel()
                            ->maxLength(20),
                    ])
                    ->columns(2),
                Section::make('Endereço')
                    ->schema([
                        Forms\Components\TextInput::make('address_postal_code')
                            ->label('CEP')
                            ->maxLength(8),
                        Forms\Components\TextInput::make('address_street')
                            ->label('Logradouro')
                            ->maxLength(255),
                        Forms\Components\TextInput::make('address_number')
                            ->label('Número')
                            ->maxLength(20),
                        Forms\Components\TextInput::make('address_complement')
                            ->label('Complemento')
                            ->maxLength(255),
                        Forms\Components\TextInput::make('address_district')
                            ->label('Bairro')
                            ->maxLength(255),
                        Forms\Components\TextInput::make('address_city')
                            ->label('Cidade')
                            ->maxLength(255),
                        Forms\Components\TextInput::make('address_state')
                            ->label('UF')
                            ->maxLength(2),
                    ])
                    ->columns(3),
                Section::make('Observações')
                    ->schema([
                        Forms\Components\Textarea::make('notes')
                            ->label('Observações')
                            ->rows(3)
                            ->columnSpanFull(),
                        Forms\Components\Toggle::make('is_active')
                            ->label('Ativo')
                            ->default(true),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Nome / Razão social')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('person_type')
                    ->label('Tipo')
                    ->formatStateUsing(fn (?PersonType $state): string => $state?->label() ?? '—'),
                Tables\Columns\TextColumn::make('document')
                    ->label('CPF / CNPJ')
                    ->searchable()
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('email')
                    ->label('E-mail')
                    ->searchable()
                    ->placeholder('—')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('phone')
                    ->label('Telefone')
                    ->placeholder('—')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('address_city')
                    ->label('Cidade')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\IconColumn::make('is_active')
                    ->label('Ativo')
                    ->boolean(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Criado em')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('Ativo'),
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
            ->emptyStateIcon('heroicon-o-truck')
            ->emptyStateHeading('Nenhuma transportadora cadastrada')
            ->emptyStateDescription('Cadastre transportadoras para organizar fretes, entregas e despesas de transporte.');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCarriers::route('/'),
            'create' => Pages\CreateCarrier::route('/create'),
            'edit' => Pages\EditCarrier::route('/{record}/edit'),
        ];
    }
}
