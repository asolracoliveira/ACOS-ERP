<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $map = [
            'cash' => 'Dinheiro',
            'pix' => 'PIX',
            'credit_card' => 'Cartão de Crédito',
            'debit_card' => 'Cartão de Débito',
            'bank_transfer' => 'Transferência Bancária',
            'boleto' => 'Boleto',
            'other' => 'Crediário',
            'meal_voucher' => 'Vale Refeição',
            'food_voucher' => 'Vale Alimentação',
        ];

        foreach ($map as $old => $new) {
            DB::table('payment_methods')
                ->where('type', $old)
                ->update(['type' => $new]);
        }
    }

    public function down(): void
    {
        $map = [
            'Dinheiro' => 'cash',
            'PIX' => 'pix',
            'Cartão de Crédito' => 'credit_card',
            'Cartão de Débito' => 'debit_card',
            'Transferência Bancária' => 'bank_transfer',
            'Boleto' => 'boleto',
            'Crediário' => 'other',
            'Vale Refeição' => 'meal_voucher',
            'Vale Alimentação' => 'food_voucher',
        ];

        foreach ($map as $new => $old) {
            DB::table('payment_methods')
                ->where('type', $new)
                ->update(['type' => $old]);
        }
    }
};
