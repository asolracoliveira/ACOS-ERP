<?php

namespace App\Modules\Financeiro\Enums;

enum CardFeeBearer: string
{
    case Merchant = 'merchant';
    case Customer = 'customer';

    public function label(): string
    {
        return match ($this) {
            self::Merchant => 'Estabelecimento (absorve)',
            self::Customer => 'Cliente (repassa)',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::Merchant => 'Absorvida',
            self::Customer => 'Repassada',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Merchant => 'gray',
            self::Customer => 'warning',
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
