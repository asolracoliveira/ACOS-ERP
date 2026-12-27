<?php

namespace App\Modules\Financeiro\Services;

use App\Models\User;
use App\Modules\Core\Models\Company;
use App\Modules\Core\Models\Customer;
use App\Modules\Core\Models\Supplier;
use App\Modules\Financeiro\Enums\AccountType;
use App\Modules\Financeiro\Enums\FinancialEntryDirection;
use App\Modules\Financeiro\Enums\FinancialEntryStatus;
use App\Modules\Financeiro\Enums\FinancialEntryType;
use App\Modules\Financeiro\Models\ChartOfAccount;
use App\Modules\Financeiro\Models\FinancialEntry;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;
use ValueError;

class FinancialEntryService
{
    /**
     * Create one or more financial entries in a transaction.
     *
     * One-time entries create a single record. Installments split the original
     * amount across monthly due dates; recurring entries repeat the full amount
     * across monthly due dates. Generated entries share a group UUID.
     *
     * @param  array<string, mixed>  $data
     * @return Collection<int, FinancialEntry>
     *
     * @throws ValidationException
     */
    public function create(Company $company, array $data, ?User $user = null): Collection
    {
        $direction = $this->enumValue(
            FinancialEntryDirection::class,
            $data['type'] ?? null,
            'type',
            'Tipo de lançamento inválido.',
        );

        $entryType = $this->enumValue(
            FinancialEntryType::class,
            $data['entry_type'] ?? FinancialEntryType::OneTime->value,
            'entry_type',
            'Condição de lançamento inválida.',
        );

        $description = trim((string) ($data['description'] ?? ''));

        if ($description === '') {
            throw ValidationException::withMessages([
                'description' => 'Informe a descrição do lançamento.',
            ]);
        }

        if (mb_strlen($description) > 255) {
            throw ValidationException::withMessages([
                'description' => 'A descrição deve ter no máximo 255 caracteres.',
            ]);
        }

        $originalAmountCents = (int) ($data['original_amount_cents'] ?? 0);

        if ($originalAmountCents <= 0) {
            throw ValidationException::withMessages([
                'original_amount_cents' => 'O valor original deve ser maior que zero.',
            ]);
        }

        $discountCents = $this->nonNegativeCents($data['discount_cents'] ?? 0, 'discount_cents', 'O desconto');
        $interestCents = $this->nonNegativeCents($data['interest_cents'] ?? 0, 'interest_cents', 'Os juros');
        $penaltyCents = $this->nonNegativeCents($data['penalty_cents'] ?? 0, 'penalty_cents', 'A multa');

        $totalInstallments = $entryType === FinancialEntryType::OneTime
            ? 1
            : (int) ($data['total_installments'] ?? 0);

        if ($entryType !== FinancialEntryType::OneTime && ($totalInstallments < 2 || $totalInstallments > 120)) {
            throw ValidationException::withMessages([
                'total_installments' => 'Informe entre 2 e 120 parcelas/repetições.',
            ]);
        }

        if ($entryType === FinancialEntryType::Installment && $originalAmountCents < $totalInstallments) {
            throw ValidationException::withMessages([
                'original_amount_cents' => 'O valor original é insuficiente para o número de parcelas informado.',
            ]);
        }

        $chartAccount = ChartOfAccount::query()
            ->where('company_id', $company->getKey())
            ->find($data['chart_of_account_id'] ?? null);

        if (! $chartAccount) {
            throw ValidationException::withMessages([
                'chart_of_account_id' => 'Selecione uma conta do plano de contas desta empresa.',
            ]);
        }

        if (! $chartAccount->is_active) {
            throw ValidationException::withMessages([
                'chart_of_account_id' => 'A conta contábil selecionada está inativa.',
            ]);
        }

        if (! $chartAccount->allows_posting) {
            throw ValidationException::withMessages([
                'chart_of_account_id' => 'A conta contábil selecionada não aceita lançamentos.',
            ]);
        }

        if ($chartAccount->type !== $direction->accountType()) {
            $expectedType = $direction->accountType() === AccountType::Income ? 'receita' : 'despesa';

            throw ValidationException::withMessages([
                'chart_of_account_id' => "A conta selecionada deve ser do tipo {$expectedType}.",
            ]);
        }

        $customerId = $data['customer_id'] ?? null;
        $supplierId = $data['supplier_id'] ?? null;

        if ($direction === FinancialEntryDirection::Receivable) {
            $customerExists = filled($customerId) && Customer::query()
                ->where('company_id', $company->getKey())
                ->whereKey($customerId)
                ->exists();

            if (! $customerExists) {
                throw ValidationException::withMessages([
                    'customer_id' => 'Selecione um cliente válido desta empresa para contas a receber.',
                ]);
            }

            $supplierId = null;
        } else {
            $supplierExists = filled($supplierId) && Supplier::query()
                ->where('company_id', $company->getKey())
                ->whereKey($supplierId)
                ->exists();

            if (! $supplierExists) {
                throw ValidationException::withMessages([
                    'supplier_id' => 'Selecione um fornecedor válido desta empresa para contas a pagar.',
                ]);
            }

            $customerId = null;
        }

        $issueDate = filled($data['issue_date'] ?? null)
            ? $this->parseDate($data['issue_date'], 'issue_date')
            : CarbonImmutable::today();

        $competenceDate = filled($data['competence_date'] ?? null)
            ? $this->parseDate($data['competence_date'], 'competence_date')
            : null;

        if (blank($data['due_date'] ?? null)) {
            throw ValidationException::withMessages([
                'due_date' => 'Informe a data de vencimento.',
            ]);
        }

        $baseDueDate = $this->parseDate($data['due_date'], 'due_date');
        $groupUuid = $entryType === FinancialEntryType::OneTime ? null : (string) Str::uuid7();
        $actorId = $user?->getKey() ?? auth()->id();
        $documentNumber = filled($data['document_number'] ?? null)
            ? trim((string) $data['document_number'])
            : null;
        $notes = filled($data['notes'] ?? null) ? trim((string) $data['notes']) : null;
        $serviceOrderId = filled($data['service_order_id'] ?? null) ? (string) $data['service_order_id'] : null;

        if ($documentNumber !== null && mb_strlen($documentNumber) > 60) {
            throw ValidationException::withMessages([
                'document_number' => 'O número do documento deve ter no máximo 60 caracteres.',
            ]);
        }

        return DB::transaction(function () use (
            $company,
            $direction,
            $entryType,
            $description,
            $chartAccount,
            $customerId,
            $supplierId,
            $serviceOrderId,
            $documentNumber,
            $issueDate,
            $competenceDate,
            $baseDueDate,
            $originalAmountCents,
            $discountCents,
            $interestCents,
            $penaltyCents,
            $groupUuid,
            $totalInstallments,
            $notes,
            $actorId,
        ): Collection {
            $entries = new Collection;

            for ($installment = 1; $installment <= $totalInstallments; $installment++) {
                $amount = $entryType === FinancialEntryType::Installment
                    ? intdiv($originalAmountCents, $totalInstallments)
                        + ($installment <= ($originalAmountCents % $totalInstallments) ? 1 : 0)
                    : $originalAmountCents;

                $dueDate = $baseDueDate->addMonthsNoOverflow($installment - 1);

                $entries->push(FinancialEntry::create([
                    'company_id' => $company->getKey(),
                    'type' => $direction->value,
                    'chart_of_account_id' => $chartAccount->getKey(),
                    'customer_id' => $customerId,
                    'supplier_id' => $supplierId,
                    'service_order_id' => $serviceOrderId,
                    'description' => $description,
                    'document_number' => $documentNumber,
                    'issue_date' => $issueDate->toDateString(),
                    'competence_date' => $competenceDate?->toDateString(),
                    'due_date' => $dueDate->toDateString(),
                    'original_amount_cents' => $amount,
                    'discount_cents' => $discountCents,
                    'interest_cents' => $interestCents,
                    'penalty_cents' => $penaltyCents,
                    'settled_amount_cents' => 0,
                    'status' => FinancialEntryStatus::Open->value,
                    'entry_type' => $entryType->value,
                    'group_uuid' => $groupUuid,
                    'installment_number' => $installment,
                    'total_installments' => $totalInstallments,
                    'notes' => $notes,
                    'created_by' => $actorId,
                    'updated_by' => $actorId,
                ]));
            }

            return $entries;
        });
    }

