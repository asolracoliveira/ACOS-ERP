<?php

namespace App\Modules\OrdemServico\Enums;

enum ServiceOrderFinancialStatus: string
{
    case Pending = 'pending';
    case Billed = 'billed';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'A faturar',
            self::Billed => 'Faturado',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Billed => 'success',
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
