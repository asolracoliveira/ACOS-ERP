<?php

namespace App\Modules\Core\Enums;

enum TaxpayerStatus: string
{
    case Yes = 'sim';
    case No = 'nao';
    case Exempt = 'isento';

    public function label(): string
    {
        return match ($this) {
            self::Yes => 'Sim',
            self::No => 'Não',
            self::Exempt => 'Isento',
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
