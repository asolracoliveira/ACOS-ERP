<?php

namespace App\Filament\Support;

use App\Support\Money;
use Filament\Forms\Components\TextInput;

final class MoneyInput
{
    public static function make(string $name, string $label): TextInput
    {
        return TextInput::make($name)
            ->label($label)
            ->prefix('R$')
            ->inputMode('decimal')
            ->placeholder('0,00')
            ->formatStateUsing(fn (mixed $state): string => Money::inputCents($state))
            ->dehydrateStateUsing(fn (mixed $state): int => Money::toCents($state));
    }
}
