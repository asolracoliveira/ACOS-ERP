<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        $companies = DB::table('companies')->pluck('id');

        foreach ($companies as $companyId) {
            foreach (['MATRIZ' => 'Matriz', 'FILIAL' => 'Filial'] as $code => $name) {
                $exists = DB::table('warehouses')
                    ->where('company_id', $companyId)
                    ->where('code', $code)
                    ->exists();

                if (! $exists) {
                    DB::table('warehouses')->insert([
                        'id' => (string) Str::uuid7(),
                        'company_id' => $companyId,
                        'name' => $name,
                        'code' => $code,
                        'location' => null,
                        'is_active' => true,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        }

        $counters = [];

        $serials = DB::table('product_serials')
            ->whereNull('acotech_code')
            ->orderBy('company_id')
            ->orderBy('created_at')
            ->orderBy('id')
            ->get(['id', 'company_id']);

        foreach ($serials as $serial) {
            $companyId = (string) $serial->company_id;
            $counters[$companyId] = ($counters[$companyId] ?? 0) + 1;

            DB::table('product_serials')
                ->where('id', $serial->id)
                ->update(['acotech_code' => sprintf('ACO-U%06d', $counters[$companyId])]);
        }
    }

    public function down(): void
    {
        // Dados de estoque e códigos de unidade preservados.
    }
};
