<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('products', 'ncm_ex')) {
            return;
        }

        Schema::table('products', function (Blueprint $table): void {
            $table->dropColumn('ncm_ex');
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('products', 'ncm_ex')) {
            return;
        }

        Schema::table('products', function (Blueprint $table): void {
            $table->string('ncm_ex', 10)->nullable()->after('ncm');
        });
    }
};
