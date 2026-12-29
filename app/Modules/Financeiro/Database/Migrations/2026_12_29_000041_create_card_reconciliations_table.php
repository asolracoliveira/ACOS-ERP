<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('card_reconciliations', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('acquirer_id')->constrained('acquirers')->restrictOnDelete();
            $table->foreignUuid('sale_id')->nullable()->constrained('sales')->nullOnDelete();
            $table->string('sale_number', 40)->nullable();
            $table->string('payment_method', 20)->default('credit');
            $table->date('emission_date');
            $table->date('due_date');
            $table->unsignedSmallInteger('installment_number')->default(1);
            $table->unsignedSmallInteger('total_installments')->default(1);
            $table->date('compensation_date')->nullable();
            $table->bigInteger('gross_amount_cents')->default(0);
            $table->bigInteger('fee_amount_cents')->default(0);
            $table->bigInteger('net_amount_cents')->default(0);
            $table->string('status', 20)->default('pending');
            $table->timestampTz('reconciled_at')->nullable();
            $table->foreignUuid('reconciled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('external_reference', 191)->nullable();
            $table->text('notes')->nullable();
            $table->timestampsTz();
            $table->softDeletesTz();

            $table->unique(['company_id', 'external_reference'], 'card_reconciliations_company_external_unique');
            $table->index(['company_id', 'status'], 'card_reconciliations_company_status_idx');
            $table->index(['company_id', 'acquirer_id'], 'card_reconciliations_company_acquirer_idx');
            $table->index(['company_id', 'due_date'], 'card_reconciliations_company_due_idx');
            $table->index(['company_id', 'emission_date'], 'card_reconciliations_company_emission_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('card_reconciliations');
    }
};
