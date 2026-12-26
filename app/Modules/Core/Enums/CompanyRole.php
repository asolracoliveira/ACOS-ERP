<?php

namespace App\Modules\Core\Enums;

enum CompanyRole: string
{
    case Admin = 'admin';
    case Gestor = 'gestor';
    case Financeiro = 'financeiro';
    case Tecnico = 'tecnico';
    case Leitura = 'leitura';

    /**
     * Human-readable label for the role.
     */
    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrador',
            self::Gestor => 'Gestor',
            self::Financeiro => 'Financeiro',
            self::Tecnico => 'Técnico',
            self::Leitura => 'Leitura',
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
