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
        Schema::create('acquirer_brands', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('code', 10)->nullable();
            $table->string('name');
            $table->string('logo')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestampsTz();
            $table->softDeletesTz();

            $table->index('code', 'acquirer_brands_code_idx');
            $table->index(['is_active', 'name'], 'acquirer_brands_active_name_idx');
        });

        $this->seedBrands();

        Schema::table('acquirers', function (Blueprint $table): void {
            $table->uuid('company_id')->nullable()->after('id');
            $table->uuid('acquirer_brand_id')->nullable()->after('company_id');
            $table->string('csv_alias')->nullable()->after('name');

            $table->index('company_id', 'acquirers_company_idx');
            $table->index('acquirer_brand_id', 'acquirers_brand_idx');
        });

        if (DB::getDriverName() === 'pgsql') {
            Schema::table('acquirers', function (Blueprint $table): void {
                $table->foreign('company_id')->references('id')->on('companies')->cascadeOnDelete();
                $table->foreign('acquirer_brand_id')->references('id')->on('acquirer_brands')->nullOnDelete();
            });
        }

        $hasReferences = DB::table('acquirer_fees')->exists()
            || DB::table('card_reconciliations')->exists()
            || DB::table('sales_orders')->whereNotNull('acquirer_id')->exists()
            || DB::table('sales')->whereNotNull('acquirer_id')->exists();

        if (! $hasReferences) {
            // Os antigos 12 registros globais passam a existir somente no catálogo;
            // cada empresa começa sem adquirentes configurados.
            DB::table('acquirers')->delete();

            return;
        }

        // Se já houver uso, preserva os registros antigos ocultos (sem empresa)
        // e vincula cada um à marca correspondente no catálogo.
        $brandIdsByName = DB::table('acquirer_brands')->pluck('id', 'name');

        foreach (DB::table('acquirers')->whereNull('company_id')->get(['id', 'name']) as $row) {
            if (isset($brandIdsByName[$row->name])) {
                DB::table('acquirers')
                    ->where('id', $row->id)
                    ->update(['acquirer_brand_id' => $brandIdsByName[$row->name]]);
            }
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            Schema::table('acquirers', function (Blueprint $table): void {
                $table->dropForeign(['acquirer_brand_id']);
                $table->dropForeign(['company_id']);
            });
        }

        Schema::table('acquirers', function (Blueprint $table): void {
            $table->dropIndex('acquirers_brand_idx');
            $table->dropIndex('acquirers_company_idx');
            $table->dropColumn(['acquirer_brand_id', 'company_id', 'csv_alias']);
        });

        Schema::dropIfExists('acquirer_brands');
    }

    protected function seedBrands(): void
    {
        /** @var list<array{code?: ?string, name: string, logo: ?string}> $rows */
        $rows = require __DIR__.'/../Data/acquirers.php';
        $now = now();
        $records = [];

        foreach ($rows as $row) {
            $records[] = [
                'id' => (string) Str::uuid(),
                'code' => $row['code'] ?? null,
                'name' => $row['name'],
                'logo' => $row['logo'] ?? null,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        foreach (array_chunk($records, 100) as $chunk) {
            DB::table('acquirer_brands')->insert($chunk);
        }
    }
};
