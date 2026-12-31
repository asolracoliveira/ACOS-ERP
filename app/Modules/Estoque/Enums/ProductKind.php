<?php

namespace App\Modules\Estoque\Enums;

enum ProductKind: string
{
    case Simple = 'simple';

    case Variable = 'variable';

    case Kit = 'kit';

    public function label(): string
    {
        return match ($this) {
            self::Simple => 'Produto simples',
            self::Variable => 'Produto com variações',
            self::Kit => 'Kit de produtos',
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
