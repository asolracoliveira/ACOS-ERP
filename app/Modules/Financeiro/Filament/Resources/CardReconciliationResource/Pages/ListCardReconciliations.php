<?php

namespace App\Modules\Financeiro\Filament\Resources\CardReconciliationResource\Pages;

use App\Modules\Core\Models\Company;
use App\Modules\Financeiro\Enums\CardPaymentMethod;
use App\Modules\Financeiro\Enums\CardReconciliationStatus;
use App\Modules\Financeiro\Filament\Resources\CardReconciliationResource;
use App\Modules\Financeiro\Models\Acquirer;
use App\Modules\Financeiro\Models\CardBrand;
use App\Modules\Financeiro\Models\CardReconciliation;
use App\Modules\Financeiro\Services\CardReconciliationService;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Filament\Facades\Filament;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;

class ListCardReconciliations extends ListRecords
{
    protected static string $resource = CardReconciliationResource::class;

    public function mount(): void
    {
        parent::mount();

        $company = Filament::getTenant();

        if ($company instanceof Company) {
            app(CardReconciliationService::class)->promoteDueSettlements($company);
        }
    }

    public string $acquirerFilter = '';

    public string $brandFilter = '';

    public string $statusFilter = '';

    public string $methodFilter = '';

    public string $periodFilter = '';

    public string $trashedFilter = '';

    public function updatedAcquirerFilter(): void
    {
        $this->resetPage();
        $this->deselectAllTableRecords();
    }

    public function updatedBrandFilter(): void
    {
        $this->resetPage();
        $this->deselectAllTableRecords();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
        $this->deselectAllTableRecords();
    }

    public function updatedMethodFilter(): void
    {
        $this->resetPage();
        $this->deselectAllTableRecords();
    }

    public function updatedPeriodFilter(): void
    {
        $this->resetPage();
        $this->deselectAllTableRecords();
    }

    public function updatedTrashedFilter(): void
    {
        $this->resetPage();
        $this->deselectAllTableRecords();
    }

    public function resetCadastroFilters(): void
    {
        $this->acquirerFilter = '';
        $this->brandFilter = '';
        $this->statusFilter = '';
        $this->methodFilter = '';
        $this->periodFilter = '';
        $this->trashedFilter = '';
        $this->resetPage();
        $this->deselectAllTableRecords();
    }

    public function toggleCadastroColumn(string $name): void
    {
        foreach ($this->tableColumns as $index => $column) {
            if (
                ($column['type'] ?? null) === 'column'
                && ($column['name'] ?? null) === $name
                && ($column['isToggleable'] ?? false)
            ) {
                $this->tableColumns[$index]['isToggled'] = ! ($column['isToggled'] ?? false);

                break;
            }
        }

        $this->applyTableColumnManager();
    }

    /**
     * @param  array<int, string>  $ids
     */
    public function reorderCadastroColumns(array $ids): void
    {
        $names = [];

        foreach ($ids as $id) {
            if (! is_string($id) || trim($id) === '') {
                continue;
            }

            $names[] = str_contains($id, '::') ? explode('::', $id, 2)[1] : $id;
        }

        $this->applyCardReconciliationColumnOrder($names);
    }

    public function moveCadastroColumn(string $name, string $direction): void
    {
        $columns = $this->tableColumns;

        $index = collect($columns)->search(
            fn (array $column): bool => ($column['type'] ?? null) === 'column'
                && ($column['name'] ?? null) === $name,
        );

        if ($index === false) {
            return;
        }

        $target = $direction === 'up' ? $index - 1 : $index + 1;

        if ($target < 0 || $target >= count($columns)) {
            return;
        }

        [$columns[$index], $columns[$target]] = [$columns[$target], $columns[$index]];

        $this->applyCardReconciliationColumnOrder(array_map(
            fn (array $column): string => (string) ($column['name'] ?? ''),
            $columns,
        ));
    }

    public function resetCadastroColumns(): void
    {
        $this->resetTableColumnManager();
    }

