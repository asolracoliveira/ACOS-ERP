<?php

namespace App\Modules\Financeiro\Services;

use App\Models\User;
use App\Modules\Financeiro\Enums\CardReconciliationStatus;
use App\Modules\Financeiro\Models\CardReconciliation;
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
}
