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
        Schema::create('financial_entries', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20);
            $table->foreignUuid('chart_of_account_id')->constrained('chart_of_accounts')->restrictOnDelete();
            $table->foreignUuid('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->foreignUuid('supplier_id')->nullable()->constrained('suppliers')->nullOnDelete();
            $table->uuid('service_order_id')->nullable();
            $table->string('description');
            $table->string('document_number', 60)->nullable();
            $table->date('issue_date');
            $table->date('competence_date')->nullable();
            $table->date('due_date');
            $table->bigInteger('original_amount_cents');
            $table->bigInteger('discount_cents')->default(0);
            $table->bigInteger('interest_cents')->default(0);
            $table->bigInteger('penalty_cents')->default(0);
            $table->bigInteger('settled_amount_cents')->default(0);
            $table->string('status', 30)->default('open');
            $table->string('entry_type', 20)->default('one_time');
            $table->uuid('group_uuid')->nullable();
            $table->unsignedSmallInteger('installment_number')->default(1);
            $table->unsignedSmallInteger('total_installments')->default(1);
            $table->text('notes')->nullable();
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUuid('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampsTz();
            $table->softDeletesTz();

            $table->index(['company_id', 'type', 'status']);
            $table->index(['company_id', 'due_date']);
            $table->index(['company_id', 'chart_of_account_id']);
            $table->index(['company_id', 'customer_id']);
            $table->index(['company_id', 'supplier_id']);
            $table->index('group_uuid');
            $table->index('service_order_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('financial_entries');
    }
};
