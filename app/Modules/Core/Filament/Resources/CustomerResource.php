<?php

namespace App\Modules\Core\Filament\Resources;

use App\Filament\Concerns\UsesSentenceCaseLabels;
use App\Modules\Core\Enums\CompanyRole;
use App\Modules\Core\Filament\Resources\CustomerResource\Pages;
use App\Modules\Core\Filament\Support\CadastroForm;
use App\Modules\Core\Filament\Support\CadastroTable;
use App\Modules\Core\Models\Company;
use App\Modules\Core\Models\Customer;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;

class CustomerResource extends Resource
{
    use UsesSentenceCaseLabels;

    protected static ?string $model = Customer::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-user-group';

    protected static string|\UnitEnum|null $navigationGroup = 'Cadastros';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'Cliente';

    protected static ?string $pluralModelLabel = 'Clientes';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            CadastroForm::partySection('Identificação do cliente', 'cliente'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->stackedOnMobile()
            ->searchable(false)
            ->columnManager(false)
            ->reorderableColumns()
            ->columns(CadastroTable::partyColumns('Cliente'))
            ->recordActions([
                Action::make('print')
                    ->label('Imprimir / PDF')
                    ->icon('heroicon-o-printer')
                    ->iconButton()
                    ->url(fn (Customer $record): string => route('customers.print', $record))
                    ->openUrlInNewTab()
                    ->visible(fn (Customer $record): bool => ! $record->trashed() && (bool) auth()->user()?->can('view', $record)),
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
                    BulkAction::make('activate')
                        ->label('Ativar')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->visible(fn (): bool => self::canManageCustomers())
                        ->authorizeIndividualRecords('update')
                        ->action(function (Collection $records): void {
                            $records->each(fn (Customer $record): bool => $record->update(['is_active' => true]));

                            Notification::make()
                                ->title($records->count() === 1 ? 'Cliente ativado' : 'Clientes ativados')
                                ->success()
                                ->send();
                        })
                        ->deselectRecordsAfterCompletion(),
                    BulkAction::make('deactivate')
                        ->label('Inativar')
                        ->icon('heroicon-o-x-circle')
                        ->color('warning')
                        ->visible(fn (): bool => self::canManageCustomers())
                        ->authorizeIndividualRecords('update')
                        ->action(function (Collection $records): void {
                            $records->each(fn (Customer $record): bool => $record->update(['is_active' => false]));

                            Notification::make()
                                ->title($records->count() === 1 ? 'Cliente inativado' : 'Clientes inativados')
                                ->warning()
                                ->send();
                        })
                        ->deselectRecordsAfterCompletion(),
                    DeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateIcon('heroicon-o-user-group')
            ->emptyStateHeading('Nenhum cliente cadastrado')
            ->emptyStateDescription('Cadastre clientes para vincular chamados, ordens de serviço e lançamentos financeiros.');
    }

    private static function canManageCustomers(): bool
    {
        $user = auth()->user();
        $tenant = Filament::getTenant();

        return $user !== null
            && $tenant instanceof Company
            && in_array($user->companyRole($tenant), [CompanyRole::Admin, CompanyRole::Gestor], true);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCustomers::route('/'),
            'create' => Pages\CreateCustomer::route('/create'),
            'edit' => Pages\EditCustomer::route('/{record}/edit'),
        ];
    }
}
