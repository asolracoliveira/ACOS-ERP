<?php

declare(strict_types=1);

namespace App\Support;

final class Money
{
    /**
     * Convert a human-entered amount (e.g. "1.234,56" or "1234.56") to integer cents.
     */
    public static function toCents(string|int|float|null $value): int
    {
        if ($value === null) {
            return 0;
        }

        $raw = trim((string) $value);
        $raw = preg_replace('/[^\d,.\-]/', '', $raw) ?? '';

        if ($raw === '' || $raw === '-') {
            return 0;
        }

        $negative = str_starts_with($raw, '-');
        $raw = ltrim($raw, '-');

        if (str_contains($raw, ',')) {
            $raw = str_replace('.', '', $raw);
            $raw = str_replace(',', '.', $raw);
        }

        [$whole, $fraction] = array_pad(explode('.', $raw, 2), 2, '0');
        $fraction = substr(str_pad($fraction, 2, '0'), 0, 2);

        $cents = ((int) $whole) * 100 + (int) $fraction;

        return $negative ? -$cents : $cents;
    }

    /**
     * Format integer cents as a Brazilian decimal string.
     */
    public static function formatCents(int|string|null $cents): string
    {
        return number_format(((int) $cents) / 100, 2, ',', '.');
    }

    /**
     * Format integer cents as an input-friendly dot decimal string (e.g. 1234.56).
     */
    public static function inputCents(int|string|null $cents): string
    {
        return number_format(((int) $cents) / 100, 2, '.', '');
    }
}
