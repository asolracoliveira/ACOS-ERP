<?php

namespace App\Modules\Core\Filament\Support;

use App\Modules\Core\Enums\CompanyRole;
use App\Modules\Core\Models\Company;
use Filament\Actions\BulkAction;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Collection;

class CadastroBulkActions
{
    /**
     * Ações em massa de ativar/inativar para cadastros com o campo is_active.
     *
     * @return list<BulkAction>
     */
    public static function toggle(string $singular, string $plural, string $gender = 'm'): array
    {
        $activated = $gender === 'f' ? $singular.' ativada' : $singular.' ativado';
        $activatedPlural = $gender === 'f' ? $plural.' ativadas' : $plural.' ativados';
        $deactivated = $gender === 'f' ? $singular.' inativada' : $singular.' inativado';
        $deactivatedPlural = $gender === 'f' ? $plural.' inativadas' : $plural.' inativados';

        return [
            BulkAction::make('activate')
                ->label('Ativar')
                ->icon('heroicon-o-check-circle')
                ->color('success')
                ->visible(fn (): bool => self::canManage())
                ->authorizeIndividualRecords('update')
                ->action(function (Collection $records) use ($activated, $activatedPlural): void {
                    $records->each(fn ($record): bool => $record->update(['is_active' => true]));

                    Notification::make()
                        ->title($records->count() === 1 ? $activated : $activatedPlural)
                        ->success()
                        ->send();
                })
                ->deselectRecordsAfterCompletion(),
            BulkAction::make('deactivate')
                ->label('Inativar')
                ->icon('heroicon-o-x-circle')
                ->color('warning')
                ->visible(fn (): bool => self::canManage())
                ->authorizeIndividualRecords('update')
                ->action(function (Collection $records) use ($deactivated, $deactivatedPlural): void {
                    $records->each(fn ($record): bool => $record->update(['is_active' => false]));

                    Notification::make()
                        ->title($records->count() === 1 ? $deactivated : $deactivatedPlural)
                        ->warning()
                        ->send();
                })
                ->deselectRecordsAfterCompletion(),
        ];
    }

    public static function canManage(): bool
    {
        $user = auth()->user();
        $tenant = Filament::getTenant();

        return $user !== null
            && $tenant instanceof Company
            && in_array($user->companyRole($tenant), [CompanyRole::Admin, CompanyRole::Gestor], true);
    }
}
