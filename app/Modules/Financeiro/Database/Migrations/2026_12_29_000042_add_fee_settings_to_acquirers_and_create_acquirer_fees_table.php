<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('acquirers', function (Blueprint $table): void {
            $table->string('code', 10)->nullable()->after('id');
            $table->boolean('allows_installments')->default(false)->after('is_active');
            $table->unsignedSmallInteger('max_installments')->default(1)->after('allows_installments');
            $table->unsignedSmallInteger('repayment_days')->default(30)->after('max_installments');
            $table->json('brands')->nullable()->after('repayment_days');

            $table->index('code', 'acquirers_code_idx');
        });

        Schema::create('acquirer_fees', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('acquirer_id')->constrained('acquirers')->cascadeOnDelete();
            $table->string('card_type', 20);
            $table->unsignedSmallInteger('installment_from')->default(1);
            $table->unsignedSmallInteger('installment_to')->default(1);
            $table->decimal('fee_percent', 5, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestampsTz();

            $table->index(['acquirer_id', 'card_type', 'installment_from', 'installment_to'], 'acquirer_fees_lookup_idx');
        });

        $codes = [
            'Bin' => '1',
            'Cielo' => '2',
            'Clover' => '3',
            'Getnet' => '4',
            'InfinitePay' => '5',
            'Mercado Pago' => '6',
            'PagBank' => '7',
            'Rede' => '8',
            'SafraPay' => '9',
            'Stone' => '10',
            'SumUp' => '11',
            'Ton' => '12',
        ];

        foreach ($codes as $name => $code) {
            DB::table('acquirers')
                ->where('name', $name)
                ->whereNull('code')
                ->update(['code' => $code, 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('acquirer_fees');

        Schema::table('acquirers', function (Blueprint $table): void {
            $table->dropIndex('acquirers_code_idx');
            $table->dropColumn(['code', 'allows_installments', 'max_installments', 'repayment_days', 'brands']);
        });
    }
};
