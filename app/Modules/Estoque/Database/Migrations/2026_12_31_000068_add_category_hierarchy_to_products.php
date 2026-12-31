<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_categories', function (Blueprint $table): void {
            $table->uuid('parent_id')->nullable()->after('company_id');
            $table->index('parent_id');
        });

        Schema::table('products', function (Blueprint $table): void {
            $table->uuid('subcategory_id')->nullable()->after('category_id');
            $table->index('subcategory_id');
        });

        if (DB::getDriverName() === 'pgsql') {
            Schema::table('product_categories', function (Blueprint $table): void {
                $table->foreign('parent_id')->references('id')->on('product_categories')->nullOnDelete();
            });

            Schema::table('products', function (Blueprint $table): void {
                $table->foreign('subcategory_id')->references('id')->on('product_categories')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            Schema::table('products', function (Blueprint $table): void {
                $table->dropForeign(['subcategory_id']);
            });

            Schema::table('product_categories', function (Blueprint $table): void {
                $table->dropForeign(['parent_id']);
            });
        }

        Schema::table('products', function (Blueprint $table): void {
            $table->dropIndex(['subcategory_id']);
            $table->dropColumn('subcategory_id');
        });

        Schema::table('product_categories', function (Blueprint $table): void {
            $table->dropIndex(['parent_id']);
            $table->dropColumn('parent_id');
        });
    }
};
