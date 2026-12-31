<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->string('type', 20)->default('product')->after('name');
            $table->uuid('category_id')->nullable()->after('type');
            $table->uuid('brand_id')->nullable()->after('category_id');
            $table->uuid('supplier_id')->nullable()->after('brand_id');
            $table->json('location_units')->nullable()->after('min_stock');
            $table->string('location_shelf')->nullable()->after('location_units');
            $table->string('location_number')->nullable()->after('location_shelf');

            $table->index('category_id');
            $table->index('brand_id');
            $table->index('supplier_id');
        });

        if (DB::getDriverName() === 'pgsql') {
            Schema::table('products', function (Blueprint $table): void {
                $table->foreign('category_id')->references('id')->on('product_categories')->nullOnDelete();
                $table->foreign('brand_id')->references('id')->on('product_brands')->nullOnDelete();
                $table->foreign('supplier_id')->references('id')->on('suppliers')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            Schema::table('products', function (Blueprint $table): void {
                $table->dropForeign(['category_id']);
                $table->dropForeign(['brand_id']);
                $table->dropForeign(['supplier_id']);
            });
        }

        Schema::table('products', function (Blueprint $table): void {
            $table->dropIndex(['category_id']);
            $table->dropIndex(['brand_id']);
            $table->dropIndex(['supplier_id']);
            $table->dropColumn([
                'type',
                'category_id',
                'brand_id',
                'supplier_id',
                'location_units',
                'location_shelf',
                'location_number',
            ]);
        });
    }
};
