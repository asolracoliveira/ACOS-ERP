<?php

namespace App\Modules\Financeiro\Services;

use App\Models\User;
use App\Modules\Financeiro\Enums\FinancialEntryDirection;
use App\Modules\Financeiro\Enums\FinancialEntryStatus;
use App\Modules\Financeiro\Models\FinancialAccount;
use App\Modules\Financeiro\Models\FinancialEntry;
use App\Modules\Financeiro\Models\FinancialSettlement;
use App\Modules\Financeiro\Models\PaymentMethod;
use App\Support\Money;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class FinancialSettlementService
{
    /**
     * Register a partial or total settlement for an entry.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function settle(FinancialEntry $entry, array $data, ?User $user = null): FinancialSettlement
    {
        return DB::transaction(function () use ($entry, $data, $user): FinancialSettlement {
            $locked = FinancialEntry::query()->whereKey($entry->getKey())->lockForUpdate()->firstOrFail();

            if (in_array($locked->status, [FinancialEntryStatus::Settled, FinancialEntryStatus::Cancelled], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Apenas lançamentos em aberto ou com baixa parcial podem receber baixa.',
                ]);
            }

            $amountCents = (int) ($data['amount_cents'] ?? 0);

            if ($amountCents <= 0) {
                throw ValidationException::withMessages([
                    'amount_cents' => 'O valor da baixa deve ser maior que zero.',
                ]);
            }

            $remainingCents = $locked->remainingAmountCents();

            if ($amountCents > $remainingCents) {
                throw ValidationException::withMessages([
                    'amount_cents' => sprintf(
                        'O valor da baixa excede o saldo em aberto de R$ %s.',
                        Money::formatCents($remainingCents),
                    ),
                ]);
            }

            $paymentMethod = PaymentMethod::query()
                ->where('company_id', $locked->company_id)
                ->where('is_active', true)
                ->find($data['payment_method_id'] ?? null);

            if (! $paymentMethod) {
                throw ValidationException::withMessages([
                    'payment_method_id' => 'Selecione um meio de pagamento ativo desta empresa.',
                ]);
            }

            if (! $paymentMethod->isAvailableFor($locked->type)) {
                throw ValidationException::withMessages([
                    'payment_method_id' => $locked->type === FinancialEntryDirection::Payable
                        ? 'Selecione um meio de pagamento disponível para pagamentos.'
                        : 'Selecione um meio de pagamento disponível para recebimentos.',
                ]);
            }

            $financialAccount = FinancialAccount::query()
                ->where('company_id', $locked->company_id)
                ->where('is_active', true)
                ->find($data['financial_account_id'] ?? null);

            if (! $financialAccount) {
                throw ValidationException::withMessages([
                    'financial_account_id' => 'Selecione uma conta financeira ativa desta empresa.',
                ]);
            }

            $interestCents = $this->nonNegativeCents($data['interest_cents'] ?? 0, 'interest_cents', 'Os juros');
            $penaltyCents = $this->nonNegativeCents($data['penalty_cents'] ?? 0, 'penalty_cents', 'A multa');
            $discountCents = $this->nonNegativeCents($data['discount_cents'] ?? 0, 'discount_cents', 'O desconto');

            $settlementDate = filled($data['settlement_date'] ?? null)
                ? $this->parseDate($data['settlement_date'], 'settlement_date')
                : CarbonImmutable::today();

            $actorId = $user?->getKey() ?? auth()->id();

            $settlement = FinancialSettlement::create([
                'company_id' => $locked->company_id,
                'financial_entry_id' => $locked->getKey(),
                'settlement_date' => $settlementDate->toDateString(),
                'amount_cents' => $amountCents,
                'payment_method_id' => $paymentMethod->getKey(),
                'financial_account_id' => $financialAccount->getKey(),
                'interest_cents' => $interestCents,
                'penalty_cents' => $penaltyCents,
                'discount_cents' => $discountCents,
                'notes' => filled($data['notes'] ?? null) ? trim((string) $data['notes']) : null,
                'created_by' => $actorId,
            ]);

            $settledAmountCents = $locked->settled_amount_cents + $amountCents;
            $status = $settledAmountCents >= $locked->original_amount_cents
                ? FinancialEntryStatus::Settled
                : FinancialEntryStatus::PartiallySettled;

            $locked->update([
                'settled_amount_cents' => $settledAmountCents,
                'status' => $status->value,
                'updated_by' => $actorId,
            ]);

            return $settlement;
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
