<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('card_reconciliations', function (Blueprint $table): void {
            $table->string('fee_bearer', 20)->nullable()->after('fee_amount_cents');
        });
    }

    public function down(): void
    {
        Schema::table('card_reconciliations', function (Blueprint $table): void {
            $table->dropColumn('fee_bearer');
        });
    }
};
