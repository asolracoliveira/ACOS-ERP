<?php

namespace App\Modules\Financeiro\Filament\Resources;

use App\Filament\Concerns\UsesSentenceCaseLabels;
use App\Modules\Financeiro\Filament\Resources\AcquirerResource\Pages;
use App\Modules\Financeiro\Models\Acquirer;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\Rules\Unique;

class AcquirerResource extends Resource
{
    use UsesSentenceCaseLabels;

    protected static ?string $model = Acquirer::class;

    protected static bool $isScopedToTenant = false;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-building-storefront';

    protected static string|\UnitEnum|null $navigationGroup = 'Financeiro';

    protected static ?int $navigationSort = 4;

    protected static ?string $modelLabel = 'Adquirente';

    protected static ?string $pluralModelLabel = 'Adquirentes';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Dados do adquirente')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('Nome')
                            ->required()
                            ->maxLength(255)
                            ->unique(
                                ignoreRecord: true,
                                modifyRuleUsing: fn (Unique $rule): Unique => $rule->whereNull('deleted_at'),
                            )
                            ->columnSpan(['default' => 12, 'sm' => 12, 'lg' => 9]),
                        Forms\Components\Toggle::make('is_active')
                            ->label('Ativo')
                            ->default(true)
                            ->columnSpan(['default' => 12, 'sm' => 12, 'lg' => 3]),
                        Forms\Components\FileUpload::make('logo_upload')
                            ->label('Logo')
                            ->disk('public')
                            ->directory('acquirer-logos')
                            ->image()
                            ->acceptedFileTypes(['image/png', 'image/jpeg', 'image/webp'])
                            ->maxSize(512)
                            ->helperText('Opcional — envie PNG, JPG ou WebP para definir ou substituir o logo.')
                            ->columnSpan(['default' => 12, 'sm' => 12, 'lg' => 6]),
                        Forms\Components\Placeholder::make('current_logo')
                            ->label('Logo atual')
                            ->content(fn (?Acquirer $record): Htmlable => $record?->logoUrl()
                                ? new HtmlString('<img src="'.e($record->logoUrl()).'" alt="Logo do adquirente" style="height:72px;max-width:200px;object-fit:contain">')
                                : new HtmlString('<span style="color:#71717a;font-size:0.875rem">Sem logo cadastrado</span>'))
                            ->visible(fn (?Acquirer $record): bool => $record !== null)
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
                    ->label('Adquirente')
                    ->formatStateUsing(fn (string $state, Acquirer $record): HtmlString => new HtmlString(
                        '<span class="acos-bank-cell">'.$record->logoHtml(50).'<span class="acos-bank-cell-name">'.e($state).'</span></span>'
                    ))
                    ->html()
                    ->wrap()
                    ->sortable()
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
                    DeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateIcon('heroicon-o-credit-card')
            ->emptyStateHeading('Nenhum adquirente cadastrado')
            ->emptyStateDescription('Cadastre adquirentes para identificá-los na conciliação de cartões.');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAcquirers::route('/'),
            'create' => Pages\CreateAcquirer::route('/create'),
            'edit' => Pages\EditAcquirer::route('/{record}/edit'),
        ];
    }
}
