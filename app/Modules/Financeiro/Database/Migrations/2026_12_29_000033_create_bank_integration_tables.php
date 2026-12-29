<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bank_connections', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('financial_account_id')->nullable()->constrained('financial_accounts')->nullOnDelete();
            $table->string('name');
            $table->string('institution', 40)->default('other');
            $table->string('provider', 40)->default('ofx');
            $table->string('environment', 20)->nullable();
            $table->string('status', 20)->default('pending');
            $table->longText('credentials')->nullable();
            $table->bigInteger('last_balance_cents')->nullable();
            $table->timestampTz('last_synced_at')->nullable();
            $table->text('last_error')->nullable();
            $table->timestampsTz();
            $table->softDeletesTz();

            $table->unique(['company_id', 'name'], 'bank_connections_company_name_unique');
            $table->index(['company_id', 'status'], 'bank_connections_company_status_idx');
        });

        Schema::create('bank_statement_imports', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('financial_account_id')->nullable()->constrained('financial_accounts')->nullOnDelete();
            $table->foreignUuid('bank_connection_id')->nullable()->constrained('bank_connections')->nullOnDelete();
            $table->string('provider', 40);
            $table->string('filename')->nullable();
            $table->date('period_start')->nullable();
            $table->date('period_end')->nullable();
            $table->unsignedInteger('imported_count')->default(0);
            $table->unsignedInteger('duplicate_count')->default(0);
            $table->string('status', 20)->default('completed');
            $table->text('error')->nullable();
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampsTz();

            $table->index(['company_id', 'status'], 'bank_imports_company_status_idx');
        });

        Schema::create('bank_transactions', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('financial_account_id')->constrained('financial_accounts')->restrictOnDelete();
            $table->foreignUuid('bank_connection_id')->nullable()->constrained('bank_connections')->nullOnDelete();
            $table->foreignUuid('bank_statement_import_id')->nullable()->constrained('bank_statement_imports')->nullOnDelete();
            $table->string('provider', 40);
            $table->string('external_id', 191);
            $table->date('transaction_date');
            $table->bigInteger('amount_cents');
            $table->bigInteger('balance_cents')->nullable();
            $table->string('description')->nullable();
            $table->string('counterparty_name')->nullable();
            $table->string('counterparty_document', 30)->nullable();
            $table->string('category', 40)->nullable();
            $table->json('raw_payload')->nullable();
            $table->string('status', 20)->default('pending');
            $table->foreignUuid('matched_financial_settlement_id')->nullable()->constrained('financial_settlements')->nullOnDelete();
            $table->foreignUuid('matched_financial_entry_id')->nullable()->constrained('financial_entries')->nullOnDelete();
            $table->timestampTz('reconciled_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestampsTz();

            $table->unique(['company_id', 'financial_account_id', 'provider', 'external_id'], 'bank_tx_unique_external');
            $table->index(['company_id', 'transaction_date'], 'bank_tx_company_date_idx');
            $table->index(['company_id', 'status'], 'bank_tx_company_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bank_transactions');
        Schema::dropIfExists('bank_statement_imports');
        Schema::dropIfExists('bank_connections');
    }
};
