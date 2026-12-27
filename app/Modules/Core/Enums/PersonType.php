<?php

namespace App\Modules\Core\Enums;

enum PersonType: string
{
    case Individual = 'individual';
    case LegalEntity = 'legal_entity';

    public function label(): string
    {
        return match ($this) {
            self::Individual => 'Pessoa física',
            self::LegalEntity => 'Pessoa jurídica',
        };
    }

    /**
     * Select options keyed by the stored value.
     *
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
