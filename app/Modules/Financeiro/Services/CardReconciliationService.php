<?php

namespace App\Modules\Financeiro\Services;

use App\Models\User;
use App\Modules\Core\Models\Company;
use App\Modules\Financeiro\Enums\CardFeeBearer;
use App\Modules\Financeiro\Enums\CardPaymentMethod;
use App\Modules\Financeiro\Enums\CardReconciliationStatus;
use App\Modules\Financeiro\Enums\FinancialEntryDirection;
use App\Modules\Financeiro\Enums\FinancialEntryStatus;
use App\Modules\Financeiro\Enums\FinancialEntryType;
use App\Modules\Financeiro\Enums\SettlementPlan;
use App\Modules\Financeiro\Models\Acquirer;
use App\Modules\Financeiro\Models\CardReconciliation;
use App\Modules\Financeiro\Models\CardReconciliationSchedule;
use App\Modules\Financeiro\Models\ChartOfAccount;
use App\Modules\Financeiro\Models\FinancialEntry;
use App\Modules\Vendas\Models\Sale;
use App\Support\BrazilianBusinessDays;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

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
                if (! in_array($record->status, [CardReconciliationStatus::Pending, CardReconciliationStatus::PartiallyReconciled], true)) {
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
     * Gera UM lançamento por venda confirmada + agenda de recebíveis + títulos no Contas a Receber.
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
            ? Acquirer::query()->withTrashed()->with('fees.cardBrands')->find($sale->acquirer_id)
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
        $emissionDate = CarbonImmutable::instance($sale->issue_date)->startOfDay();
        $firstDueDate = $sale->first_due_date
            ? CarbonImmutable::instance($sale->first_due_date)->startOfDay()
            : $emissionDate;

        $rule = $acquirer->feeFor($cardType, $totalInstallments, $sale->card_brand_id);
        $rate = $rule !== null ? (float) $rule->fee_percent : null;
        $bearer = $rule?->fee_bearer;

        $plan = $acquirer->settlementPlan();
        $expectedCompensationDate = match ($plan) {
            SettlementPlan::Immediate => $emissionDate,
            SettlementPlan::BusinessDays => BrazilianBusinessDays::add($emissionDate, max(0, (int) $acquirer->repayment_days)),
            SettlementPlan::PerInstallment => $firstDueDate,
        };

        $customerGrossUp = $rule !== null && $rate !== null && $bearer === CardFeeBearer::Customer && $rate > 0 && $rate < 100;

        if ($customerGrossUp) {
            $expectedGross = (int) round($totalCents / (1 - ($rate / 100)));
            $expectedFee = max(0, $expectedGross - $totalCents);
            $expectedNet = $expectedGross - $expectedFee;
        } elseif ($rule !== null && $rate !== null) {
            $expectedGross = $totalCents;
            $expectedFee = (int) round($expectedGross * $rate / 100);
            $expectedNet = $expectedGross - $expectedFee;
        } else {
            $expectedGross = $totalCents;
            $expectedFee = 0;
            $expectedNet = $totalCents;
        }

        $installmentAmounts = [];

        if ($plan === SettlementPlan::PerInstallment) {
            if ($customerGrossUp) {
                $baseNet = intdiv($expectedNet, $totalInstallments);
                $remainderNet = $expectedNet % $totalInstallments;
                $allocatedGross = 0;

                for ($installment = 1; $installment <= $totalInstallments; $installment++) {
                    $netCents = $baseNet + ($installment === 1 ? $remainderNet : 0);

                    if ($installment < $totalInstallments && $expectedNet > 0) {
                        $grossCents = (int) round($expectedGross * $netCents / $expectedNet);
                    } else {
                        $grossCents = $expectedGross - $allocatedGross;
                    }

                    $allocatedGross += $grossCents;

                    $installmentAmounts[$installment] = [
                        'gross' => $grossCents,
                        'fee' => max(0, $grossCents - $netCents),
                        'net' => $netCents,
                        'due_date' => $firstDueDate->addDays($intervalDays * ($installment - 1)),
                    ];
                }
            } else {
                $baseGross = intdiv($expectedGross, $totalInstallments);
                $remainderGross = $expectedGross % $totalInstallments;
                $allocatedFee = 0;

                for ($installment = 1; $installment <= $totalInstallments; $installment++) {
                    $grossCents = $baseGross + ($installment === 1 ? $remainderGross : 0);

                    if ($installment < $totalInstallments) {
                        $feeCents = ($rule !== null && $rate !== null)
                            ? (int) round($grossCents * $rate / 100)
                            : 0;
                    } else {
                        $feeCents = max(0, $expectedFee - $allocatedFee);
                    }

                    $allocatedFee += $feeCents;

                    $installmentAmounts[$installment] = [
                        'gross' => $grossCents,
                        'fee' => $feeCents,
                        'net' => $grossCents - $feeCents,
                        'due_date' => $firstDueDate->addDays($intervalDays * ($installment - 1)),
                    ];
                }
            }
        }

        $reference = "sale:{$sale->getKey()}";

        return DB::transaction(function () use (
            $sale,
            $acquirer,
            $cardType,
            $totalInstallments,
            $emissionDate,
            $firstDueDate,
            $rate,
            $bearer,
            $installmentAmounts,
            $expectedGross,
            $expectedFee,
            $expectedNet,
            $plan,
            $expectedCompensationDate,
            $reference,
            &$result,
        ): array {
            $record = CardReconciliation::query()
                ->where('company_id', $sale->company_id)
                ->where('external_reference', $reference)
                ->first();

            if ($record !== null) {
                $result['skipped'] = 1;

                return $result;
            }

            $headerDueDate = $plan === SettlementPlan::PerInstallment ? $firstDueDate : $expectedCompensationDate;

            $record = CardReconciliation::create([
                'company_id' => $sale->company_id,
                'acquirer_id' => $acquirer->getKey(),
                'card_brand_id' => $sale->card_brand_id,
                'sale_id' => $sale->getKey(),
                'sale_number' => (string) $sale->number,
                'acquirer_nsu' => $sale->acquirer_nsu,
                'payment_method' => $cardType->value,
                'fee_bearer' => $bearer?->value,
                'emission_date' => $emissionDate->toDateString(),
                'emission_time' => $sale->sale_time,
                'due_date' => $headerDueDate->toDateString(),
                'installment_number' => 1,
                'total_installments' => $totalInstallments,
                'gross_amount_cents' => $expectedGross,
                'fee_amount_cents' => $expectedFee,
                'net_amount_cents' => $expectedNet,
                'expected_gross_amount_cents' => $expectedGross,
                'expected_fee_amount_cents' => $expectedFee,
                'expected_net_amount_cents' => $expectedNet,
                'expected_fee_percent' => $rate,
                'expected_compensation_date' => $expectedCompensationDate->toDateString(),
                'settlement_plan' => $plan->value,
                'status' => CardReconciliationStatus::Pending->value,
                'external_reference' => $reference,
            ]);

            $company = Company::query()->findOrFail($sale->company_id);
            $chartAccount = $this->cardReceivableAccount($company);
            $acquirerName = $acquirer->name;
            $brandName = $record->cardBrand?->name;
            $actorId = auth()->id() ?? $sale->created_by;

            $schedulesData = [];

            if ($plan === SettlementPlan::PerInstallment) {
                foreach ($installmentAmounts as $number => $amount) {
                    $schedulesData[] = [
                        'installment_number' => $number,
                        'total_installments' => $totalInstallments,
                        'due_date' => $amount['due_date'],
                        'gross' => $amount['gross'],
                        'fee' => $amount['fee'],
                        'net' => $amount['net'],
                    ];
                }
            } else {
                $schedulesData[] = [
                    'installment_number' => 1,
                    'total_installments' => 1,
                    'due_date' => $expectedCompensationDate,
                    'gross' => $expectedGross,
                    'fee' => $expectedFee,
                    'net' => $expectedNet,
                ];
            }

            $groupUuid = count($schedulesData) > 1 ? (string) Str::uuid7() : null;

            foreach ($schedulesData as $data) {
                $schedule = CardReconciliationSchedule::create([
                    'company_id' => $sale->company_id,
                    'card_reconciliation_id' => $record->getKey(),
                    'installment_number' => $data['installment_number'],
                    'total_installments' => $data['total_installments'],
                    'due_date' => $data['due_date']->toDateString(),
                    'expected_gross_amount_cents' => $data['gross'],
                    'expected_fee_amount_cents' => $data['fee'],
                    'expected_net_amount_cents' => $data['net'],
                    'expected_fee_percent' => $rate,
                    'status' => CardReconciliationStatus::Pending->value,
                ]);

                if ($chartAccount === null || $data['net'] <= 0) {
                    continue;
                }

                $installmentLabel = count($schedulesData) > 1
                    ? " ({$data['installment_number']}/{$data['total_installments']})"
                    : '';
                $description = sprintf(
                    'Venda #%04d · %s · %s · %dx%s',
                    (int) $sale->number,
                    $acquirerName,
                    $brandName ?? $cardType->label(),
                    $totalInstallments,
                    $installmentLabel,
                );

                $entry = FinancialEntry::create([
                    'company_id' => $sale->company_id,
                    'type' => FinancialEntryDirection::Receivable->value,
                    'chart_of_account_id' => $chartAccount->getKey(),
                    'customer_id' => $sale->customer_id,
                    'service_order_id' => null,
                    'sale_id' => $sale->getKey(),
                    'description' => mb_substr($description, 0, 255),
                    'document_number' => (string) $sale->number,
                    'issue_date' => $emissionDate->toDateString(),
                    'competence_date' => $emissionDate->toDateString(),
                    'due_date' => $data['due_date']->toDateString(),
                    'original_amount_cents' => $data['net'],
                    'discount_cents' => 0,
                    'interest_cents' => 0,
                    'penalty_cents' => 0,
                    'settled_amount_cents' => 0,
                    'status' => FinancialEntryStatus::Open->value,
                    'entry_type' => count($schedulesData) > 1 ? FinancialEntryType::Installment->value : FinancialEntryType::OneTime->value,
                    'group_uuid' => $groupUuid,
                    'installment_number' => $data['installment_number'],
                    'total_installments' => $data['total_installments'],
                    'notes' => sprintf(
                        'Origem: Conciliação de cartões · Venda #%04d · %s · %s · Plano: %s',
                        (int) $sale->number,
                        $acquirerName,
                        $plan->label(),
                        $sale->acquirer_nsu ? 'NSU '.$sale->acquirer_nsu : 'sem NSU',
                    ),
                    'created_by' => $actorId,
                    'updated_by' => $actorId,
                ]);

                $schedule->update(['financial_entry_id' => $entry->getKey()]);
            }

            $result['created'] = 1;

            return $result;
        });
    }

    /**
     * @param  array{gross_amount_cents:int, fee_amount_cents:int, net_amount_cents?:int, compensation_date?:?string, import_reference?:?string, notes?:?string, acquirer_nsu?:?string}  $realized
     */
    public function mergeRealized(CardReconciliation $record, array $realized, ?User $user = null): CardReconciliation
    {
        return DB::transaction(function () use ($record, $realized, $user): CardReconciliation {
            $gross = max(0, (int) $realized['gross_amount_cents']);
            $fee = max(0, (int) $realized['fee_amount_cents']);
            $net = max(0, (int) ($realized['net_amount_cents'] ?? ($gross - $fee)));
            $explicitCompensation = filled($realized['compensation_date'] ?? null)
                ? CarbonImmutable::parse($realized['compensation_date'])->startOfDay()
                : null;

            $expectedDate = $record->expected_compensation_date
                ? CarbonImmutable::instance($record->expected_compensation_date)->startOfDay()
                : null;

            $today = CarbonImmutable::today();

            if ($explicitCompensation !== null) {
                $status = CardReconciliationStatus::Reconciled;
                $compensationDate = $explicitCompensation->toDateString();
                $realizedCompDate = $explicitCompensation->toDateString();
            } elseif ($expectedDate !== null) {
                $realizedCompDate = $expectedDate->toDateString();

                if ($today->greaterThanOrEqualTo($expectedDate)) {
                    $status = CardReconciliationStatus::Reconciled;
                    $compensationDate = $expectedDate->toDateString();
                } else {
                    $status = CardReconciliationStatus::Pending;
                    $compensationDate = null;
                }
            } else {
                $status = CardReconciliationStatus::Pending;
                $compensationDate = null;
                $realizedCompDate = null;
            }

            $record->forceFill([
                'gross_amount_cents' => $gross,
                'fee_amount_cents' => $fee,
                'net_amount_cents' => $gross - $fee,
                'realized_gross_amount_cents' => $gross,
                'realized_fee_amount_cents' => $fee,
                'realized_net_amount_cents' => $net,
                'realized_compensation_date' => $realizedCompDate,
                'realized_at' => now(),
                'import_reference' => $realized['import_reference'] ?? $record->import_reference,
                'acquirer_nsu' => $realized['acquirer_nsu'] ?? $record->acquirer_nsu,
                'compensation_date' => $compensationDate,
                'status' => $status->value,
                'reconciled_at' => $status === CardReconciliationStatus::Reconciled ? now() : null,
                'reconciled_by' => $status === CardReconciliationStatus::Reconciled ? $user?->getKey() : null,
            ])->save();

            $record->refresh();

            $this->syncSchedulesAfterRealization($record, $status, $realizedCompDate);

            return $record;
        });
    }

    protected function syncSchedulesAfterRealization(CardReconciliation $record, CardReconciliationStatus $status, ?string $compensationDate): void
    {
        $schedules = $record->schedules()->get();

        if ($schedules->count() !== 1) {
            return;
        }

        /** @var CardReconciliationSchedule $schedule */
        $schedule = $schedules->first();

        $schedule->forceFill([
            'realized_gross_amount_cents' => $record->realized_gross_amount_cents,
            'realized_fee_amount_cents' => $record->realized_fee_amount_cents,
            'realized_net_amount_cents' => $record->realized_net_amount_cents,
            'realized_compensation_date' => $compensationDate,
            'status' => $status->value,
        ])->save();

        $entry = $schedule->financialEntry;

        if ($entry !== null && $entry->settled_amount_cents === 0 && $entry->settlements()->doesntExist()) {
            $newAmount = (int) $record->realized_net_amount_cents;

            if ($newAmount > 0) {
                $entry->forceFill(['original_amount_cents' => $newAmount])->save();
            }
        }
    }

    public function linkUnlinked(CardReconciliation $unlinked, CardReconciliation $target, ?User $user = null): CardReconciliation
    {
        if ($unlinked->company_id !== $target->company_id) {
            throw ValidationException::withMessages(['target_id' => 'A venda selecionada pertence a outra empresa.']);
        }

        if ($unlinked->status !== CardReconciliationStatus::Unlinked) {
            throw ValidationException::withMessages(['target_id' => 'Este lançamento não está sem vínculo.']);
        }

        if ($target->realized_gross_amount_cents !== null) {
            throw ValidationException::withMessages(['target_id' => 'A venda selecionada já possui lançamento conciliado.']);
        }

        if ($target->sale_id === null) {
            throw ValidationException::withMessages(['target_id' => 'Selecione uma venda lançada pelo Pedido de venda.']);
        }

        return DB::transaction(function () use ($unlinked, $target, $user): CardReconciliation {
            $realized = [
                'gross_amount_cents' => $unlinked->realized_gross_amount_cents ?? $unlinked->gross_amount_cents,
                'fee_amount_cents' => $unlinked->realized_fee_amount_cents ?? $unlinked->fee_amount_cents,
                'net_amount_cents' => $unlinked->realized_net_amount_cents ?? $unlinked->net_amount_cents,
                'compensation_date' => $unlinked->realized_compensation_date?->toDateString() ?? $unlinked->compensation_date?->toDateString(),
                'import_reference' => $unlinked->import_reference,
                'notes' => $unlinked->notes,
                'acquirer_nsu' => $unlinked->acquirer_nsu,
            ];

            $unlinked->forceFill(['import_reference' => null])->saveQuietly();
            $unlinked->forceDelete();

            return $this->mergeRealized($target, $realized, $user);
        });
    }

    public function promoteDueSettlements(?Company $company = null): int
    {
        $today = CarbonImmutable::today()->toDateString();

        $query = CardReconciliation::query()
            ->whereNotNull('realized_gross_amount_cents')
            ->where('status', CardReconciliationStatus::Pending->value)
            ->whereNotNull('expected_compensation_date')
            ->whereDate('expected_compensation_date', '<=', $today);

        if ($company !== null) {
            $query->where('company_id', $company->getKey());
        }

        $records = $query->get();
        $count = 0;

        foreach ($records as $record) {
            $date = $record->expected_compensation_date?->toDateString();

            if ($date === null) {
                continue;
            }

            $record->forceFill([
                'status' => CardReconciliationStatus::Reconciled->value,
                'compensation_date' => $date,
                'realized_compensation_date' => $date,
                'reconciled_at' => now(),
            ])->save();

            $this->syncSchedulesAfterRealization($record, CardReconciliationStatus::Reconciled, $date);
            $count++;
        }

        return $count;
    }

    protected function cardReceivableAccount(Company $company): ?ChartOfAccount
    {
        $account = ChartOfAccount::query()
            ->where('company_id', $company->getKey())
            ->where('code', '1.01.02.003')
            ->first();

        if ($account !== null) {
            return $account;
        }

        ChartOfAccount::ensureDefaultPlan($company);

        return ChartOfAccount::query()
            ->where('company_id', $company->getKey())
            ->where('code', '1.01.02.003')
            ->first();
    }
}
