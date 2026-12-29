<?php

namespace App\Modules\Financeiro\Enums;

enum BankStatementImportStatus: string
{
    case Completed = 'completed';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Completed => 'Concluída',
            self::Failed => 'Falha',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Completed => 'success',
            self::Failed => 'danger',
        };
    }
}
