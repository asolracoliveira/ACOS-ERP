<?php

namespace App\Modules\Financeiro\Enums;

enum BankIntegrationProvider: string
{
    case InterApi = 'inter_api';
    case Ofx = 'ofx';
    case Csv = 'csv';
    case C6Api = 'c6_api';
    case CoraApi = 'cora_api';
    case MercadoPagoReports = 'mercado_pago_reports';
    case PagBankEdi = 'pagbank_edi';
    case StoneConciliation = 'stone_conciliation';

    public function label(): string
    {
        return match ($this) {
            self::InterApi => 'Banco Inter — API Banking',
            self::Ofx => 'Importação OFX',
            self::Csv => 'Importação CSV',
            self::C6Api => 'Banco C6 — Integração Direta',
            self::CoraApi => 'Banco Cora — Integração Direta',
            self::MercadoPagoReports => 'Mercado Pago — Relatórios',
            self::PagBankEdi => 'PagBank — Extrato EDI',
            self::StoneConciliation => 'Stone — Conciliação',
        };
    }

    public function isAvailable(): bool
    {
        return in_array($this, [self::InterApi, self::C6Api, self::Ofx, self::Csv], true);
    }

    public function requiresCredentials(): bool
    {
        return in_array($this, [self::InterApi, self::C6Api], true);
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

    /** @return array<string, string> */
    public static function availableOptions(): array
    {
        $options = [];
        foreach (self::cases() as $case) {
            if ($case->isAvailable()) {
                $options[$case->value] = $case->label();
            }
        }

        return $options;
    }
}
