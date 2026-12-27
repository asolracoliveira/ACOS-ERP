<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sales', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('number');
            $table->foreignUuid('sales_order_id')->nullable()->constrained('sales_orders')->nullOnDelete();
            $table->unsignedInteger('sales_order_number')->nullable();
            $table->foreignUuid('customer_id')->constrained('customers')->restrictOnDelete();
            $table->foreignUuid('seller_id')->nullable()->constrained('sellers')->nullOnDelete();
            $table->foreignUuid('payment_method_id')->nullable()->constrained('payment_methods')->nullOnDelete();
            $table->date('issue_date');
            $table->date('expected_delivery_date')->nullable();
            $table->string('payment_terms')->nullable();
            $table->unsignedSmallInteger('installments')->default(1);
            $table->date('first_due_date')->nullable();
            $table->unsignedSmallInteger('interval_days')->default(30);
            $table->bigInteger('discount_cents')->default(0);
            $table->bigInteger('products_total_cents')->default(0);
            $table->bigInteger('services_total_cents')->default(0);
            $table->bigInteger('total_cents')->default(0);
            $table->text('negotiation_notes')->nullable();
            $table->timestampTz('confirmed_at')->nullable();
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUuid('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampsTz();
            $table->softDeletesTz();

            $table->unique(['company_id', 'number']);
            $table->unique('sales_order_id');
            $table->index(['company_id', 'customer_id']);
            $table->index(['company_id', 'seller_id']);
            $table->index(['company_id', 'payment_method_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sales');
    }
};
