<?php

namespace App\Modules\Financeiro\Enums;

enum PaymentMethodPurpose: string
{
    case Both = 'both';
    case Receivable = 'receivable';
    case Payable = 'payable';

    public function label(): string
    {
        return match ($this) {
            self::Both => 'Ambos',
            self::Receivable => 'Recebimentos',
            self::Payable => 'Pagamentos',
        };
    }

    public function allows(FinancialEntryDirection $direction): bool
    {
        return match ($this) {
            self::Both => true,
            self::Receivable => $direction === FinancialEntryDirection::Receivable,
            self::Payable => $direction === FinancialEntryDirection::Payable,
        };
    }

    /**
     * Valores de propósito aceitos para uma direção financeira.
     *
     * @return list<string>
     */
    public static function valuesFor(FinancialEntryDirection $direction): array
    {
        return [
            self::Both->value,
            $direction === FinancialEntryDirection::Receivable
                ? self::Receivable->value
                : self::Payable->value,
        ];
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
