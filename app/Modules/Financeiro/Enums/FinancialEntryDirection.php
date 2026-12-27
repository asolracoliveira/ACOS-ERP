<?php

namespace App\Modules\Financeiro\Enums;

enum FinancialEntryDirection: string
{
    case Payable = 'payable';
    case Receivable = 'receivable';

    public function label(): string
    {
        return match ($this) {
            self::Payable => 'A pagar',
            self::Receivable => 'A receber',
        };
    }

    public function accountType(): AccountType
    {
        return match ($this) {
            self::Payable => AccountType::Expense,
            self::Receivable => AccountType::Income,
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
