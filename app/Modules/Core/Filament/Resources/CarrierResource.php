<?php

namespace App\Modules\Core\Filament\Resources;

use App\Filament\Concerns\UsesSentenceCaseLabels;
use App\Modules\Core\Filament\Resources\CarrierResource\Pages;
use App\Modules\Core\Filament\Support\CadastroBulkActions;
use App\Modules\Core\Filament\Support\CadastroForm;
use App\Modules\Core\Filament\Support\CadastroTable;
use App\Modules\Core\Models\Carrier;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;

class CarrierResource extends Resource
{
    use UsesSentenceCaseLabels;

    protected static ?string $model = Carrier::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-truck';

    protected static string|\UnitEnum|null $navigationGroup = 'Cadastros';

    protected static ?int $navigationSort = 5;

    protected static ?string $modelLabel = 'Transportadora';

    protected static ?string $pluralModelLabel = 'Transportadoras';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            CadastroForm::partySection('Identificação da transportadora', 'transportadora'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->stackedOnMobile()
            ->searchable(false)
            ->columnManager(false)
            ->reorderableColumns()
            ->columns(CadastroTable::partyColumns('Transportadora'))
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
                    ...CadastroBulkActions::toggle('Transportadora', 'Transportadoras', 'f'),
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
