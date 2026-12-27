<?php

namespace App\Modules\Core\Enums;

enum Gender: string
{
    case Female = 'feminino';
    case Male = 'masculino';
    case NonBinary = 'nao_binario';
    case Other = 'outro';
    case PreferNotToSay = 'nao_informar';

    public function label(): string
    {
        return match ($this) {
            self::Female => 'Feminino',
            self::Male => 'Masculino',
            self::NonBinary => 'Não binário',
            self::Other => 'Outro',
            self::PreferNotToSay => 'Prefiro não informar',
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
