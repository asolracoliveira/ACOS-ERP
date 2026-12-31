<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_units', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained()->cascadeOnDelete();
            $table->string('name', 10);
            $table->boolean('is_active')->default(true);
            $table->timestampsTz();
            $table->softDeletesTz();

            $table->unique(['company_id', 'name']);
        });

        $now = now();
        $defaults = ['un', 'kg', 'g', 'l', 'ml', 'cx', 'pc', 'm', 'm²', 'm³', 'dz', 'par'];

        $companies = DB::table('companies')->pluck('id');

        foreach ($companies as $companyId) {
            foreach ($defaults as $name) {
                DB::table('product_units')->insertOrIgnore([
                    'id' => (string) Str::uuid7(),
                    'company_id' => $companyId,
                    'name' => $name,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        $existingUnits = DB::table('products')
            ->select('company_id', 'unit')
            ->distinct()
            ->get();

        foreach ($existingUnits as $row) {
            $name = mb_strtolower(trim((string) $row->unit));

            if ($name === '' || mb_strlen($name) > 10) {
                continue;
            }

            DB::table('product_units')->insertOrIgnore([
                'id' => (string) Str::uuid7(),
                'company_id' => $row->company_id,
                'name' => $name,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('product_units');
    }
};
