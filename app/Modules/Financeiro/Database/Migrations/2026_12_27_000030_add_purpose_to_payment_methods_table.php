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
            $table->string('purpose', 20)->default('both')->after('type');
            $table->index(['company_id', 'purpose']);
        });

        $receivableNames = ['vr', 'sodexo', 'crediário', 'crediario'];

        foreach (DB::table('payment_methods')->get(['id', 'name', 'type']) as $record) {
            $name = mb_strtolower(trim((string) $record->name));
            $type = mb_strtolower(trim((string) $record->type));

            $purpose = in_array($name, $receivableNames, true) || in_array($type, $receivableNames, true)
                ? 'receivable'
                : 'both';

            DB::table('payment_methods')
                ->where('id', $record->id)
                ->update(['purpose' => $purpose]);
        }
    }

    public function down(): void
    {
        Schema::table('payment_methods', function (Blueprint $table): void {
            $table->dropIndex(['company_id', 'purpose']);
            $table->dropColumn('purpose');
        });
    }
};
