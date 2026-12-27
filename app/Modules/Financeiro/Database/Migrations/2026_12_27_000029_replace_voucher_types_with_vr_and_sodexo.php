<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $records = DB::table('payment_methods')
            ->whereIn('type', ['Vale Refeição', 'Vale Alimentação'])
            ->get(['id', 'name']);

        foreach ($records as $record) {
            $name = (string) $record->name;

            $newType = str_contains(mb_strtolower($name), 'sodexo')
                ? 'Sodexo'
                : 'VR';

            DB::table('payment_methods')
                ->where('id', $record->id)
                ->update(['type' => $newType]);
        }
    }

    public function down(): void
    {
        //
    }
};
