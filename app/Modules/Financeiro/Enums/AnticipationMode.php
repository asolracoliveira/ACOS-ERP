<?php

namespace App\Modules\Financeiro\Enums;

enum AnticipationMode: string
{
    case Included = 'included';
    case Separate = 'separate';
    case None = 'none';

    public function label(): string
    {
        return match ($this) {
            self::Included => 'Incluída nas taxas',
            self::Separate => 'Cobrada à parte (Etapa 2)',
            self::None => 'Não se aplica',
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
