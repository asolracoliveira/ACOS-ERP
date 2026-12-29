<?php

namespace App\Modules\Financeiro\Services;

use App\Models\User;
use App\Modules\Core\Models\Company;
use App\Modules\Financeiro\Enums\CardPaymentMethod;
use App\Modules\Financeiro\Enums\CardReconciliationStatus;
use App\Modules\Financeiro\Models\Acquirer;
use App\Modules\Financeiro\Models\CardReconciliation;
use App\Modules\Vendas\Models\Sale;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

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
     * Gera lançamentos pendentes a partir das vendas confirmadas pagas em cartão de crédito/débito.
     *
     * @return array{created: int, skipped: int}
     */
    public function generateFromSales(Company $company, Acquirer $acquirer, ?User $user = null): array
    {
        $created = 0;
        $skipped = 0;

        $sales = Sale::query()
            ->where('company_id', $company->getKey())
            ->whereNotNull('confirmed_at')
            ->with('paymentMethod')
            ->orderBy('number')
            ->get();

        foreach ($sales as $sale) {
            $method = $this->cardMethodForSale($sale);

            if ($method === null) {
                continue;
            }

            $installments = max(1, (int) $sale->installments);
            $totalCents = max(0, (int) $sale->total_cents);
            $baseCents = intdiv($totalCents, $installments);
            $remainderCents = $totalCents % $installments;
            $intervalDays = max(1, (int) ($sale->interval_days ?: 30));
            $emissionDate = CarbonImmutable::instance($sale->issue_date);
            $firstDueDate = $sale->first_due_date
                ? CarbonImmutable::instance($sale->first_due_date)
                : $emissionDate;

            for ($installment = 1; $installment <= $installments; $installment++) {
                $grossCents = $baseCents + ($installment === 1 ? $remainderCents : 0);
                $dueDate = $firstDueDate->addDays($intervalDays * ($installment - 1));
                $reference = "sale:{$sale->getKey()}:{$installment}";

                $record = CardReconciliation::query()->firstOrCreate(
                    [
                        'company_id' => $company->getKey(),
                        'external_reference' => $reference,
                    ],
                    [
                        'acquirer_id' => $acquirer->getKey(),
                        'sale_id' => $sale->getKey(),
                        'sale_number' => (string) $sale->number,
                        'payment_method' => $method->value,
                        'emission_date' => $emissionDate->toDateString(),
                        'due_date' => $dueDate->toDateString(),
                        'installment_number' => $installment,
                        'total_installments' => $installments,
                        'gross_amount_cents' => $grossCents,
                        'fee_amount_cents' => 0,
                        'net_amount_cents' => $grossCents,
                        'status' => CardReconciliationStatus::Pending->value,
                    ],
                );

                if ($record->wasRecentlyCreated) {
                    $created++;
                } else {
                    $skipped++;
                }
            }
        }

        return [
            'created' => $created,
            'skipped' => $skipped,
        ];
    }

    protected function cardMethodForSale(Sale $sale): ?CardPaymentMethod
    {
        $paymentMethod = $sale->paymentMethod;
        $label = Str::lower(Str::ascii(trim((string) ($paymentMethod?->type ?: $paymentMethod?->name))));

        if (! str_contains($label, 'cartao')) {
            return null;
        }

        if (str_contains($label, 'debito')) {
            return CardPaymentMethod::Debit;
        }

        if (str_contains($label, 'credito')) {
            return CardPaymentMethod::Credit;
        }

        return null;
    }
}
