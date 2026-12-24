<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('warehouse_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('product_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('product_batch_id')->nullable()->constrained('product_batches')->nullOnDelete();
            $table->foreignUuid('product_serial_id')->nullable()->constrained('product_serials')->nullOnDelete();
            $table->string('type', 20);
            $table->decimal('quantity', 15, 3);
            $table->bigInteger('unit_cost_cents')->nullable();
            $table->text('notes')->nullable();
            $table->timestampTz('occurred_at');
            $table->timestampsTz();
            $table->softDeletesTz();

            $table->index(['company_id', 'occurred_at']);
            $table->index(['warehouse_id', 'product_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};
