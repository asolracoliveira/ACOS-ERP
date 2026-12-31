<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('card_reconciliation_schedules', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('card_reconciliation_id')->constrained('card_reconciliations')->cascadeOnDelete();
            $table->unsignedSmallInteger('installment_number')->default(1);
            $table->unsignedSmallInteger('total_installments')->default(1);
            $table->date('due_date');
            $table->bigInteger('expected_gross_amount_cents')->default(0);
            $table->bigInteger('expected_fee_amount_cents')->default(0);
            $table->bigInteger('expected_net_amount_cents')->default(0);
            $table->decimal('expected_fee_percent', 8, 4)->nullable();
            $table->bigInteger('realized_gross_amount_cents')->nullable();
            $table->bigInteger('realized_fee_amount_cents')->nullable();
            $table->bigInteger('realized_net_amount_cents')->nullable();
            $table->date('realized_compensation_date')->nullable();
            $table->string('status', 20)->default('pending');
            $table->foreignUuid('financial_entry_id')->nullable()->constrained('financial_entries')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestampsTz();

            $table->index(['company_id', 'due_date']);
            $table->index(['card_reconciliation_id', 'installment_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('card_reconciliation_schedules');
    }
};
