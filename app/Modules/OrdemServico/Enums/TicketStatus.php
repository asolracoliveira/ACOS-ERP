<?php

namespace App\Modules\OrdemServico\Enums;

enum TicketStatus: string
{
    case Open = 'open';
    case Triage = 'triage';
    case WaitingCustomer = 'waiting_customer';
    case Scheduled = 'scheduled';
    case ConvertedToServiceOrder = 'converted_to_service_order';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Aberto',
            self::Triage => 'Em triagem',
            self::WaitingCustomer => 'Aguardando cliente',
            self::Scheduled => 'Agendado',
            self::ConvertedToServiceOrder => 'Convertido em OS',
            self::Completed => 'Concluído',
            self::Cancelled => 'Cancelado',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Open => 'info',
            self::Triage => 'warning',
            self::WaitingCustomer => 'warning',
            self::Scheduled => 'info',
            self::ConvertedToServiceOrder => 'success',
            self::Completed => 'success',
            self::Cancelled => 'gray',
        };
    }

    public function isConvertible(): bool
    {
        return in_array($this, [
            self::Open,
            self::Triage,
            self::WaitingCustomer,
            self::Scheduled,
        ], true);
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
