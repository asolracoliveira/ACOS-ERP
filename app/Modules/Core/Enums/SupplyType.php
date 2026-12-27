<?php

namespace App\Modules\Core\Enums;

enum SupplyType: string
{
    case Product = 'produto';
    case Input = 'insumo';
    case Service = 'servico';

    public function label(): string
    {
        return match ($this) {
            self::Product => 'Produto',
            self::Input => 'Insumo',
            self::Service => 'Serviço',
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
