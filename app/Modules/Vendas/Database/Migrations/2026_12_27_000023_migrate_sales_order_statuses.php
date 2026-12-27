<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('sales_orders')
            ->where('status', 'draft')
            ->update(['status' => 'orcamento']);

        DB::table('sales_orders')
            ->where('status', 'confirmed')
            ->update(['status' => 'pedido']);

        DB::table('sales_orders')
            ->where('status', 'cancelled')
            ->update(['status' => 'cancelado']);
    }

    public function down(): void
    {
        //
    }
};
