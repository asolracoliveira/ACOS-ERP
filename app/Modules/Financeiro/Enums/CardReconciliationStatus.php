<?php

namespace App\Modules\Financeiro\Enums;

enum CardReconciliationStatus: string
{
    case Pending = 'pending';
    case Reconciled = 'reconciled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pendente',
            self::Reconciled => 'Conciliado',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Reconciled => 'success',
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
