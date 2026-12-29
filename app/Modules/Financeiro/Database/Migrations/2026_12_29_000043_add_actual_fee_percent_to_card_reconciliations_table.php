<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('card_reconciliations', function (Blueprint $table): void {
            $table->decimal('actual_fee_percent', 7, 4)->default(0)->after('fee_amount_cents');
        });

        DB::table('card_reconciliations')
            ->select(['id', 'gross_amount_cents', 'fee_amount_cents'])
            ->orderBy('id')
            ->chunk(200, function ($rows): void {
                foreach ($rows as $row) {
                    $gross = (int) $row->gross_amount_cents;
                    $fee = (int) $row->fee_amount_cents;

                    DB::table('card_reconciliations')
                        ->where('id', $row->id)
                        ->update([
                            'actual_fee_percent' => $gross > 0 ? round($fee / $gross * 100, 4) : 0,
                        ]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('card_reconciliations', function (Blueprint $table): void {
            $table->dropColumn('actual_fee_percent');
        });
    }
};
