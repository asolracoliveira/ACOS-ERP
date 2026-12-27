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
        Schema::create('financial_settlements', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('financial_entry_id')->constrained('financial_entries')->restrictOnDelete();
            $table->date('settlement_date');
            $table->bigInteger('amount_cents');
            $table->foreignUuid('payment_method_id')->constrained('payment_methods')->restrictOnDelete();
            $table->foreignUuid('financial_account_id')->constrained('financial_accounts')->restrictOnDelete();
            $table->bigInteger('interest_cents')->default(0);
            $table->bigInteger('penalty_cents')->default(0);
            $table->bigInteger('discount_cents')->default(0);
            $table->text('notes')->nullable();
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampsTz();

            $table->index(['company_id', 'settlement_date']);
            $table->index('financial_entry_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('financial_settlements');
    }
};
