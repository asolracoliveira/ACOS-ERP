<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('acquirer_fees', function (Blueprint $table): void {
            $table->string('fee_bearer', 20)->default('merchant')->after('fee_percent');
        });
    }

    public function down(): void
    {
        Schema::table('acquirer_fees', function (Blueprint $table): void {
            $table->dropColumn('fee_bearer');
        });
    }
};
