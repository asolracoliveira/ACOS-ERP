<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Converte códigos/SKU existentes de cadastros e produtos para o padrão numérico (ex.: 0001).
     */
    public function up(): void
    {
        $targets = [
            'suppliers' => 'code',
            'sellers' => 'code',
            'carriers' => 'code',
            'employees' => 'code',
            'products' => 'sku',
        ];

        foreach ($targets as $tableName => $column) {
            DB::transaction(function () use ($tableName, $column): void {
                $records = DB::table($tableName)
                    ->orderBy('company_id')
                    ->orderByRaw('case when deleted_at is null then 0 else 1 end')
                    ->orderBy('created_at')
                    ->orderBy('id')
                    ->get(['id', 'company_id', $column]);

                $assignments = [];
                $used = [];

                foreach ($records as $record) {
                    $companyId = (string) $record->company_id;
                    $used[$companyId] ??= [];

                    $digits = preg_replace('/\D+/', '', (string) $record->{$column}) ?? '';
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
                    $assignments[] = ['id' => $record->id, $column => $candidate];
                }

                foreach ($records as $index => $record) {
                    DB::table($tableName)
                        ->where('id', $record->id)
                        ->update([$column => '__tmp__'.$index]);
                }

                foreach ($assignments as $assignment) {
                    DB::table($tableName)
                        ->where('id', $assignment['id'])
                        ->update([$column => $assignment[$column]]);
                }
            });
        }
    }

    /**
     * A conversão não preserva o formato antigo dos códigos.
     */
    public function down(): void
    {
        //
    }
};
