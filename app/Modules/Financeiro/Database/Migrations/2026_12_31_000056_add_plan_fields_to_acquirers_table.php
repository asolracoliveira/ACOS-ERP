<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('acquirers', function (Blueprint $table): void {
            $table->string('settlement_plan', 30)->default('per_installment')->after('max_installments');
            $table->string('anticipation_mode', 20)->default('included')->after('settlement_plan');
        });
    }

    public function down(): void
    {
        Schema::table('acquirers', function (Blueprint $table): void {
            $table->dropColumn(['settlement_plan', 'anticipation_mode']);
        });
    }
};
