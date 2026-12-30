<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('acquirer_brands')->where('name', 'PayPal')->exists()) {
            return;
        }

        DB::table('acquirer_brands')->insert([
            'id' => (string) Str::uuid(),
            'code' => '13',
            'name' => 'PayPal',
            'logo' => 'images/acquirers/paypal.svg',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('acquirer_brands')
            ->where('name', 'PayPal')
            ->where('code', '13')
            ->delete();
    }
};
