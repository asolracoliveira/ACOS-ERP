<?php

namespace App\Modules\Financeiro\Enums;

enum SettlementPlan: string
{
    case Immediate = 'immediate';
    case BusinessDays = 'business_days';
    case PerInstallment = 'per_installment';

    public function label(): string
    {
        return match ($this) {
            self::Immediate => 'Na hora',
            self::BusinessDays => 'D+N dias úteis',
            self::PerInstallment => 'Sem antecipação (por parcela)',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Immediate => 'Compensa no mesmo dia; antecipa todas as parcelas.',
            self::BusinessDays => 'Compensa em N dias úteis após a venda; antecipa todas as parcelas.',
            self::PerInstallment => 'Débito em D+1 e crédito em parcelas nos vencimentos previstos.',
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
