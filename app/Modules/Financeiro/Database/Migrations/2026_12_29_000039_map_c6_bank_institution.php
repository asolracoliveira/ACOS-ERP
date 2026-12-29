<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('banks')
            ->where('ispb', '31872495')
            ->where(function ($query): void {
                $query->whereNull('institution')->orWhere('institution', '');
            })
            ->update([
                'institution' => 'c6',
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        DB::table('banks')
            ->where('ispb', '31872495')
            ->where('institution', 'c6')
            ->update([
                'institution' => null,
                'updated_at' => now(),
            ]);
    }
};
