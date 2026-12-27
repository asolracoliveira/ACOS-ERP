<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payment_methods', function (Blueprint $table): void {
            $table->unsignedInteger('position')->default(0)->after('is_active');
            $table->index(['company_id', 'position']);
        });

        $positions = [];

        foreach (DB::table('payment_methods')->orderBy('company_id')->orderBy('name')->orderBy('id')->get(['id', 'company_id']) as $record) {
            $positions[$record->company_id] = ($positions[$record->company_id] ?? 0) + 1;

            DB::table('payment_methods')
                ->where('id', $record->id)
                ->update(['position' => $positions[$record->company_id]]);
        }
    }

    public function down(): void
    {
        Schema::table('payment_methods', function (Blueprint $table): void {
            $table->dropIndex(['company_id', 'position']);
            $table->dropColumn('position');
        });
    }
};
