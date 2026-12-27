<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Converte os códigos de clientes existentes para o padrão numérico (ex.: 0001).
     */
    public function up(): void
    {
        DB::transaction(function (): void {
            $customers = DB::table('customers')
                ->orderBy('company_id')
                ->orderBy('created_at')
                ->orderBy('id')
                ->get(['id', 'company_id', 'code']);

            $assignments = [];
            $used = [];

            foreach ($customers as $customer) {
                $companyId = (string) $customer->company_id;
                $used[$companyId] ??= [];

                $digits = preg_replace('/\D+/', '', (string) $customer->code) ?? '';
                $candidate = null;

                if ($digits !== '') {
                    $normalized = ltrim($digits, '0') ?: '0';
                    $candidate = str_pad($normalized, 4, '0', STR_PAD_LEFT);
                }

                if ($candidate === null || isset($used[$companyId][$candidate])) {
                    $number = 1;

                    do {
                        $candidate = sprintf('%04d', $number);
                        $number++;
                    } while (isset($used[$companyId][$candidate]));
                }

                $used[$companyId][$candidate] = true;
                $assignments[] = ['id' => $customer->id, 'code' => $candidate];
            }

            DB::table('customers')->update(['code' => null]);

            foreach ($assignments as $assignment) {
                DB::table('customers')
                    ->where('id', $assignment['id'])
                    ->update(['code' => $assignment['code']]);
            }
        });
    }

    /**
     * A conversão não preserva o formato antigo dos códigos.
     */
    public function down(): void
    {
        //
    }
};
