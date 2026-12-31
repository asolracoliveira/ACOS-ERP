<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('card_reconciliations', function (Blueprint $table): void {
            $table->bigInteger('expected_gross_amount_cents')->nullable()->after('gross_amount_cents');
            $table->bigInteger('expected_fee_amount_cents')->nullable()->after('expected_gross_amount_cents');
            $table->bigInteger('expected_net_amount_cents')->nullable()->after('expected_fee_amount_cents');
            $table->decimal('expected_fee_percent', 8, 4)->nullable()->after('expected_net_amount_cents');
            $table->date('expected_compensation_date')->nullable()->after('expected_fee_percent');
            $table->bigInteger('realized_gross_amount_cents')->nullable()->after('expected_compensation_date');
            $table->bigInteger('realized_fee_amount_cents')->nullable()->after('realized_gross_amount_cents');
            $table->bigInteger('realized_net_amount_cents')->nullable()->after('realized_fee_amount_cents');
            $table->decimal('realized_fee_percent', 8, 4)->nullable()->after('realized_net_amount_cents');
            $table->date('realized_compensation_date')->nullable()->after('realized_fee_percent');
            $table->timestampTz('realized_at')->nullable()->after('realized_compensation_date');
            $table->string('import_reference', 191)->nullable()->after('external_reference');
            $table->string('settlement_plan', 30)->nullable()->after('fee_bearer');
            $table->string('acquirer_nsu', 120)->nullable()->after('sale_number');
            $table->string('emission_time', 5)->nullable()->after('emission_date');

            $table->unique(['company_id', 'import_reference'], 'card_reconciliations_company_import_unique');
            $table->index(['company_id', 'realized_gross_amount_cents'], 'card_reconciliations_realized_idx');
        });
    }

    public function down(): void
    {
        Schema::table('card_reconciliations', function (Blueprint $table): void {
            $table->dropUnique('card_reconciliations_company_import_unique');
            $table->dropIndex('card_reconciliations_realized_idx');
            $table->dropColumn([
                'expected_gross_amount_cents',
                'expected_fee_amount_cents',
                'expected_net_amount_cents',
                'expected_fee_percent',
                'expected_compensation_date',
                'realized_gross_amount_cents',
                'realized_fee_amount_cents',
                'realized_net_amount_cents',
                'realized_fee_percent',
                'realized_compensation_date',
                'realized_at',
                'import_reference',
                'settlement_plan',
                'acquirer_nsu',
                'emission_time',
            ]);
        });
    }
};
