<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_serials', function (Blueprint $table): void {
            $table->string('acotech_code', 30)->nullable()->after('id');
            $table->string('condition', 20)->default('new')->after('serial_number');
            $table->uuid('supplier_id')->nullable()->after('condition');
            $table->string('invoice_number', 60)->nullable()->after('supplier_id');
            $table->date('purchased_at')->nullable()->after('invoice_number');
            $table->date('warranty_until')->nullable()->after('purchased_at');
            $table->string('location')->nullable()->after('warranty_until');
            $table->uuid('service_order_id')->nullable()->after('location');

            $table->index(['company_id', 'acotech_code']);
            $table->index('supplier_id');
            $table->index('service_order_id');
        });

        if (DB::getDriverName() === 'pgsql') {
            Schema::table('product_serials', function (Blueprint $table): void {
                $table->foreign('supplier_id')->references('id')->on('suppliers')->nullOnDelete();
                $table->foreign('service_order_id')->references('id')->on('service_orders')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            Schema::table('product_serials', function (Blueprint $table): void {
                $table->dropForeign(['supplier_id']);
                $table->dropForeign(['service_order_id']);
            });
        }

        Schema::table('product_serials', function (Blueprint $table): void {
            $table->dropIndex(['company_id', 'acotech_code']);
            $table->dropIndex(['supplier_id']);
            $table->dropIndex(['service_order_id']);
            $table->dropColumn([
                'acotech_code',
                'condition',
                'supplier_id',
                'invoice_number',
                'purchased_at',
                'warranty_until',
                'location',
                'service_order_id',
            ]);
        });
    }
};
