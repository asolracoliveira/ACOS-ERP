<?php

namespace App\Modules\Financeiro\Filament\Resources\FinancialEntryResource\Pages;

use App\Modules\Core\Models\Company;
use App\Modules\Financeiro\Enums\FinancialEntryDirection;
use App\Modules\Financeiro\Enums\FinancialEntryStatus;
use App\Modules\Financeiro\Filament\Resources\FinancialEntryResource;
use App\Modules\Financeiro\Models\FinancialEntry;
use Filament\Facades\Filament;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;

class ListFinancialEntries extends ListRecords
{
    protected static string $resource = FinancialEntryResource::class;

    public string $typeFilter = '';

    public string $statusFilter = '';

    public string $dueFilter = '';

    public string $trashedFilter = '';

    public function updatedTypeFilter(): void
    {
        $this->resetPage();
        $this->deselectAllTableRecords();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
        $this->deselectAllTableRecords();
    }

    public function updatedDueFilter(): void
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
        $this->typeFilter = '';
        $this->statusFilter = '';
        $this->dueFilter = '';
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

        $this->applyFinancialEntryColumnOrder($names);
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

        $this->applyFinancialEntryColumnOrder(array_map(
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

        $summaryQuery = FinancialEntry::query()->where('company_id', $company->getKey());
        $this->applyFinancialFilters($summaryQuery, includeStatus: false);
        $this->applyFinancialSearch($summaryQuery, trim((string) $this->tableSearch));

        $openStatuses = [
            FinancialEntryStatus::Open->value,
            FinancialEntryStatus::PartiallySettled->value,
        ];

        $total = (clone $summaryQuery)->count();
        $open = (clone $summaryQuery)->whereIn('status', $openStatuses)->count();
        $overdue = (clone $summaryQuery)
            ->whereIn('status', $openStatuses)
            ->whereDate('due_date', '<', today())
            ->count();

        $filters = [
            [
                'id' => 'acos-filter-type',
                'label' => 'Tipo',
                'prop' => 'typeFilter',
                'options' => ['' => 'Todos'] + FinancialEntryDirection::options(),
            ],
            [
                'id' => 'acos-filter-status',
                'label' => 'Status',
                'prop' => 'statusFilter',
                'options' => ['' => 'Todos'] + FinancialEntryStatus::options(),
            ],
            [
                'id' => 'acos-filter-due',
                'label' => 'Vencimento',
                'prop' => 'dueFilter',
                'options' => [
                    '' => 'Todos',
                    'overdue' => 'Vencidas',
                    'today' => 'Vencem hoje',
                    'week' => 'Próximos 7 dias',
                    'month' => 'Este mês',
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

        $activeFilterCount = collect([$this->typeFilter, $this->statusFilter, $this->dueFilter, $this->trashedFilter])
            ->filter(fn (string $value): bool => filled($value))
            ->count();

        return view('filament.resources.cadastros.pages.list-header', [
            'parentLabel' => 'Financeiro',
            'title' => 'Contas a pagar e receber',
            'slug' => 'financial-entries',
            'summaryAria' => 'Resumo de contas a pagar e receber',
            'summaryCards' => [
                ['key' => 'total', 'label' => 'Total', 'value' => $total, 'variant' => ''],
                ['key' => 'open', 'label' => 'Em aberto', 'value' => $open, 'variant' => 'active'],
                ['key' => 'overdue', 'label' => 'Vencidas', 'value' => $overdue, 'variant' => 'danger'],
            ],
            'searchPlaceholder' => 'Buscar por Descrição, Cliente, Fornecedor ou Documento',
            'searchAria' => 'Buscar contas a pagar e receber',
            'createUrl' => FinancialEntryResource::getUrl('create'),
            'createLabel' => 'Nova conta',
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

        $this->applyFinancialFilters($query);
        $this->applyFinancialSearch($query, trim((string) $this->tableSearch));

        return $query;
    }

    protected function applyFinancialFilters(Builder $query, bool $includeStatus = true): Builder
    {
        if ($this->typeFilter !== '') {
            $query->where('type', $this->typeFilter);
        }

        if ($includeStatus && $this->statusFilter !== '') {
            $query->where('status', $this->statusFilter);
        }

        if ($this->dueFilter !== '') {
            $this->applyDueFilter($query);
        }

        if ($this->trashedFilter === 'only') {
            $query->onlyTrashed();
        } elseif ($this->trashedFilter === 'with') {
            $query->withTrashed();
        }

        return $query;
    }

    protected function applyDueFilter(Builder $query): void
    {
        $openStatuses = [
            FinancialEntryStatus::Open->value,
            FinancialEntryStatus::PartiallySettled->value,
        ];

        match ($this->dueFilter) {
            'overdue' => $query->whereIn('status', $openStatuses)->whereDate('due_date', '<', today()),
            'today' => $query->whereIn('status', $openStatuses)->whereDate('due_date', today()),
            'week' => $query->whereIn('status', $openStatuses)->whereBetween('due_date', [
                today()->addDay()->toDateString(),
                today()->addDays(7)->toDateString(),
            ]),
            'month' => $query->whereBetween('due_date', [
                today()->startOfMonth()->toDateString(),
                today()->endOfMonth()->toDateString(),
            ]),
            default => null,
        };
    }

    protected function applyFinancialSearch(Builder $query, string $term): void
    {
        if ($term === '') {
            return;
        }

        $like = "%{$term}%";

        $query->where(function (Builder $query) use ($like): void {
            $query->where('description', 'like', $like)
                ->orWhere('document_number', 'like', $like)
                ->orWhereHas('customer', fn (Builder $customer) => $customer->where('name', 'like', $like))
                ->orWhereHas('supplier', fn (Builder $supplier) => $supplier->where('name', 'like', $like))
                ->orWhereHas('chartAccount', function (Builder $account) use ($like): void {
                    $account->where('name', 'like', $like)
                        ->orWhere('code', 'like', $like);
                });
        });
    }

    /**
     * @param  list<string>  $names
     */
    protected function applyFinancialEntryColumnOrder(array $names): void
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
