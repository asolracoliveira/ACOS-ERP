<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['product_categories', 'product_brands'] as $tableName) {
            Schema::create($tableName, function (Blueprint $table): void {
                $table->uuid('id')->primary();
                $table->foreignUuid('company_id')->constrained()->cascadeOnDelete();
                $table->string('name');
                $table->boolean('is_active')->default(true);
                $table->timestampsTz();
                $table->softDeletesTz();

                $table->index(['company_id', 'name']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('product_brands');
        Schema::dropIfExists('product_categories');
    }
};
