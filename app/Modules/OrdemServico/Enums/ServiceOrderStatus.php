<?php

namespace App\Modules\OrdemServico\Enums;

enum ServiceOrderStatus: string
{
    case Draft = 'draft';
    case Open = 'open';
    case InProgress = 'in_progress';
    case WaitingCustomer = 'waiting_customer';
    case WaitingPart = 'waiting_part';
    case Completed = 'completed';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Rascunho',
            self::Open => 'Aberta',
            self::InProgress => 'Em andamento',
            self::WaitingCustomer => 'Aguardando cliente',
            self::WaitingPart => 'Aguardando peça',
            self::Completed => 'Concluída',
            self::Delivered => 'Entregue',
            self::Cancelled => 'Cancelada',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Draft => 'gray',
            self::Open => 'info',
            self::InProgress => 'warning',
            self::WaitingCustomer, self::WaitingPart => 'warning',
            self::Completed => 'success',
            self::Delivered => 'success',
            self::Cancelled => 'gray',
        };
    }

    /**
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Draft => [self::Open, self::Cancelled],
            self::Open => [self::InProgress, self::WaitingCustomer, self::WaitingPart, self::Cancelled],
            self::InProgress => [self::WaitingCustomer, self::WaitingPart, self::Completed, self::Cancelled],
            self::WaitingCustomer, self::WaitingPart => [self::InProgress, self::Completed, self::Cancelled],
            self::Completed => [self::Delivered],
            self::Delivered, self::Cancelled => [],
        };
    }

    public function canTransitionTo(self $target): bool
    {
        return in_array($target, $this->allowedTransitions(), true);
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
