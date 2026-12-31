<?php

namespace App\Modules\Financeiro\Services;

use App\Models\User;
use App\Modules\Core\Models\Company;
use App\Modules\Financeiro\Enums\FinancialEntryDirection;
use App\Modules\Financeiro\Enums\FinancialEntryStatus;
use App\Modules\Financeiro\Enums\FinancialEntryType;
use App\Modules\Financeiro\Models\ChartOfAccount;
use App\Modules\Financeiro\Models\FinancialEntry;
use App\Modules\Vendas\Models\Sale;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SaleReceivableService
{
    /**
     * Gera títulos no Contas a Receber para vendas confirmadas em Crediário ou Boleto.
     * Cartão é tratado pela Conciliação de cartões; dinheiro/PIX/transferência não geram título.
     *
     * @return array{created: int, skipped: int}
     */
    public function generateForSale(Sale $sale, ?User $user = null): array
    {
        $result = ['created' => 0, 'skipped' => 0];

        $paymentMethod = $sale->paymentMethod()->withTrashed()->first();

        if ($paymentMethod === null || $paymentMethod->isCard() || ! $paymentMethod->generatesReceivable()) {
            return $result;
        }

        $totalCents = max(0, (int) $sale->total_cents);

        if ($totalCents <= 0) {
            return $result;
        }

        return DB::transaction(function () use ($sale, $paymentMethod, $totalCents, $user, &$result): array {
            if (FinancialEntry::query()->where('sale_id', $sale->getKey())->exists()) {
                $result['skipped'] = 1;

                return $result;
            }

            $company = Company::query()->findOrFail($sale->company_id);
            $chartAccount = $this->receivableAccount($company);

            if ($chartAccount === null) {
                return $result;
            }

            $installments = max(1, (int) $sale->installments);
            $baseCents = intdiv($totalCents, $installments);
            $remainderCents = $totalCents % $installments;
            $intervalDays = max(1, (int) ($sale->interval_days ?: 30));
            $issueDate = CarbonImmutable::instance($sale->issue_date)->startOfDay();
            $firstDueDate = $sale->first_due_date
                ? CarbonImmutable::instance($sale->first_due_date)->startOfDay()
                : $issueDate;
            $groupUuid = $installments > 1 ? (string) Str::uuid7() : null;
            $actorId = $user?->getKey() ?? $sale->created_by ?? auth()->id();

            for ($installment = 1; $installment <= $installments; $installment++) {
                $amountCents = $baseCents + ($installment === 1 ? $remainderCents : 0);
                $dueDate = $firstDueDate->addDays($intervalDays * ($installment - 1));
                $installmentLabel = $installments > 1 ? " ({$installment}/{$installments})" : '';
                $description = sprintf(
                    'Venda #%04d · %s · %dx%s',
                    (int) $sale->number,
                    $paymentMethod->name,
                    $installments,
                    $installmentLabel,
                );

                FinancialEntry::create([
                    'company_id' => $sale->company_id,
                    'type' => FinancialEntryDirection::Receivable->value,
                    'chart_of_account_id' => $chartAccount->getKey(),
                    'customer_id' => $sale->customer_id,
                    'service_order_id' => null,
                    'sale_id' => $sale->getKey(),
                    'description' => mb_substr($description, 0, 255),
                    'document_number' => (string) $sale->number,
                    'issue_date' => $issueDate->toDateString(),
                    'competence_date' => $issueDate->toDateString(),
                    'due_date' => $dueDate->toDateString(),
                    'original_amount_cents' => $amountCents,
                    'discount_cents' => 0,
                    'interest_cents' => 0,
                    'penalty_cents' => 0,
                    'settled_amount_cents' => 0,
                    'status' => FinancialEntryStatus::Open->value,
                    'entry_type' => $installments > 1 ? FinancialEntryType::Installment->value : FinancialEntryType::OneTime->value,
                    'group_uuid' => $groupUuid,
                    'installment_number' => $installment,
                    'total_installments' => $installments,
                    'notes' => sprintf(
                        'Origem: Venda #%04d · Forma de pagamento: %s',
                        (int) $sale->number,
                        $paymentMethod->name,
                    ),
                    'created_by' => $actorId,
                    'updated_by' => $actorId,
                ]);
            }

            $result['created'] = $installments;

            return $result;
        });
    }

    protected function receivableAccount(Company $company): ?ChartOfAccount
    {
        $account = ChartOfAccount::query()
            ->where('company_id', $company->getKey())
            ->where('code', '1.01.02.004')
            ->first();

        if ($account !== null) {
            return $account;
        }

        ChartOfAccount::ensureDefaultPlan($company);

        return ChartOfAccount::query()
            ->where('company_id', $company->getKey())
            ->whereIn('code', ['1.01.02.004', '1.01.02.001'])
            ->orderByRaw("CASE WHEN code = '1.01.02.004' THEN 0 ELSE 1 END")
            ->first();
    }
}