    /**
     * Cancel an entry that has no settlements, preserving its history.
     *
     * @throws ValidationException
     */
    public function cancel(FinancialEntry $entry, ?User $user = null): FinancialEntry
    {
        return DB::transaction(function () use ($entry, $user): FinancialEntry {
            $locked = FinancialEntry::query()->whereKey($entry->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->status === FinancialEntryStatus::Cancelled) {
                return $locked;
            }

            if ($locked->settled_amount_cents > 0 || $locked->settlements()->exists()) {
                throw ValidationException::withMessages([
                    'status' => 'Lançamento com baixa não pode ser cancelado; registre um estorno.',
                ]);
            }

            $locked->update([
                'status' => FinancialEntryStatus::Cancelled->value,
                'updated_by' => $user?->getKey() ?? auth()->id(),
            ]);

            return $locked->refresh();
        });
    }

    protected function nonNegativeCents(mixed $value, string $field, string $label): int
    {
        $cents = (int) ($value ?? 0);

        if ($cents < 0) {
            throw ValidationException::withMessages([
                $field => "{$label} não pode ser negativo.",
            ]);
        }

        return $cents;
    }

    /**
     * @template TEnum of \BackedEnum
     *
     * @param  class-string<TEnum>  $enumClass
     * @return TEnum
     */
    protected function enumValue(string $enumClass, mixed $value, string $field, string $message): object
    {
        if ($value instanceof $enumClass) {
            return $value;
        }

        try {
            return $enumClass::from((string) $value);
        } catch (ValueError) {
            throw ValidationException::withMessages([$field => $message]);
        }
    }

    protected function parseDate(mixed $value, string $field): CarbonImmutable
    {
        try {
            if ($value instanceof DateTimeInterface) {
                return CarbonImmutable::parse($value->format('Y-m-d'));
            }

            return CarbonImmutable::parse((string) $value);
        } catch (Throwable) {
            throw ValidationException::withMessages([$field => 'Informe uma data válida.']);
        }
    }
}
