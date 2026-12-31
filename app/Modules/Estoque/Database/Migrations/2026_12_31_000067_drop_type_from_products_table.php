<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('products', 'type')) {
            return;
        }

        Schema::table('products', function (Blueprint $table): void {
            $table->dropColumn('type');
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('products', 'type')) {
            return;
        }

        Schema::table('products', function (Blueprint $table): void {
            $table->string('type', 20)->default('product')->after('name');
        });
    }
};
