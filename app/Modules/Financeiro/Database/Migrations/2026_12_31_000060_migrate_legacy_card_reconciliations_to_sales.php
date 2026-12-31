<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            $this->migrateLegacySaleRows();
            $this->migrateLegacyUnlinkedRows();
        });
    }

    public function down(): void
    {
        // Migração de dados irreversível (converte linhas por parcela em 1 linha por venda + agenda).
    }

    protected function migrateLegacySaleRows(): void
    {
        $legacyRows = DB::table('card_reconciliations')
            ->whereNotNull('sale_id')
            ->whereNull('expected_gross_amount_cents')
            ->where('external_reference', 'like', 'sale:%:%')
            ->orderBy('installment_number')
            ->get()
            ->groupBy('sale_id');

        foreach ($legacyRows as $saleId => $rows) {
            $first = $rows->first();
            $headerReference = "sale:{$saleId}";

            $headerExists = DB::table('card_reconciliations')
                ->where('company_id', $first->company_id)
                ->where('external_reference', $headerReference)
                ->exists();

            if ($headerExists) {
                continue;
            }

            $gross = (int) $rows->sum('gross_amount_cents');
            $fee = (int) $rows->sum('fee_amount_cents');
            $net = (int) $rows->sum('net_amount_cents');
            $totalInstallments = (int) $rows->max('total_installments');
            $dueDates = $rows->pluck('due_date')->filter()->sort()->values();
            $firstDue = $dueDates->first() ?? $first->due_date ?? $first->emission_date;
            $allReconciled = $rows->every(fn (object $row): bool => $row->status === 'reconciled');
            $anyReconciled = $rows->contains(fn (object $row): bool => $row->status === 'reconciled');
            $status = $allReconciled ? 'reconciled' : ($anyReconciled ? 'partially_reconciled' : 'pending');
            $compensationDate = $rows->pluck('compensation_date')->filter()->first();
            $reconciledAt = $rows->pluck('reconciled_at')->filter()->max();
            $reconciledBy = $rows->pluck('reconciled_by')->filter()->first();
            $rate = $gross > 0 ? round($fee / $gross * 100, 4) : null;
            $sale = DB::table('sales')->where('id', $saleId)->first();
            $now = now();
            $headerId = (string) Str::uuid();

            $realized = in_array($status, ['reconciled', 'partially_reconciled'], true);

            DB::table('card_reconciliations')->insert([
                'id' => $headerId,
                'company_id' => $first->company_id,
                'acquirer_id' => $first->acquirer_id,
                'card_brand_id' => $first->card_brand_id,
                'sale_id' => $saleId,
                'sale_number' => $first->sale_number,
                'acquirer_nsu' => $first->acquirer_nsu ?? ($sale->acquirer_nsu ?? null),
                'payment_method' => $first->payment_method,
                'fee_bearer' => $first->fee_bearer,
                'emission_date' => $first->emission_date,
                'emission_time' => $first->emission_time ?? ($sale->sale_time ?? null),
                'due_date' => $firstDue,
                'installment_number' => 1,
                'total_installments' => max(1, $totalInstallments),
                'compensation_date' => $allReconciled ? ($compensationDate ?? $firstDue) : null,
                'gross_amount_cents' => $gross,
                'fee_amount_cents' => $fee,
                'net_amount_cents' => $net,
                'actual_fee_percent' => $rate ?? 0,
                'expected_gross_amount_cents' => $gross,
                'expected_fee_amount_cents' => $fee,
                'expected_net_amount_cents' => $net,
                'expected_fee_percent' => $rate,
                'expected_compensation_date' => $firstDue,
                'realized_gross_amount_cents' => $realized ? $gross : null,
                'realized_fee_amount_cents' => $realized ? $fee : null,
                'realized_net_amount_cents' => $realized ? $net : null,
                'realized_fee_percent' => $realized ? $rate : null,
                'realized_compensation_date' => $allReconciled ? ($compensationDate ?? $firstDue) : null,
                'realized_at' => $realized ? ($reconciledAt ?? $now) : null,
                'settlement_plan' => 'per_installment',
                'status' => $status,
                'reconciled_at' => $allReconciled ? ($reconciledAt ?? $now) : null,
                'reconciled_by' => $allReconciled ? $reconciledBy : null,
                'external_reference' => $headerReference,
                'notes' => $first->notes,
                'created_at' => $first->created_at,
                'updated_at' => $now,
            ]);

            foreach ($rows as $row) {
                $rowRate = $row->gross_amount_cents > 0
                    ? round($row->fee_amount_cents / $row->gross_amount_cents * 100, 4)
                    : null;
                $rowRealized = $row->status === 'reconciled';

                DB::table('card_reconciliation_schedules')->insert([
                    'id' => (string) Str::uuid(),
                    'company_id' => $row->company_id,
                    'card_reconciliation_id' => $headerId,
                    'installment_number' => max(1, (int) $row->installment_number),
                    'total_installments' => max(1, (int) $row->total_installments),
                    'due_date' => $row->due_date,
                    'expected_gross_amount_cents' => $row->gross_amount_cents,
                    'expected_fee_amount_cents' => $row->fee_amount_cents,
                    'expected_net_amount_cents' => $row->net_amount_cents,
                    'expected_fee_percent' => $rowRate,
                    'realized_gross_amount_cents' => $rowRealized ? $row->gross_amount_cents : null,
                    'realized_fee_amount_cents' => $rowRealized ? $row->fee_amount_cents : null,
                    'realized_net_amount_cents' => $rowRealized ? $row->net_amount_cents : null,
                    'realized_compensation_date' => $rowRealized ? $row->compensation_date : null,
                    'status' => $row->status,
                    'notes' => null,
                    'created_at' => $row->created_at,
                    'updated_at' => $now,
                ]);

                DB::table('card_reconciliations')->where('id', $row->id)->delete();
            }
        }
    }

    protected function migrateLegacyUnlinkedRows(): void
    {
        $rows = DB::table('card_reconciliations')
            ->whereNull('expected_gross_amount_cents')
            ->whereNull('sale_id')
            ->get();

        foreach ($rows as $row) {
            $isImported = str_starts_with((string) $row->external_reference, 'csv:');
            $updates = [
                'realized_gross_amount_cents' => $row->gross_amount_cents,
                'realized_fee_amount_cents' => $row->fee_amount_cents,
                'realized_net_amount_cents' => $row->net_amount_cents,
                'realized_fee_percent' => $row->actual_fee_percent,
                'realized_compensation_date' => $row->compensation_date,
                'realized_at' => $row->reconciled_at ?? $row->created_at,
            ];

            if ($isImported) {
                $updates['status'] = 'unlinked';
                $updates['import_reference'] = $row->external_reference;
                $updates['compensation_date'] = null;
                $updates['reconciled_at'] = null;
                $updates['reconciled_by'] = null;
            }

            DB::table('card_reconciliations')->where('id', $row->id)->update($updates);
        }
    }
};
