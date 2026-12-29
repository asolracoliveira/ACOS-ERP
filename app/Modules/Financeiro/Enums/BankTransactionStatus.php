<?php

namespace App\Modules\Financeiro\Enums;

enum BankTransactionStatus: string
{
    case Pending = 'pending';
    case Reconciled = 'reconciled';
    case Ignored = 'ignored';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pendente',
            self::Reconciled => 'Conciliado',
            self::Ignored => 'Ignorado',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Reconciled => 'success',
            self::Ignored => 'gray',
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
