<?php

namespace App\Modules\Financeiro\Enums;

enum AccountType: string
{
    case Asset = 'asset';
    case Liability = 'liability';
    case Equity = 'equity';
    case Income = 'income';
    case Deduction = 'deduction';
    case Cost = 'cost';
    case Expense = 'expense';

    public function label(): string
    {
        return match ($this) {
            self::Asset => 'Ativo',
            self::Liability => 'Passivo',
            self::Equity => 'Patrimônio líquido',
            self::Income => 'Receita',
            self::Deduction => 'Dedução',
            self::Cost => 'Custo',
            self::Expense => 'Despesa',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Asset => 'info',
            self::Liability => 'danger',
            self::Equity => 'warning',
            self::Income => 'success',
            self::Deduction => 'gray',
            self::Cost => 'warning',
            self::Expense => 'danger',
        };
    }

    public function isPayable(): bool
    {
        return in_array($this, [self::Deduction, self::Cost, self::Expense], true);
    }

    public function isReceivable(): bool
    {
        return $this === self::Income;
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