    public function getHeader(): ?View
    {
        $company = Filament::getTenant();

        if (! $company instanceof Company) {
            return null;
        }

        $columnConfig = collect($this->tableColumns)
            ->filter(fn (array $column): bool => ($column['type'] ?? null) === 'column'
                && filled($column['label'] ?? null)
                && ! ($column['isHidden'] ?? false))
            ->map(fn (array $column): array => [
                'name' => (string) $column['name'],
                'label' => (string) $column['label'],
                'isToggled' => (bool) ($column['isToggled'] ?? false),
                'isToggleable' => (bool) ($column['isToggleable'] ?? false),
            ])
            ->values()
            ->all();

        $summaryQuery = CardReconciliation::query()->where('company_id', $company->getKey());
        $this->applyCardReconciliationFilters($summaryQuery);
        $this->applyCardReconciliationSearch($summaryQuery, trim((string) $this->tableSearch));

        $totalCents = (int) (clone $summaryQuery)->sum('gross_amount_cents');
        $feeCents = (int) (clone $summaryQuery)->sum('fee_amount_cents');
        $netCents = (int) (clone $summaryQuery)->sum('net_amount_cents');

        $filters = [
            [
                'id' => 'acos-filter-acquirer',
                'label' => 'Adquirente',
                'prop' => 'acquirerFilter',
                'options' => ['' => 'Todos'] + Acquirer::withTrashed()->orderBy('name')->pluck('name', 'id')->all(),
            ],
            [
                'id' => 'acos-filter-brand',
                'label' => 'Bandeira',
                'prop' => 'brandFilter',
                'options' => ['' => 'Todas'] + CardBrand::withTrashed()
                    ->orderBy('code')
                    ->orderBy('name')
                    ->get()
                    ->mapWithKeys(fn (CardBrand $brand): array => [$brand->getKey() => $brand->displayLabel()])
                    ->all(),
            ],
            [
                'id' => 'acos-filter-status',
                'label' => 'Status',
                'prop' => 'statusFilter',
                'options' => ['' => 'Todos'] + CardReconciliationStatus::options(),
            ],
            [
                'id' => 'acos-filter-method',
                'label' => 'Forma de recebimento',
                'prop' => 'methodFilter',
                'options' => ['' => 'Todas'] + CardPaymentMethod::options(),
            ],
            [
                'id' => 'acos-filter-period',
                'label' => 'Vencimento',
                'prop' => 'periodFilter',
                'options' => [
                    '' => 'Todos',
                    'this_month' => 'Este mês',
                    'last_month' => 'Mês passado',
                    'next_30' => 'Próximos 30 dias',
                    'last_30' => 'Últimos 30 dias',
                ],
            ],
            [
                'id' => 'acos-filter-trashed',
                'label' => 'Registros',
                'prop' => 'trashedFilter',
                'options' => [
                    '' => 'Não excluídos',
                    'with' => 'Incluir excluídos',
                    'only' => 'Somente excluídos',
                ],
            ],
        ];

        $activeFilterCount = collect([
            $this->acquirerFilter,
            $this->brandFilter,
            $this->statusFilter,
            $this->methodFilter,
            $this->periodFilter,
            $this->trashedFilter,
        ])
            ->filter(fn (string $value): bool => filled($value))
            ->count();

        return view('filament.resources.cadastros.pages.list-header', [
            'parentLabel' => 'Financeiro',
            'title' => 'Conciliação de cartões',
            'slug' => 'card-reconciliations',
            'summaryAria' => 'Resumo da conciliação de cartões',
            'summaryCards' => [
                ['key' => 'total', 'label' => 'Total de contas', 'value' => (clone $summaryQuery)->count(), 'variant' => ''],
                ['key' => 'gross', 'label' => 'Total bruto', 'value' => 'R$ '.Money::formatCents($totalCents), 'variant' => ''],
                ['key' => 'fees', 'label' => 'Total em taxas', 'value' => 'R$ '.Money::formatCents($feeCents), 'variant' => 'danger'],
                ['key' => 'net', 'label' => 'Total líquido', 'value' => 'R$ '.Money::formatCents($netCents), 'variant' => 'active'],
            ],
            'searchPlaceholder' => 'Buscar por Venda, Adquirente, Bandeira, NSU ou Observação',
            'searchAria' => 'Buscar conciliação de cartões',
            'createUrl' => CardReconciliationResource::getUrl('create'),
            'createLabel' => 'Novo lançamento',
            'tableSearch' => (string) $this->tableSearch,
            'filters' => $filters,
            'activeFilterCount' => $activeFilterCount,
            'columnConfig' => $columnConfig,
        ]);
    }

