<?php

namespace App\Modules\Core\Filament\Concerns;

use App\Modules\Core\Enums\PersonType;
use App\Modules\Core\Enums\SupplyType;
use App\Modules\Core\Models\Company;
use Filament\Facades\Filament;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Str;

trait HasCadastroListHeader
{
    public string $typeFilter = '';

    public string $statusFilter = '';

    public string $supplyTypeFilter = '';

    public string $positionFilter = '';

    public string $departmentFilter = '';

    public string $cityFilter = '';

    public string $districtFilter = '';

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

    public function updatedSupplyTypeFilter(): void
    {
        $this->resetPage();
        $this->deselectAllTableRecords();
    }

    public function updatedPositionFilter(): void
    {
        $this->resetPage();
        $this->deselectAllTableRecords();
    }

    public function updatedDepartmentFilter(): void
    {
        $this->resetPage();
        $this->deselectAllTableRecords();
    }

    public function updatedCityFilter(): void
    {
        $this->resetPage();
        $this->deselectAllTableRecords();
    }

    public function updatedDistrictFilter(): void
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
        $this->supplyTypeFilter = '';
        $this->positionFilter = '';
        $this->departmentFilter = '';
        $this->cityFilter = '';
        $this->districtFilter = '';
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

        $this->applyCadastroColumnOrder($names);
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

