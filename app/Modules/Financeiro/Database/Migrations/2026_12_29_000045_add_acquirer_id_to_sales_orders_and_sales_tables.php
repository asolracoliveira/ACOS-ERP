<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales_orders', function (Blueprint $table): void {
            $table->uuid('acquirer_id')->nullable()->after('payment_method_id');
            $table->index('acquirer_id');
        });

        Schema::table('sales', function (Blueprint $table): void {
            $table->uuid('acquirer_id')->nullable()->after('payment_method_id');
            $table->index('acquirer_id');
        });

        if (DB::getDriverName() === 'pgsql') {
            Schema::table('sales_orders', function (Blueprint $table): void {
                $table->foreign('acquirer_id')->references('id')->on('acquirers')->nullOnDelete();
            });

            Schema::table('sales', function (Blueprint $table): void {
                $table->foreign('acquirer_id')->references('id')->on('acquirers')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            Schema::table('sales', function (Blueprint $table): void {
                $table->dropForeign(['acquirer_id']);
            });

            Schema::table('sales_orders', function (Blueprint $table): void {
                $table->dropForeign(['acquirer_id']);
            });
        }

        Schema::table('sales', function (Blueprint $table): void {
            $table->dropIndex(['acquirer_id']);
            $table->dropColumn('acquirer_id');
        });

        Schema::table('sales_orders', function (Blueprint $table): void {
            $table->dropIndex(['acquirer_id']);
            $table->dropColumn('acquirer_id');
        });
    }
};
