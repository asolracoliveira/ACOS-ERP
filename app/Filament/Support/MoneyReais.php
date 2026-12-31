<?php

namespace App\Filament\Support;

use App\Support\Money;
use Filament\Forms\Components\TextInput;

final class MoneyReais
{
    public static function input(string $name, string $label): TextInput
    {
        return TextInput::make($name)
            ->label($label)
            ->prefix('R$')
            ->inputMode('decimal')
            ->placeholder('0,00')
            ->formatStateUsing(fn (mixed $state): string => Money::formatCents(
                Money::toCents(is_float($state) || is_int($state) || is_string($state) ? $state : 0)
            ))
            ->dehydrateStateUsing(fn (mixed $state): string => number_format(
                Money::toCents(is_float($state) || is_int($state) || is_string($state) ? $state : 0) / 100,
                2,
                '.',
                '',
            ));
    }

    public static function marginSummary(mixed $costState, mixed $priceState): string
    {
        $costCents = is_int($costState)
            ? $costState
            : Money::toCents(is_string($costState) || is_float($costState) ? $costState : 0);
        $priceCents = is_int($priceState)
            ? $priceState
            : Money::toCents(is_string($priceState) || is_float($priceState) ? $priceState : 0);

        if ($priceCents <= 0) {
            return '—';
        }

        $margin = round((($priceCents - $costCents) / $priceCents) * 100, 1);
        $summary = 'Margem '.number_format($margin, 1, ',', '.').'%';

        if ($costCents > 0) {
            $markup = round((($priceCents - $costCents) / $costCents) * 100, 1);
            $summary .= ' · Markup '.number_format($markup, 1, ',', '.').'%';
        }

        return $summary;
    }
}
