<?php

namespace App\Modules\Financeiro\Services;

use App\Models\User;
use App\Modules\Financeiro\Enums\CardFeeBearer;
use App\Modules\Financeiro\Enums\CardPaymentMethod;
use App\Modules\Financeiro\Enums\CardReconciliationStatus;
use App\Modules\Financeiro\Models\Acquirer;
use App\Modules\Financeiro\Models\CardReconciliation;
use App\Modules\Vendas\Models\Sale;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class CardReconciliationService
{
    public function reconcile(CardReconciliation $record, CarbonInterface|string $compensationDate, ?User $user = null): CardReconciliation
    {
        $date = $compensationDate instanceof CarbonInterface
            ? $compensationDate->toDateString()
            : CarbonImmutable::parse($compensationDate)->toDateString();

        $record->forceFill([
            'compensation_date' => $date,
            'status' => CardReconciliationStatus::Reconciled->value,
            'reconciled_at' => $record->reconciled_at ?? now(),
            'reconciled_by' => $record->reconciled_by ?? $user?->getKey(),
        ])->save();

        return $record->refresh();
    }

    /**
     * @param  iterable<int, CardReconciliation>  $records
     */
    public function reconcileMany(iterable $records, CarbonInterface|string $compensationDate, ?User $user = null): int
    {
        return DB::transaction(function () use ($records, $compensationDate, $user): int {
            $count = 0;

            foreach ($records as $record) {
                if ($record->status !== CardReconciliationStatus::Pending) {
                    continue;
                }

                $this->reconcile($record, $compensationDate, $user);
                $count++;
            }

            return $count;
        });
    }

    public function reopen(CardReconciliation $record): CardReconciliation
    {
        $record->forceFill([
            'status' => CardReconciliationStatus::Pending->value,
            'compensation_date' => null,
            'reconciled_at' => null,
            'reconciled_by' => null,
        ])->save();

        return $record->refresh();
    }

    /**
     * Gera as parcelas da conciliação de cartões a partir de uma venda confirmada.
     * A regra cadastrada no adquirente define a taxa e quem paga:
     * - Estabelecimento (absorve): líquido = valor da parcela − taxa.
     * - Cliente (repassa): valor bruto é majorado para que o líquido seja exatamente a parcela da venda.
     *
     * @return array{created: int, skipped: int}
     */
    public function generateFromSale(Sale $sale): array
    {
        $result = ['created' => 0, 'skipped' => 0];

        $paymentMethod = $sale->paymentMethod()->withTrashed()->first();
        $cardType = $paymentMethod?->cardType();

        if ($cardType === null) {
            return $result;
        }

        $acquirer = $sale->acquirer_id
            ? Acquirer::query()->withTrashed()->with('fees')->find($sale->acquirer_id)
            : null;

        if ($acquirer === null) {
            return $result;
        }

        $totalCents = max(0, (int) $sale->total_cents);

        if ($totalCents <= 0) {
            return $result;
        }

        $totalInstallments = $cardType === CardPaymentMethod::Debit
            ? 1
            : max(1, (int) $sale->installments);
        $baseCents = intdiv($totalCents, $totalInstallments);
        $remainderCents = $totalCents % $totalInstallments;
        $intervalDays = max(1, (int) ($sale->interval_days ?: 30));
        $emissionDate = CarbonImmutable::instance($sale->issue_date);
        $firstDueDate = $sale->first_due_date
            ? CarbonImmutable::instance($sale->first_due_date)
            : $emissionDate;

        $rule = $acquirer->feeFor($cardType, $totalInstallments, $sale->card_brand_id);
        $rate = $rule !== null ? (float) $rule->fee_percent : null;
        $bearer = $rule?->fee_bearer;

        for ($installment = 1; $installment <= $totalInstallments; $installment++) {
            $amountCents = $baseCents + ($installment === 1 ? $remainderCents : 0);
            $grossCents = $amountCents;
            $feeCents = 0;
            $netCents = $amountCents;

            if ($rule !== null && $rate !== null) {
                if ($bearer === CardFeeBearer::Customer && $rate > 0 && $rate < 100) {
                    $grossCents = (int) round($amountCents / (1 - ($rate / 100)));
                    $feeCents = max(0, $grossCents - $amountCents);
                    $netCents = $grossCents - $feeCents;
                } else {
                    $grossCents = $amountCents;
                    $feeCents = (int) round($grossCents * $rate / 100);
                    $netCents = $grossCents - $feeCents;
                }
            }

            $dueDate = $firstDueDate->addDays($intervalDays * ($installment - 1));
            $reference = "sale:{$sale->getKey()}:{$installment}";

            $record = CardReconciliation::query()->firstOrCreate(
                [
                    'company_id' => $sale->company_id,
                    'external_reference' => $reference,
                ],
                [
                    'acquirer_id' => $acquirer->getKey(),
                    'card_brand_id' => $sale->card_brand_id,
                    'sale_id' => $sale->getKey(),
                    'sale_number' => (string) $sale->number,
                    'payment_method' => $cardType->value,
                    'fee_bearer' => $bearer?->value,
                    'emission_date' => $emissionDate->toDateString(),
                    'due_date' => $dueDate->toDateString(),
                    'installment_number' => $installment,
                    'total_installments' => $totalInstallments,
                    'gross_amount_cents' => $grossCents,
                    'fee_amount_cents' => $feeCents,
                    'net_amount_cents' => $netCents,
                    'status' => CardReconciliationStatus::Pending->value,
                ],
            );

            if ($record->wasRecentlyCreated) {
                $result['created']++;
            } else {
                $result['skipped']++;
            }
        }

        return $result;
    }
}
