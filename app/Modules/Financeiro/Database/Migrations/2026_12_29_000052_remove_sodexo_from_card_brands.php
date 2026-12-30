<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        $sodexo = DB::table('card_brands')
            ->where('code', '009')
            ->orWhere('name', 'Sodexo')
            ->first(['id']);

        if ($sodexo === null) {
            return;
        }

        $pluxee = DB::table('card_brands')
            ->where('code', '011')
            ->orWhere('name', 'Pluxee')
            ->first(['id']);

        if ($pluxee !== null) {
            $acquirerIds = DB::table('acquirer_card_brand')
                ->where('card_brand_id', $sodexo->id)
                ->pluck('acquirer_id');

            foreach ($acquirerIds as $acquirerId) {
                DB::table('acquirer_card_brand')->insertOrIgnore([
                    'acquirer_id' => $acquirerId,
                    'card_brand_id' => $pluxee->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        DB::table('acquirer_card_brand')->where('card_brand_id', $sodexo->id)->delete();
        DB::table('card_brands')->where('id', $sodexo->id)->delete();
    }

    public function down(): void
    {
        if (DB::table('card_brands')->where('name', 'Sodexo')->exists()) {
            return;
        }

        DB::table('card_brands')->insert([
            'id' => (string) Str::uuid(),
            'code' => '009',
            'name' => 'Sodexo',
            'logo' => 'images/card_brands/sodexo.png',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
};
