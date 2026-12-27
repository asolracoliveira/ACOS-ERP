<?php

namespace App\Modules\Core\Concerns;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Support\Str;

trait HasPartyAttributes
{
    /**
     * Normalize document to digits only.
     */
    public static function normalizeDocument(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $value);

        return $digits === '' || $digits === null ? null : $digits;
    }

    /**
     * Normalize the stored CPF/CNPJ to digits.
     */
    protected function document(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value): ?string => $value,
            set: fn (?string $value): ?string => self::normalizeDocument($value),
        );
    }

    /**
     * Formata CPF (11 dígitos) ou CNPJ (14 dígitos) para exibição.
     */
    public static function formatDocument(?string $value): ?string
    {
        $digits = self::normalizeDocument($value);

        if ($digits === null) {
            return null;
        }

        return match (strlen($digits)) {
            11 => preg_replace('/^(\d{3})(\d{3})(\d{3})(\d{2})$/', '$1.$2.$3-$4', $digits) ?? $digits,
            14 => preg_replace('/^(\d{2})(\d{3})(\d{3})(\d{4})(\d{2})$/', '$1.$2.$3/$4-$5', $digits) ?? $digits,
            default => $digits,
        };
    }

    /**
     * Formata telefone fixo (10 dígitos) ou celular (11 dígitos) para exibição.
     */
    public static function formatPhone(?string $value): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $value) ?? '';

        if ($digits === '') {
            return null;
        }

        return match (strlen($digits)) {
            10 => preg_replace('/^(\d{2})(\d{4})(\d{4})$/', '($1) $2-$3', $digits) ?? $digits,
            11 => preg_replace('/^(\d{2})(\d{5})(\d{4})$/', '($1) $2-$3', $digits) ?? $digits,
            default => (string) $value,
        };
    }

    /**
     * Normalize the stored e-mail to lowercase.
     */
    protected function email(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value): ?string => $value,
            set: fn (?string $value): ?string => filled($value) ? Str::lower(trim($value)) : null,
        );
    }
}
