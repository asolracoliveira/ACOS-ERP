<?php

namespace App\Modules\Estoque\Filament\Resources;

use App\Filament\Concerns\UsesSentenceCaseLabels;
use App\Filament\Support\MoneyReais;
use App\Modules\Core\Filament\Support\CadastroBulkActions;
use App\Modules\Estoque\Filament\Resources\ServiceResource\Pages;
use App\Modules\Estoque\Models\Service;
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
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rules\Unique;

class ServiceResource extends Resource
{
    use UsesSentenceCaseLabels;

    protected static ?string $model = Service::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-wrench-screwdriver';

    protected static string|\UnitEnum|null $navigationGroup = 'Estoque';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'Serviço';

    protected static ?string $pluralModelLabel = 'Serviços';

    /**
     * @return array<string, int|string>
     */
    protected static function span(int $lg, int $sm = 6): array
    {
        return ['default' => 12, 'sm' => $sm, 'lg' => $lg];
    }

    public static function applyServiceSearch(Builder $query, string $term): Builder
    {
        $term = trim($term);

        if ($term === '') {
            return $query;
        }

        return $query->where(function (Builder $query) use ($term): void {
            $like = "%{$term}%";

            $query->where('code', 'like', $like)
                ->orWhere('name', 'like', $like)
                ->orWhere('description', 'like', $like);
        });
    }

    public static function form(Schema $schema): Schema
    {
        $tenantId = fn (): ?string => Filament::getTenant()?->getKey();

        return $schema
            ->components([
                Section::make('Dados do serviço')
                    ->schema([
                        Forms\Components\TextInput::make('code')
                            ->label('Código')
                            ->placeholder('Automático (ex.: 0001)')
                            ->maxLength(30)
                            ->regex('/^\d{4,}$/')
                            ->validationMessages([
                                'regex' => 'O código deve conter somente números, com pelo menos 4 dígitos (ex.: 0001).',
                            ])
                            ->unique(
                                ignoreRecord: true,
                                modifyRuleUsing: function (Unique $rule) use ($tenantId): Unique {
                                    $tenant = $tenantId();

                                    return $tenant ? $rule->where('company_id', $tenant) : $rule;
                                },
                            )
                            ->columnSpan(self::span(2)),
                        Forms\Components\TextInput::make('name')
                            ->label('Nome')
                            ->required()
                            ->maxLength(255)
                            ->columnSpan(self::span(6)),
                        Forms\Components\Toggle::make('is_active')
                            ->label('Ativo')
                            ->default(true)
                            ->columnSpan(self::span(2)),
                        MoneyReais::input('cost_cents', 'Custo')
                            ->default(0)
                            ->required()
                            ->live(onBlur: true)
                            ->columnSpan(self::span(3)),
                        MoneyReais::input('price_cents', 'Preço de venda')
                            ->default(0)
                            ->required()
                            ->live(onBlur: true)
                            ->columnSpan(self::span(3)),
                        TextEntry::make('margin_display')
                            ->label('Margem / markup')
                            ->state(fn (Get $get): string => MoneyReais::marginSummary($get('cost_cents'), $get('price_cents')))
                            ->columnSpan(self::span(3)),
                        Forms\Components\Textarea::make('description')
                            ->label('Descrição')
                            ->rows(3)
                            ->columnSpanFull(),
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
            ->searchUsing(fn (Builder $query, string $search): Builder => static::applyServiceSearch($query, $search))
            ->columnManager(false)
            ->reorderableColumns()
            ->defaultSort('name')
            ->columns([
                Tables\Columns\TextColumn::make('code')
                    ->label('Código')
                    ->searchable()
                    ->sortable()
                    ->toggleable()
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('name')
                    ->label('Serviço')
                    ->searchable()
                    ->sortable()
                    ->toggleable()
                    ->wrap(),
                Tables\Columns\TextColumn::make('price_cents')
                    ->label('Preço')
                    ->money('BRL')
                    ->sortable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('cost_cents')
                    ->label('Custo')
                    ->money('BRL')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->visibleFrom('2xl'),
                Tables\Columns\TextColumn::make('margin')
                    ->label('Margem')
                    ->state(fn (Service $record): string => $record->marginPercent() !== null
                        ? number_format($record->marginPercent(), 1, ',', '.').'%'
                        : '—')
                    ->toggleable()
                    ->visibleFrom('xl'),
                Tables\Columns\IconColumn::make('is_active')
                    ->label('Ativo')
                    ->boolean()
                    ->toggleable()
                    ->visibleFrom('lg'),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Criado em')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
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
                    ...CadastroBulkActions::toggle('Serviço', 'Serviços'),
                    DeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateIcon('heroicon-o-wrench-screwdriver')
            ->emptyStateHeading('Nenhum serviço cadastrado')
            ->emptyStateDescription('Cadastre serviços com preço e custo para usar nos itens de vendas e ordens de serviço.');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListServices::route('/'),
            'create' => Pages\CreateService::route('/create'),
            'edit' => Pages\EditService::route('/{record}/edit'),
        ];
    }
}
