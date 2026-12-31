<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            $headers = DB::table('card_reconciliations')
                ->where('settlement_plan', 'per_installment')
                ->whereNotNull('expected_gross_amount_cents')
                ->get();

            foreach ($headers as $header) {
                $schedules = DB::table('card_reconciliation_schedules')
                    ->where('card_reconciliation_id', $header->id)
                    ->orderBy('installment_number')
                    ->get()
                    ->values();

                if ($schedules->isEmpty()) {
                    continue;
                }

                $ratePercent = $header->expected_fee_percent !== null ? (float) $header->expected_fee_percent : null;
                $rate = $ratePercent !== null ? $ratePercent / 100 : null;
                $isCustomer = $header->fee_bearer === 'customer' && $rate !== null && $rate > 0 && $rate < 1;

                if ($isCustomer) {
                    $totalNet = (int) $header->expected_net_amount_cents;
                    $totalGross = (int) round($totalNet / (1 - $rate));
                    $totalFee = max(0, $totalGross - $totalNet);
                } else {
                    $totalGross = (int) $header->expected_gross_amount_cents;
                    $totalFee = ($rate !== null && $rate > 0) ? (int) round($totalGross * $rate) : 0;
                    $totalNet = $totalGross - $totalFee;
                }

                $updates = [
                    'expected_gross_amount_cents' => $totalGross,
                    'expected_fee_amount_cents' => $totalFee,
                    'expected_net_amount_cents' => $totalNet,
                    'updated_at' => now(),
                ];

                if ($header->realized_gross_amount_cents === null) {
                    $updates['gross_amount_cents'] = $totalGross;
                    $updates['fee_amount_cents'] = $totalFee;
                    $updates['net_amount_cents'] = $totalNet;
                    $updates['actual_fee_percent'] = $totalGross > 0 ? round($totalFee / $totalGross * 100, 4) : 0;
                }

                DB::table('card_reconciliations')->where('id', $header->id)->update($updates);

                $count = $schedules->count();
                $baseGross = intdiv($totalGross, $count);
                $remainderGross = $totalGross % $count;
                $allocatedFee = 0;
                $baseNet = intdiv($totalNet, $count);
                $remainderNet = $totalNet % $count;
                $allocatedGross = 0;

                foreach ($schedules as $index => $schedule) {
                    $position = $index + 1;
                    $isLast = $position === $count;

                    if ($isCustomer) {
                        $netCents = $baseNet + ($position === 1 ? $remainderNet : 0);

                        if (! $isLast && $totalNet > 0) {
                            $grossCents = (int) round($totalGross * $netCents / $totalNet);
                        } else {
                            $grossCents = $totalGross - $allocatedGross;
                        }

                        $allocatedGross += $grossCents;
                        $feeCents = max(0, $grossCents - $netCents);
                    } else {
                        $grossCents = $baseGross + ($position === 1 ? $remainderGross : 0);

                        if (! $isLast) {
                            $feeCents = ($rate !== null && $rate > 0) ? (int) round($grossCents * $rate) : 0;
                        } else {
                            $feeCents = max(0, $totalFee - $allocatedFee);
                        }

                        $allocatedFee += $feeCents;
                        $netCents = $grossCents - $feeCents;
                    }

                    DB::table('card_reconciliation_schedules')->where('id', $schedule->id)->update([
                        'expected_gross_amount_cents' => $grossCents,
                        'expected_fee_amount_cents' => $feeCents,
                        'expected_net_amount_cents' => $netCents,
                        'expected_fee_percent' => $ratePercent,
                        'updated_at' => now(),
                    ]);
                }
            }
        });
    }

    public function down(): void
    {
        // Recalcula arredondamento dos previstos; não há reversão necessária.
    }
};
