<?php

namespace App\Modules\Financeiro\Enums;

enum CardReconciliationStatus: string
{
    case Pending = 'pending';
    case PartiallyReconciled = 'partially_reconciled';
    case Reconciled = 'reconciled';
    case Unlinked = 'unlinked';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pendente',
            self::PartiallyReconciled => 'Parcialmente conciliado',
            self::Reconciled => 'Conciliado',
            self::Unlinked => 'Sem vínculo',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::PartiallyReconciled => 'info',
            self::Reconciled => 'success',
            self::Unlinked => 'danger',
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
