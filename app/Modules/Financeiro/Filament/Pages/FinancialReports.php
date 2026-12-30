<?php

namespace App\Modules\Financeiro\Filament\Pages;

use App\Modules\Core\Models\Company;
use App\Modules\Financeiro\Enums\FinancialEntryDirection;
use App\Modules\Financeiro\Enums\FinancialEntryStatus;
use App\Modules\Financeiro\Models\FinancialEntry;
use App\Modules\Financeiro\Services\FinancialReportService;
use Carbon\CarbonImmutable;
use Filament\Facades\Filament;
use Filament\Pages\Page;
use Throwable;

class FinancialReports extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-chart-bar';

    protected static string|\UnitEnum|null $navigationGroup = 'Financeiro';

    protected static ?int $navigationSort = 10;

    protected static ?string $navigationLabel = 'Relatórios financeiros';

    protected static ?string $title = 'Relatórios financeiros';

    protected static ?string $slug = 'financial-reports';

    protected string $view = 'filament.pages.financial-reports';

    public string $startDate = '';

    public string $endDate = '';

    public string $typeFilter = '';

    public string $statusFilter = '';

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user !== null && $user->can('viewAny', FinancialEntry::class);
    }

    public function mount(): void
    {
        $this->resetFilters();
    }

    public function resetFilters(): void
    {
        $this->startDate = today()->startOfMonth()->toDateString();
        $this->endDate = today()->endOfMonth()->toDateString();
        $this->typeFilter = '';
        $this->statusFilter = '';
    }

    protected function getViewData(): array
    {
        $company = Filament::getTenant();

        abort_unless($company instanceof Company, 403);

        [$start, $end] = $this->period();
        $type = in_array($this->typeFilter, [
            FinancialEntryDirection::Payable->value,
            FinancialEntryDirection::Receivable->value,
        ], true) ? $this->typeFilter : null;
        $status = FinancialEntryStatus::tryFrom($this->statusFilter)?->value;

        $service = app(FinancialReportService::class);

        return [
            'summary' => $service->summary($company, $start, $end),
            'byAccount' => $service->byAccount($company, $start, $end, $type, $status),
            'cashFlow' => $service->cashFlow($company, $start, $end, $type),
            'entries' => $service->entries($company, $start, $end, $type, $status),
            'periodLabel' => $start->format('d/m/Y').' a '.$end->format('d/m/Y'),
        ];
    }

    /**
     * Resolve the selected period safely, swapping inverted dates.
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    protected function period(): array
    {
        $start = $this->safeDate($this->startDate) ?? CarbonImmutable::today()->startOfMonth();
        $end = $this->safeDate($this->endDate) ?? CarbonImmutable::today()->endOfMonth();

        if ($start->gt($end)) {
            [$start, $end] = [$end, $start];
        }

        return [$start->startOfDay(), $end->startOfDay()];
    }

    protected function safeDate(string $value): ?CarbonImmutable
    {
        if (trim($value) === '') {
            return null;
        }

        try {
            return CarbonImmutable::parse($value);
        } catch (Throwable) {
            return null;
        }
    }
}
