<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('financial_accounts', function (Blueprint $table): void {
            $table->uuid('chart_of_account_id')->nullable()->after('account_number');
            $table->index('chart_of_account_id');
        });

        if (DB::getDriverName() === 'pgsql') {
            Schema::table('financial_accounts', function (Blueprint $table): void {
                $table->foreign('chart_of_account_id')
                    ->references('id')
                    ->on('chart_of_accounts')
                    ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            Schema::table('financial_accounts', function (Blueprint $table): void {
                $table->dropForeign(['chart_of_account_id']);
            });
        }

        Schema::table('financial_accounts', function (Blueprint $table): void {
            $table->dropIndex(['chart_of_account_id']);
            $table->dropColumn('chart_of_account_id');
        });
    }
};
