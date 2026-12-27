<?php

namespace App\Modules\Financeiro\Services;

use App\Modules\Core\Models\Company;
use App\Modules\Financeiro\Enums\FinancialEntryDirection;
use App\Modules\Financeiro\Enums\FinancialEntryStatus;
use App\Modules\Financeiro\Models\FinancialEntry;
use App\Modules\Financeiro\Models\FinancialSettlement;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class FinancialReportService
{
    /**
     * Consolidated indicators for the company.
     *
     * @return array{
     *     receivable_open_cents: int,
     *     payable_open_cents: int,
     *     projected_balance_cents: int,
     *     overdue_receivable_cents: int,
     *     overdue_payable_cents: int,
     *     overdue_count: int,
     *     open_count: int,
     *     received_period_cents: int,
     *     paid_period_cents: int,
     *     net_period_cents: int
     * }
     */
    public function summary(Company $company, CarbonImmutable $start, CarbonImmutable $end): array
    {
        $openStatuses = [
            FinancialEntryStatus::Open->value,
            FinancialEntryStatus::PartiallySettled->value,
        ];

        $base = FinancialEntry::query()->where('company_id', $company->getKey());

        $open = (clone $base)
            ->whereIn('status', $openStatuses)
            ->selectRaw("
                COALESCE(SUM(CASE WHEN type = 'receivable' THEN original_amount_cents - settled_amount_cents ELSE 0 END), 0) AS receivable_open,
                COALESCE(SUM(CASE WHEN type = 'payable' THEN original_amount_cents - settled_amount_cents ELSE 0 END), 0) AS payable_open
            ")
            ->first();

        $overdue = (clone $base)
            ->whereIn('status', $openStatuses)
            ->whereDate('due_date', '<', today())
            ->selectRaw("
                COALESCE(SUM(CASE WHEN type = 'receivable' THEN original_amount_cents - settled_amount_cents ELSE 0 END), 0) AS overdue_receivable,
                COALESCE(SUM(CASE WHEN type = 'payable' THEN original_amount_cents - settled_amount_cents ELSE 0 END), 0) AS overdue_payable
            ")
            ->first();

        $periodSettlements = FinancialSettlement::query()
            ->join('financial_entries', 'financial_entries.id', '=', 'financial_settlements.financial_entry_id')
            ->where('financial_settlements.company_id', $company->getKey())
            ->whereBetween('financial_settlements.settlement_date', [
                $start->toDateString(),
                $end->toDateString(),
            ])
            ->selectRaw("
                COALESCE(SUM(CASE WHEN financial_entries.type = 'receivable' THEN financial_settlements.amount_cents ELSE 0 END), 0) AS received,
                COALESCE(SUM(CASE WHEN financial_entries.type = 'payable' THEN financial_settlements.amount_cents ELSE 0 END), 0) AS paid
            ")
            ->first();

        $openCount = (clone $base)->whereIn('status', $openStatuses)->count();
        $overdueCount = (clone $base)
            ->whereIn('status', $openStatuses)
            ->whereDate('due_date', '<', today())
            ->count();

        $receivableOpen = (int) ($open->receivable_open ?? 0);
        $payableOpen = (int) ($open->payable_open ?? 0);
        $received = (int) ($periodSettlements->received ?? 0);
        $paid = (int) ($periodSettlements->paid ?? 0);

        return [
            'receivable_open_cents' => $receivableOpen,
            'payable_open_cents' => $payableOpen,
            'projected_balance_cents' => $receivableOpen - $payableOpen,
            'overdue_receivable_cents' => (int) ($overdue->overdue_receivable ?? 0),
            'overdue_payable_cents' => (int) ($overdue->overdue_payable ?? 0),
            'overdue_count' => $overdueCount,
            'open_count' => $openCount,
            'received_period_cents' => $received,
            'paid_period_cents' => $paid,
            'net_period_cents' => $received - $paid,
        ];
    }

    /**
     * Entries due in the period grouped by chart of account.
     *
     * @return Collection<int, FinancialEntry>
     */
    public function byAccount(
        Company $company,
        CarbonImmutable $start,
        CarbonImmutable $end,
        ?string $type = null,
        ?string $status = null,
    ): Collection {
        return FinancialEntry::query()
            ->join('chart_of_accounts', 'chart_of_accounts.id', '=', 'financial_entries.chart_of_account_id')
            ->where('financial_entries.company_id', $company->getKey())
            ->whereBetween('financial_entries.due_date', [$start->toDateString(), $end->toDateString()])
            ->where('financial_entries.status', '!=', FinancialEntryStatus::Cancelled->value)
            ->when($type, fn ($query) => $query->where('financial_entries.type', $type))
            ->when($status, fn ($query) => $query->where('financial_entries.status', $status))
            ->groupBy([
                'chart_of_accounts.id',
                'chart_of_accounts.code',
                'chart_of_accounts.name',
                'chart_of_accounts.type',
            ])
            ->orderBy('chart_of_accounts.type')
            ->orderBy('chart_of_accounts.code')
            ->selectRaw('
                chart_of_accounts.code as account_code,
                chart_of_accounts.name as account_name,
                chart_of_accounts.type as account_type,
                SUM(financial_entries.original_amount_cents) as original_total_cents,
                SUM(financial_entries.settled_amount_cents) as settled_total_cents,
                COUNT(*) as entries_count
            ')
            ->get();
    }

    /**
     * Projected cash flow for open entries due in the period, grouped by month.
     *
     * @return Collection<int, array<string, int|string>>
     */
    public function cashFlow(Company $company, CarbonImmutable $start, CarbonImmutable $end, ?string $type = null): Collection
    {
        $openStatuses = [
            FinancialEntryStatus::Open->value,
            FinancialEntryStatus::PartiallySettled->value,
        ];

        $entries = FinancialEntry::query()
            ->where('company_id', $company->getKey())
            ->whereIn('status', $openStatuses)
            ->whereBetween('due_date', [$start->toDateString(), $end->toDateString()])
            ->when($type, fn ($query) => $query->where('type', $type))
            ->orderBy('due_date')
            ->get();

        return $entries
            ->groupBy(fn (FinancialEntry $entry): string => $entry->due_date->format('Y-m'))
            ->sortKeys()
            ->map(function (Collection $monthEntries, string $month): array {
                $receivable = (int) $monthEntries
                    ->where('type', FinancialEntryDirection::Receivable)
                    ->sum(fn (FinancialEntry $entry): int => $entry->remainingAmountCents());

                $payable = (int) $monthEntries
                    ->where('type', FinancialEntryDirection::Payable)
                    ->sum(fn (FinancialEntry $entry): int => $entry->remainingAmountCents());

                return [
                    'month' => $month,
                    'label' => CarbonImmutable::createFromFormat('Y-m', $month)?->format('m/Y') ?? $month,
                    'receivable_cents' => $receivable,
                    'payable_cents' => $payable,
                    'net_cents' => $receivable - $payable,
                ];
            })
            ->values();
    }

    /**
     * Detailed entries filtered by due date and optional type/status.
     *
     * @return Collection<int, FinancialEntry>
     */
    public function entries(
        Company $company,
        CarbonImmutable $start,
        CarbonImmutable $end,
        ?string $type = null,
        ?string $status = null,
    ): Collection {
        return FinancialEntry::query()
            ->where('company_id', $company->getKey())
            ->whereBetween('due_date', [$start->toDateString(), $end->toDateString()])
            ->when($type, fn ($query) => $query->where('type', $type))
            ->when($status, fn ($query) => $query->where('status', $status))
            ->with(['chartAccount', 'customer', 'supplier'])
            ->orderBy('due_date')
            ->orderBy('created_at')
            ->limit(500)
            ->get();
    }
}
