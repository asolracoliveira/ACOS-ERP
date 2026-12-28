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

    /**
     * Tipos de conta contábil aceitos na direção.
     *
     * @return list<AccountType>
     */
    public function allowedAccountTypes(): array
    {
        return match ($this) {
            self::Payable => [AccountType::Deduction, AccountType::Cost, AccountType::Expense],
            self::Receivable => [AccountType::Income],
        };
    }

    public function accountTypeLabel(): string
    {
        return match ($this) {
            self::Payable => 'dedução, custo ou despesa',
            self::Receivable => 'receita',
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
