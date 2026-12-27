<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE payment_methods DROP CONSTRAINT IF EXISTS payment_methods_company_id_name_unique');
        } else {
            try {
                Schema::table('payment_methods', function (Blueprint $table): void {
                    $table->dropUnique(['company_id', 'name']);
                });
            } catch (Throwable) {
                //
            }
        }

        DB::statement('DROP INDEX IF EXISTS payment_methods_company_id_name_active_unique');
        DB::statement('CREATE UNIQUE INDEX payment_methods_company_id_name_active_unique ON payment_methods (company_id, name) WHERE deleted_at IS NULL');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS payment_methods_company_id_name_active_unique');

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE payment_methods ADD CONSTRAINT payment_methods_company_id_name_unique UNIQUE (company_id, name)');
        } else {
            try {
                Schema::table('payment_methods', function (Blueprint $table): void {
                    $table->unique(['company_id', 'name']);
                });
            } catch (Throwable) {
                //
            }
        }
    }
};
