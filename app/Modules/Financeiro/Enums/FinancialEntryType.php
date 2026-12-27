<?php

namespace App\Modules\Financeiro\Enums;

enum FinancialEntryType: string
{
    case OneTime = 'one_time';
    case Recurring = 'recurring';
    case Installment = 'installment';

    public function label(): string
    {
        return match ($this) {
            self::OneTime => 'Eventual',
            self::Recurring => 'Recorrente',
            self::Installment => 'Parcelado',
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
