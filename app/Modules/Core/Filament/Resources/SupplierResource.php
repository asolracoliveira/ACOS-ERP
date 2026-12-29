<?php

namespace App\Modules\Core\Filament\Resources;

use App\Filament\Concerns\UsesSentenceCaseLabels;
use App\Modules\Core\Filament\Resources\SupplierResource\Pages;
use App\Modules\Core\Filament\Support\CadastroBulkActions;
use App\Modules\Core\Filament\Support\CadastroForm;
use App\Modules\Core\Filament\Support\CadastroTable;
use App\Modules\Core\Models\Supplier;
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

class SupplierResource extends Resource
{
    use UsesSentenceCaseLabels;

    protected static ?string $model = Supplier::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-building-office-2';

    protected static string|\UnitEnum|null $navigationGroup = 'Cadastros';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'Fornecedor';

    protected static ?string $pluralModelLabel = 'Fornecedores';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            CadastroForm::partySection('Identificação do fornecedor', 'fornecedor', withSupplyType: true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->stackedOnMobile()
            ->searchable(false)
            ->columnManager(false)
            ->reorderableColumns()
            ->columns(CadastroTable::partyColumns('Fornecedor'))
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
                    ...CadastroBulkActions::toggle('Fornecedor', 'Fornecedores'),
                    DeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateIcon('heroicon-o-building-office-2')
            ->emptyStateHeading('Nenhum fornecedor cadastrado')
            ->emptyStateDescription('Cadastre fornecedores para controlar compras e contas a pagar.');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSuppliers::route('/'),
            'create' => Pages\CreateSupplier::route('/create'),
            'edit' => Pages\EditSupplier::route('/{record}/edit'),
        ];
    }
}
