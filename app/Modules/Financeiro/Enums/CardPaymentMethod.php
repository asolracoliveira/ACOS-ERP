<?php

namespace App\Modules\Financeiro\Enums;

enum CardPaymentMethod: string
{
    case Credit = 'credit';
    case Debit = 'debit';
    case Pix = 'pix';

    public function label(): string
    {
        return match ($this) {
            self::Credit => 'Crédito',
            self::Debit => 'Débito',
            self::Pix => 'PIX',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Credit => 'info',
            self::Debit => 'success',
            self::Pix => 'gray',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }
}
