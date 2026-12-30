<?php

namespace App\Modules\Financeiro\Filament\Resources;

use App\Modules\Financeiro\Enums\FinancialEntryDirection;
use App\Modules\Financeiro\Filament\Resources\Concerns\FinancialAccountResource;
use App\Modules\Financeiro\Filament\Resources\ReceivableResource\Pages;

class ReceivableResource extends FinancialAccountResource
{
    protected static ?string $slug = 'accounts-receivable';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-arrow-down-tray';

    protected static ?int $navigationSort = 8;

    protected static ?string $modelLabel = 'Conta a receber';

    protected static ?string $pluralModelLabel = 'Contas a receber';

    protected static ?string $navigationLabel = 'Contas a receber';

    public static function direction(): FinancialEntryDirection
    {
        return FinancialEntryDirection::Receivable;
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListReceivables::route('/'),
            'create' => Pages\CreateReceivable::route('/create'),
            'edit' => Pages\EditReceivable::route('/{record}/edit'),
        ];
    }
}