    protected function getTableQuery(): Builder|Relation|null
    {
        $query = parent::getTableQuery();

        if (! $query instanceof Builder) {
            return $query;
        }

        $this->applyCardReconciliationFilters($query);
        $this->applyCardReconciliationSearch($query, trim((string) $this->tableSearch));

        return $query;
    }

    protected function applyCardReconciliationFilters(Builder $query): Builder
    {
        if ($this->acquirerFilter !== '') {
            $query->where('acquirer_id', $this->acquirerFilter);
        }

        if ($this->brandFilter !== '') {
            $query->where('card_brand_id', $this->brandFilter);
        }

        if ($this->statusFilter !== '') {
            $query->where('status', $this->statusFilter);
        }

        if ($this->methodFilter !== '') {
            $query->where('payment_method', $this->methodFilter);
        }

        $this->applyPeriodFilter($query);

        if ($this->trashedFilter === 'only') {
            $query->onlyTrashed();
        } elseif ($this->trashedFilter === 'with') {
            $query->withTrashed();
        }

        return $query;
    }

    protected function applyPeriodFilter(Builder $query): void
    {
        $today = CarbonImmutable::today();

        if ($this->periodFilter === 'this_month') {
            $query->whereBetween('due_date', [
                $today->startOfMonth()->toDateString(),
                $today->endOfMonth()->toDateString(),
            ]);
        } elseif ($this->periodFilter === 'last_month') {
            $start = $today->subMonthNoOverflow()->startOfMonth();

            $query->whereBetween('due_date', [
                $start->toDateString(),
                $start->endOfMonth()->toDateString(),
            ]);
        } elseif ($this->periodFilter === 'next_30') {
            $query->whereBetween('due_date', [
                $today->toDateString(),
                $today->addDays(30)->toDateString(),
            ]);
        } elseif ($this->periodFilter === 'last_30') {
            $query->whereBetween('due_date', [
                $today->subDays(30)->toDateString(),
                $today->toDateString(),
            ]);
        }
    }

    protected function applyCardReconciliationSearch(Builder $query, string $term): void
    {
        if ($term === '') {
            return;
        }

        $like = "%{$term}%";

        $query->where(function (Builder $query) use ($like): void {
            $query->where('sale_number', 'like', $like)
                ->orWhere('notes', 'like', $like)
                ->orWhere('external_reference', 'like', $like)
                ->orWhere('acquirer_nsu', 'like', $like)
                ->orWhereHas('acquirer', fn (Builder $acquirer) => $acquirer->withTrashed()->where('name', 'like', $like))
                ->orWhereHas('cardBrand', fn (Builder $brand) => $brand->withTrashed()->where(function (Builder $brand) use ($like): void {
                    $brand->where('name', 'like', $like)->orWhere('code', 'like', $like);
                }));
        });
    }

    /**
     * @param  list<string>  $names
     */
    protected function applyCardReconciliationColumnOrder(array $names): void
    {
        $columnsByKey = [];

        foreach ($this->tableColumns as $column) {
            $type = (string) ($column['type'] ?? 'column');
            $name = (string) ($column['name'] ?? '');

            if ($name !== '') {
                $columnsByKey[$type.'::'.$name] = $column;
            }
        }

        $ordered = [];

        foreach ($names as $name) {
            $key = 'column::'.$name;

            if (isset($columnsByKey[$key])) {
                $ordered[] = $columnsByKey[$key];
                unset($columnsByKey[$key]);
            }
        }

        foreach ($columnsByKey as $column) {
            $ordered[] = $column;
        }

        $this->tableColumns = array_values($ordered);
        $this->applyTableColumnManager($this->tableColumns, wasReordered: true);
    }
}
