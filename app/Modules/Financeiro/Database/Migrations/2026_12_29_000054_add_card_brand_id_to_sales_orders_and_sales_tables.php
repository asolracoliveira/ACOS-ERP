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
            $table->uuid('card_brand_id')->nullable()->after('acquirer_id');
            $table->index('card_brand_id');
        });

        Schema::table('sales', function (Blueprint $table): void {
            $table->uuid('card_brand_id')->nullable()->after('acquirer_id');
            $table->index('card_brand_id');
        });

        if (DB::getDriverName() === 'pgsql') {
            Schema::table('sales_orders', function (Blueprint $table): void {
                $table->foreign('card_brand_id')->references('id')->on('card_brands')->nullOnDelete();
            });

            Schema::table('sales', function (Blueprint $table): void {
                $table->foreign('card_brand_id')->references('id')->on('card_brands')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            Schema::table('sales', function (Blueprint $table): void {
                $table->dropForeign(['card_brand_id']);
            });

            Schema::table('sales_orders', function (Blueprint $table): void {
                $table->dropForeign(['card_brand_id']);
            });
        }

        Schema::table('sales', function (Blueprint $table): void {
            $table->dropIndex(['card_brand_id']);
            $table->dropColumn('card_brand_id');
        });

        Schema::table('sales_orders', function (Blueprint $table): void {
            $table->dropIndex(['card_brand_id']);
            $table->dropColumn('card_brand_id');
        });
    }
};
