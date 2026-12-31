<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales_orders', function (Blueprint $table): void {
            $table->string('acquirer_nsu', 120)->nullable()->after('card_brand_id');
            $table->string('sale_time', 5)->nullable()->after('issue_date');
        });

        Schema::table('sales', function (Blueprint $table): void {
            $table->string('acquirer_nsu', 120)->nullable()->after('card_brand_id');
            $table->string('sale_time', 5)->nullable()->after('issue_date');
        });

        Schema::table('service_orders', function (Blueprint $table): void {
            $table->string('acquirer_nsu', 120)->nullable()->after('customer_notes');
        });
    }

    public function down(): void
    {
        Schema::table('service_orders', function (Blueprint $table): void {
            $table->dropColumn('acquirer_nsu');
        });

        Schema::table('sales', function (Blueprint $table): void {
            $table->dropColumn(['acquirer_nsu', 'sale_time']);
        });

        Schema::table('sales_orders', function (Blueprint $table): void {
            $table->dropColumn(['acquirer_nsu', 'sale_time']);
        });
    }
};
