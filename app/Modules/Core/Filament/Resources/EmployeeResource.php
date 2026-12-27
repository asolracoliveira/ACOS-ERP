<?php

namespace App\Modules\Core\Filament\Resources;

use App\Filament\Concerns\UsesSentenceCaseLabels;
use App\Modules\Core\Filament\Resources\EmployeeResource\Pages;
use App\Modules\Core\Models\Employee;
use Carbon\CarbonImmutable;
use Closure;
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
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Validation\Rules\Unique;

class EmployeeResource extends Resource
{
    use UsesSentenceCaseLabels;

    protected static ?string $model = Employee::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-briefcase';

    protected static string|\UnitEnum|null $navigationGroup = 'Cadastros';

    protected static ?int $navigationSort = 5;

    protected static ?string $modelLabel = 'Funcionário';

    protected static ?string $pluralModelLabel = 'Funcionários';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Identificação')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('Nome completo')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),
                        Forms\Components\TextInput::make('document')
                            ->label('CPF')
                            ->helperText('Somente números: 11 dígitos.')
                            ->maxLength(11)
                            ->regex('/^\d{11}$/')
                            ->unique(
                                ignoreRecord: true,
                                modifyRuleUsing: function (Unique $rule): Unique {
                                    $tenant = Filament::getTenant();

                                    return $tenant
                                        ? $rule->where('company_id', $tenant->getKey())
                                        : $rule;
                                },
                            ),
                        Forms\Components\TextInput::make('email')
                            ->label('E-mail')
                            ->email()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('phone')
                            ->label('Telefone / WhatsApp')
                            ->tel()
                            ->maxLength(20),
                        Forms\Components\TextInput::make('position')
                            ->label('Cargo')
                            ->maxLength(255),
                        Forms\Components\TextInput::make('department')
                            ->label('Setor / Departamento')
                            ->maxLength(255),
                        Forms\Components\DatePicker::make('hired_at')
                            ->label('Data de admissão'),
                        Forms\Components\DatePicker::make('terminated_at')
                            ->label('Data de demissão')
                            ->rules([
                                fn (Get $get): Closure => function (string $attribute, $value, Closure $fail) use ($get): void {
                                    $hiredAt = $get('hired_at');

                                    if (
                                        filled($value)
                                        && filled($hiredAt)
                                        && CarbonImmutable::parse((string) $value)->lt(CarbonImmutable::parse((string) $hiredAt))
                                    ) {
                                        $fail('A data de demissão deve ser igual ou posterior à data de admissão.');
                                    }
                                },
                            ]),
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
            ->defaultSort('name')
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Nome completo')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('document')
                    ->label('CPF')
                    ->searchable()
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('position')
                    ->label('Cargo')
                    ->searchable()
                    ->placeholder('—')
                    ->wrap(),
                Tables\Columns\TextColumn::make('department')
                    ->label('Setor')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('email')
                    ->label('E-mail')
                    ->searchable()
                    ->placeholder('—')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('phone')
                    ->label('Telefone')
                    ->placeholder('—')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('hired_at')
                    ->label('Admissão')
                    ->date('d/m/Y')
                    ->placeholder('—')
                    ->sortable(),
                Tables\Columns\TextColumn::make('terminated_at')
                    ->label('Demissão')
                    ->date('d/m/Y')
                    ->placeholder('—')
                    ->sortable()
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
            ->emptyStateIcon('heroicon-o-briefcase')
            ->emptyStateHeading('Nenhum funcionário cadastrado')
            ->emptyStateDescription('Cadastre funcionários para organizar a equipe, cargos e admissões da empresa.');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListEmployees::route('/'),
            'create' => Pages\CreateEmployee::route('/create'),
            'edit' => Pages\EditEmployee::route('/{record}/edit'),
        ];
    }
}
