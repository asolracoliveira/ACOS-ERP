<?php

namespace App\Modules\Financeiro\Enums;

enum BankInstitution: string
{
    case Inter = 'inter';
    case Cora = 'cora';
    case C6 = 'c6';
    case Itau = 'itau';
    case Bradesco = 'bradesco';
    case Santander = 'santander';
    case BancoDoBrasil = 'banco_do_brasil';
    case Caixa = 'caixa';
    case Sicoob = 'sicoob';
    case Sicredi = 'sicredi';
    case Nubank = 'nubank';
    case MercadoPago = 'mercado_pago';
    case PagBank = 'pagbank';
    case InfinitePay = 'infinitepay';
    case Stone = 'stone';
    case Ton = 'ton';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Inter => 'Banco Inter',
            self::Cora => 'Banco Cora',
            self::C6 => 'Banco C6',
            self::Itau => 'Itaú',
            self::Bradesco => 'Bradesco',
            self::Santander => 'Santander',
            self::BancoDoBrasil => 'Banco do Brasil',
            self::Caixa => 'Caixa Econômica Federal',
            self::Sicoob => 'Sicoob',
            self::Sicredi => 'Sicredi',
            self::Nubank => 'Nubank',
            self::MercadoPago => 'Mercado Pago',
            self::PagBank => 'PagBank',
            self::InfinitePay => 'InfinitePay',
            self::Stone => 'Stone',
            self::Ton => 'Ton',
            self::Other => 'Outra instituição',
        };
    }

    public function kind(): string
    {
        return match ($this) {
            self::MercadoPago, self::PagBank, self::InfinitePay, self::Stone, self::Ton => 'acquirer',
            default => 'bank',
        };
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
}
