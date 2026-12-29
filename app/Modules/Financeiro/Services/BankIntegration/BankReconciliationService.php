<?php

namespace App\Modules\Financeiro\Services\BankIntegration;

use App\Modules\Financeiro\Enums\BankTransactionStatus;
use App\Modules\Financeiro\Enums\FinancialEntryDirection;
use App\Modules\Financeiro\Models\BankTransaction;
use App\Modules\Financeiro\Models\FinancialSettlement;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class BankReconciliationService
{
    /**
     * @return Collection<int, FinancialSettlement>
     */
    public function suggestions(BankTransaction $transaction): Collection
    {
        $direction = $transaction->isCredit()
            ? FinancialEntryDirection::Receivable->value
            : FinancialEntryDirection::Payable->value;

        $alreadyMatched = BankTransaction::query()
            ->whereNotNull('matched_financial_settlement_id')
            ->when(
                $transaction->exists,
                fn ($query) => $query->whereKeyNot($transaction->getKey()),
            )
            ->pluck('matched_financial_settlement_id')
            ->all();

        return FinancialSettlement::query()
            ->where('company_id', $transaction->company_id)
            ->where('financial_account_id', $transaction->financial_account_id)
            ->where('amount_cents', abs($transaction->amount_cents))
            ->when($alreadyMatched !== [], fn ($query) => $query->whereNotIn('id', $alreadyMatched))
            ->whereHas('financialEntry', fn ($query) => $query->where('type', $direction))
            ->with('financialEntry')
            ->orderByDesc('settlement_date')
            ->limit(25)
            ->get();
    }

    public function reconcile(BankTransaction $transaction, FinancialSettlement $settlement): BankTransaction
    {
        if ($transaction->status === BankTransactionStatus::Reconciled) {
            throw ValidationException::withMessages([
                'transaction' => 'Este lançamento bancário já está conciliado.',
            ]);
        }

        if ($settlement->company_id !== $transaction->company_id) {
            throw ValidationException::withMessages([
                'financial_settlement_id' => 'A baixa selecionada pertence a outra empresa.',
            ]);
        }

        if ($settlement->financial_account_id !== $transaction->financial_account_id) {
            throw ValidationException::withMessages([
                'financial_settlement_id' => 'A baixa selecionada pertence a outra conta financeira.',
            ]);
        }

        if ($settlement->amount_cents !== abs($transaction->amount_cents)) {
            throw ValidationException::withMessages([
                'financial_settlement_id' => 'O valor da baixa não confere com o lançamento bancário.',
            ]);
        }

        $entry = $settlement->financialEntry;
        $expectedDirection = $transaction->isCredit()
            ? FinancialEntryDirection::Receivable
            : FinancialEntryDirection::Payable;

        if ($entry === null || $entry->type !== $expectedDirection) {
            throw ValidationException::withMessages([
                'financial_settlement_id' => 'A direção da baixa não confere com o tipo do lançamento bancário (crédito/débito).',
            ]);
        }

        $alreadyUsed = BankTransaction::query()
            ->where('matched_financial_settlement_id', $settlement->getKey())
            ->when($transaction->exists, fn ($query) => $query->whereKeyNot($transaction->getKey()))
            ->exists();

        if ($alreadyUsed) {
            throw ValidationException::withMessages([
                'financial_settlement_id' => 'Esta baixa já está vinculada a outro lançamento bancário.',
            ]);
        }

        $transaction->update([
            'status' => BankTransactionStatus::Reconciled->value,
            'matched_financial_settlement_id' => $settlement->getKey(),
            'matched_financial_entry_id' => $settlement->financial_entry_id,
            'reconciled_at' => now(),
        ]);

        return $transaction->refresh();
    }

    public function ignore(BankTransaction $transaction): BankTransaction
    {
        $transaction->update([
            'status' => BankTransactionStatus::Ignored->value,
            'matched_financial_settlement_id' => null,
            'matched_financial_entry_id' => null,
            'reconciled_at' => null,
        ]);

        return $transaction->refresh();
    }

    public function reopen(BankTransaction $transaction): BankTransaction
    {
        $transaction->update([
            'status' => BankTransactionStatus::Pending->value,
            'matched_financial_settlement_id' => null,
            'matched_financial_entry_id' => null,
            'reconciled_at' => null,
        ]);

        return $transaction->refresh();
    }

    public function autoMatch(BankTransaction $transaction): ?BankTransaction
    {
        if ($transaction->status === BankTransactionStatus::Reconciled) {
            return $transaction;
        }

        $suggestion = $this->suggestions($transaction)->first();

        if (! $suggestion) {
            return null;
        }

        return $this->reconcile($transaction, $suggestion);
    }
}
