<?php

namespace App\Modules\Financeiro\Enums;

enum BankEnvironment: string
{
    case Production = 'production';
    case Sandbox = 'sandbox';

    public function label(): string
    {
        return match ($this) {
            self::Production => 'Produção',
            self::Sandbox => 'Sandbox (testes)',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }
}
