<?php

namespace App\Modules\Financeiro\Enums;

enum PaymentMethodType: string
{
    case Cash = 'cash';
    case Pix = 'pix';
    case CreditCard = 'credit_card';
    case DebitCard = 'debit_card';
    case BankTransfer = 'bank_transfer';
    case Boleto = 'boleto';
    case Other = 'other';
    case MealVoucher = 'meal_voucher';
    case FoodVoucher = 'food_voucher';

    public function label(): string
    {
        return match ($this) {
            self::Cash => 'Dinheiro',
            self::Pix => 'PIX',
            self::CreditCard => 'Cartão de Crédito',
            self::DebitCard => 'Cartão de Débito',
            self::BankTransfer => 'Transferência Bancária',
            self::Boleto => 'Boleto',
            self::Other => 'Crediário',
            self::MealVoucher => 'Vale Refeição',
            self::FoodVoucher => 'Vale Alimentação',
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
