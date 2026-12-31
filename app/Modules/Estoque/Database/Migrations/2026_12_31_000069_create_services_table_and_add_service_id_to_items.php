<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('services', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained()->cascadeOnDelete();
            $table->string('code');
            $table->string('name');
            $table->text('description')->nullable();
            $table->bigInteger('cost_cents')->default(0);
            $table->bigInteger('price_cents')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestampsTz();
            $table->softDeletesTz();

            $table->unique(['company_id', 'code']);
            $table->index(['company_id', 'name']);
        });

        foreach (['sales_order_items', 'sale_items', 'service_order_items'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->uuid('service_id')->nullable()->after('product_id');
                $table->index('service_id');
            });
        }

        if (DB::getDriverName() === 'pgsql') {
            foreach (['sales_order_items', 'sale_items', 'service_order_items'] as $tableName) {
                Schema::table($tableName, function (Blueprint $table): void {
                    $table->foreign('service_id')->references('id')->on('services')->nullOnDelete();
                });
            }
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            foreach (['sales_order_items', 'sale_items', 'service_order_items'] as $tableName) {
                Schema::table($tableName, function (Blueprint $table): void {
                    $table->dropForeign(['service_id']);
                });
            }
        }

        foreach (['sales_order_items', 'sale_items', 'service_order_items'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->dropIndex(['service_id']);
                $table->dropColumn('service_id');
            });
        }

        Schema::dropIfExists('services');
    }
};
