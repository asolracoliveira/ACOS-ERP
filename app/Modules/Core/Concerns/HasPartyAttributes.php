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
