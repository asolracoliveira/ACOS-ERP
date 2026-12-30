<?php

namespace App\Modules\Financeiro\Filament\Resources\AcquirerResource\Pages;

use App\Modules\Core\Models\Company;
use App\Modules\Financeiro\Filament\Resources\AcquirerResource;
use App\Modules\Financeiro\Models\Acquirer;
use Filament\Facades\Filament;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;

class ListAcquirers extends ListRecords
{
    protected static string $resource = AcquirerResource::class;

    public string $statusFilter = '';

    public string $trashedFilter = '';

    public function updatedStatusFilter(): void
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
        $this->statusFilter = '';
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

        $this->applyAcquirerColumnOrder($names);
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

        $this->applyAcquirerColumnOrder(array_map(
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

        $summaryQuery = Acquirer::query()->where('company_id', $company->getKey());
        $this->applyAcquirerFilters($summaryQuery, includeStatus: false);
        $this->applyAcquirerSearch($summaryQuery, trim((string) $this->tableSearch));

        $filters = [
            [
                'id' => 'acos-filter-status',
                'label' => 'Status',
                'prop' => 'statusFilter',
                'options' => [
                    '' => 'Todos',
                    'active' => 'Ativos',
                    'inactive' => 'Inativos',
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

        $activeFilterCount = collect([$this->statusFilter, $this->trashedFilter])
            ->filter(fn (string $value): bool => filled($value))
            ->count();

        return view('filament.resources.cadastros.pages.list-header', [
            'parentLabel' => 'Financeiro',
            'title' => 'Adquirentes',
            'slug' => 'acquirers',
            'summaryAria' => 'Resumo de adquirentes',
            'summaryCards' => [
                ['key' => 'total', 'label' => 'Total', 'value' => (clone $summaryQuery)->count(), 'variant' => ''],
                ['key' => 'active', 'label' => 'Ativos', 'value' => (clone $summaryQuery)->where('is_active', true)->count(), 'variant' => 'active'],
                ['key' => 'inactive', 'label' => 'Inativos', 'value' => (clone $summaryQuery)->where('is_active', false)->count(), 'variant' => 'inactive'],
            ],
            'searchPlaceholder' => 'Buscar por Nome, Código ou Apelido no CSV',
            'searchAria' => 'Buscar adquirentes',
            'createUrl' => AcquirerResource::getUrl('create'),
            'createLabel' => 'Novo adquirente',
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

        $this->applyAcquirerFilters($query);
        $this->applyAcquirerSearch($query, trim((string) $this->tableSearch));

        return $query;
    }

    protected function applyAcquirerFilters(Builder $query, bool $includeStatus = true): Builder
    {
        if ($includeStatus) {
            if ($this->statusFilter === 'active') {
                $query->where('is_active', true);
            } elseif ($this->statusFilter === 'inactive') {
                $query->where('is_active', false);
            }
        }

        if ($this->trashedFilter === 'only') {
            $query->onlyTrashed();
        } elseif ($this->trashedFilter === 'with') {
            $query->withTrashed();
        }

        return $query;
    }

    protected function applyAcquirerSearch(Builder $query, string $term): void
    {
        if ($term === '') {
            return;
        }

        $query->where(function (Builder $query) use ($term): void {
            $query->where('name', 'like', "%{$term}%")
                ->orWhere('code', 'like', "%{$term}%")
                ->orWhere('csv_alias', 'like', "%{$term}%")
                ->orWhereHas('brand', fn (Builder $brand) => $brand->withTrashed()->where('name', 'like', "%{$term}%"));
        });
    }

    /**
     * @param  list<string>  $names
     */
    protected function applyAcquirerColumnOrder(array $names): void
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
