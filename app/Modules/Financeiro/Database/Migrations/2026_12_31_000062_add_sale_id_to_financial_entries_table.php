<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('financial_entries', function (Blueprint $table): void {
            $table->uuid('sale_id')->nullable()->after('service_order_id');
            $table->index('sale_id');
        });

        if (DB::getDriverName() === 'pgsql') {
            Schema::table('financial_entries', function (Blueprint $table): void {
                $table->foreign('sale_id')->references('id')->on('sales')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            Schema::table('financial_entries', function (Blueprint $table): void {
                $table->dropForeign(['sale_id']);
            });
        }

        Schema::table('financial_entries', function (Blueprint $table): void {
            $table->dropIndex(['sale_id']);
            $table->dropColumn('sale_id');
        });
    }
};