        $this->applyCadastroColumnOrder(array_map(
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

        $modelClass = $this->getListModelClass();

        $summaryQuery = $modelClass::query()->where('company_id', $company->getKey());
        $this->applyCadastroFilters($summaryQuery, includeStatus: false);
        $this->applySearchToTableQuery($summaryQuery);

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

        $filters = $this->buildCadastroFilters($company, $modelClass);

        $activeFilterCount = collect($filters)
            ->filter(fn (array $filter): bool => filled($this->{$filter['prop']}))
            ->count();

        return view('filament.resources.cadastros.pages.list-header', [
            'title' => $this->getListTitle(),
            'slug' => $this->getListSlug(),
            'summaryAria' => $this->getSummaryAria(),
            'searchPlaceholder' => $this->getSearchPlaceholder(),
            'searchAria' => $this->getSearchAria(),
            'total' => (clone $summaryQuery)->count(),
            'active' => (clone $summaryQuery)->where('is_active', true)->count(),
            'inactive' => (clone $summaryQuery)->where('is_active', false)->count(),
            'createUrl' => $this->getCreateUrl(),
            'createLabel' => $this->getCreateLabel(),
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

        return $this->applyCadastroFilters($query);
    }

    protected function applyCadastroFilters(Builder $query, bool $includeStatus = true): Builder
    {
        if ($this->typeFilter !== '') {
            $query->where('person_type', $this->typeFilter);
        }

        if ($includeStatus) {
            if ($this->statusFilter === 'active') {
                $query->where('is_active', true);
            } elseif ($this->statusFilter === 'inactive') {
                $query->where('is_active', false);
            }
        }

        if ($this->supplyTypeFilter !== '') {
            $query->where('supply_type', $this->supplyTypeFilter);
        }

        if ($this->positionFilter !== '') {
            $query->where('position', $this->positionFilter);
        }

        if ($this->departmentFilter !== '') {
            $query->where('department', $this->departmentFilter);
        }

        if ($this->cityFilter !== '') {
            [$city, $state] = array_pad(explode('|', $this->cityFilter, 2), 2, '');

            $query->where('address_city', $city);

            if ($state !== '') {
                $query->where('address_state', $state);
            }
        }

        if ($this->districtFilter !== '') {
            $query->where('address_district', $this->districtFilter);
        }

        if ($this->trashedFilter === 'only') {
            $query->onlyTrashed();
        } elseif ($this->trashedFilter === 'with') {
            $query->withTrashed();
        }

        return $query;
    }

    /**
     * @param  class-string<Model>  $modelClass
     * @return list<array{id: string, label: string, prop: string, options: array<string, string>}>
     */
    protected function buildCadastroFilters(Company $company, string $modelClass): array
    {
        $filters = [];

        foreach ($this->getEnabledFilters() as $key) {
            $filters[] = match ($key) {
                'type' => [
                    'id' => 'acos-filter-type',
                    'label' => 'Tipo',
                    'prop' => 'typeFilter',
                    'options' => [
                        '' => 'Todos',
                        PersonType::Individual->value => 'Pessoa física (PF)',
                        PersonType::LegalEntity->value => 'Pessoa jurídica (PJ)',
                    ],
                ],
                'status' => [
                    'id' => 'acos-filter-status',
                    'label' => 'Status',
                    'prop' => 'statusFilter',
                    'options' => [
                        '' => 'Todos',
                        'active' => 'Ativos',
                        'inactive' => 'Inativos',
                    ],
                ],
                'supply' => [
                    'id' => 'acos-filter-supply',
                    'label' => 'Fornecimento',
                    'prop' => 'supplyTypeFilter',
                    'options' => ['' => 'Todos'] + SupplyType::options(),
                ],
                'position' => [
                    'id' => 'acos-filter-position',
                    'label' => 'Cargo',
                    'prop' => 'positionFilter',
                    'options' => ['' => 'Todos'] + $this->distinctColumnOptions($company, $modelClass, 'position'),
                ],
                'department' => [
                    'id' => 'acos-filter-department',
                    'label' => 'Setor',
                    'prop' => 'departmentFilter',
                    'options' => ['' => 'Todos'] + $this->distinctColumnOptions($company, $modelClass, 'department'),
                ],
                'city' => [
                    'id' => 'acos-filter-city',
                    'label' => 'Município-UF',
                    'prop' => 'cityFilter',
                    'options' => ['' => 'Todos'] + $this->cityOptions($company, $modelClass),
                ],
                'district' => [
                    'id' => 'acos-filter-district',
                    'label' => 'Bairro',
                    'prop' => 'districtFilter',
                    'options' => ['' => 'Todos'] + $this->distinctColumnOptions($company, $modelClass, 'address_district'),
                ],
                'trashed' => [
                    'id' => 'acos-filter-trashed',
                    'label' => 'Registros',
                    'prop' => 'trashedFilter',
                    'options' => [
                        '' => 'Não excluídos',
                        'with' => 'Incluir excluídos',
                        'only' => 'Somente excluídos',
                    ],
                ],
            };
        }

        return $filters;
    }

    /**
     * @param  class-string<Model>  $modelClass
     * @return array<string, string>
     */
    protected function distinctColumnOptions(Company $company, string $modelClass, string $column): array
    {
        return $modelClass::withTrashed()
            ->where('company_id', $company->getKey())
            ->whereNotNull($column)
            ->where($column, '!=', '')
            ->orderBy($column)
            ->distinct()
            ->pluck($column)
            ->mapWithKeys(fn (?string $value): array => [(string) $value => (string) $value])
            ->all();
    }

    /**
     * @param  class-string<Model>  $modelClass
     * @return array<string, string>
     */
    protected function cityOptions(Company $company, string $modelClass): array
    {
        return $modelClass::withTrashed()
            ->where('company_id', $company->getKey())
            ->whereNotNull('address_city')
            ->where('address_city', '!=', '')
            ->orderBy('address_city')
            ->orderBy('address_state')
            ->get(['address_city', 'address_state'])
            ->unique(fn (Model $record): string => $record->getAttribute('address_city').'|'.($record->getAttribute('address_state') ?? ''))
            ->mapWithKeys(function (Model $record): array {
                $city = (string) $record->getAttribute('address_city');
                $state = (string) ($record->getAttribute('address_state') ?? '');

                return [$city.'|'.$state => $city.($state !== '' ? '-'.$state : '')];
            })
            ->all();
    }

    /**
     * @param  list<string>  $names
     */
    protected function applyCadastroColumnOrder(array $names): void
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

    protected function getSummaryAria(): string
    {
        return 'Resumo de '.Str::lower($this->getListTitle());
    }

    protected function getCreateUrl(): string
    {
        return static::getResource()::getUrl('create');
    }

    /**
     * @return array<string>
     */
    abstract protected function getEnabledFilters(): array;

    /**
     * @return class-string<Model>
     */
    abstract protected function getListModelClass(): string;

    abstract protected function getListTitle(): string;

    abstract protected function getListSlug(): string;

    abstract protected function getSearchPlaceholder(): string;

    abstract protected function getSearchAria(): string;

    abstract protected function getCreateLabel(): string;
}
