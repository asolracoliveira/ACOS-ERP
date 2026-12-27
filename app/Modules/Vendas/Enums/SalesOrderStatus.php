<?php

namespace App\Modules\Vendas\Enums;

enum SalesOrderStatus: string
{
    case Orcamento = 'orcamento';
    case Pedido = 'pedido';
    case Aberto = 'aberto';
    case Faturado = 'faturado';
    case EmAndamento = 'em_andamento';
    case Finalizado = 'finalizado';
    case Cancelado = 'cancelado';
    case AguardandoPecas = 'aguardando_pecas';
    case Aprovado = 'aprovado';

    public function label(): string
    {
        return match ($this) {
            self::Orcamento => 'Orçamento',
            self::Pedido => 'Pedido',
            self::Aberto => 'Aberto',
            self::Faturado => 'Faturado',
            self::EmAndamento => 'Em Andamento',
            self::Finalizado => 'Finalizado',
            self::Cancelado => 'Cancelado',
            self::AguardandoPecas => 'Aguardando Peças',
            self::Aprovado => 'Aprovado',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Orcamento => 'gray',
            self::Pedido, self::Aberto, self::Aprovado => 'info',
            self::Faturado, self::Finalizado => 'success',
            self::EmAndamento, self::AguardandoPecas => 'warning',
            self::Cancelado => 'danger',
        };
    }

    public function isEditable(): bool
    {
        return ! in_array($this, [self::Finalizado, self::Cancelado], true);
    }

    public function isConfirmable(): bool
    {
        return ! in_array($this, [self::Finalizado, self::Cancelado], true);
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
