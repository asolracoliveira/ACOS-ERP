<?php

namespace App\Modules\Financeiro\Filament\Resources;

use App\Modules\Financeiro\Enums\FinancialEntryDirection;
use App\Modules\Financeiro\Filament\Resources\Concerns\FinancialAccountResource;
use App\Modules\Financeiro\Filament\Resources\PayableResource\Pages;

class PayableResource extends FinancialAccountResource
{
    protected static ?string $slug = 'accounts-payable';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-arrow-up-tray';

    protected static ?int $navigationSort = 4;

    protected static ?string $modelLabel = 'Conta a pagar';

    protected static ?string $pluralModelLabel = 'Contas a pagar';

    protected static ?string $navigationLabel = 'Contas a pagar';

    public static function direction(): FinancialEntryDirection
    {
        return FinancialEntryDirection::Payable;
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPayables::route('/'),
            'create' => Pages\CreatePayable::route('/create'),
            'edit' => Pages\EditPayable::route('/{record}/edit'),
        ];
    }
}
