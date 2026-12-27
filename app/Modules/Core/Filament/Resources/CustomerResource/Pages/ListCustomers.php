<?php

namespace App\Modules\Core\Filament\Resources\CustomerResource\Pages;

use App\Modules\Core\Filament\Resources\CustomerResource;
use App\Modules\Core\Models\Company;
use App\Modules\Core\Models\Customer;
use Filament\Facades\Filament;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;

class ListCustomers extends ListRecords
{
    protected static string $resource = CustomerResource::class;

    public string $typeFilter = '';

    public string $statusFilter = '';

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

    public function resetCustomerFilters(): void
    {
        $this->typeFilter = '';
        $this->statusFilter = '';
        $this->cityFilter = '';
        $this->districtFilter = '';
        $this->trashedFilter = '';
        $this->resetPage();
        $this->deselectAllTableRecords();
    }

    public function toggleCustomerColumn(string $name): void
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

    public function reorderCustomerColumns(array $ids): void
    {
        $names = [];

        foreach ($ids as $id) {
            if (! is_string($id) || trim($id) === '') {
                continue;
            }

            $names[] = str_contains($id, '::') ? explode('::', $id, 2)[1] : $id;
        }

        $this->applyCustomerColumnOrder($names);
    }

    public function moveCustomerColumn(string $name, string $direction): void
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

        $this->applyCustomerColumnOrder(array_map(
            fn (array $column): string => (string) ($column['name'] ?? ''),
            $columns,
        ));
    }

    public function resetCustomerColumns(): void
    {
        $this->resetTableColumnManager();
    }

    public function getHeader(): ?View
    {
        $company = Filament::getTenant();

        if (! $company instanceof Company) {
            return null;
        }

        $summaryQuery = Customer::query()->where('company_id', $company->getKey());
        $this->applyCustomerFilters($summaryQuery, includeStatus: false);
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

        $cityOptions = Customer::withTrashed()
            ->where('company_id', $company->getKey())
            ->whereNotNull('address_city')
            ->where('address_city', '!=', '')
            ->orderBy('address_city')
            ->orderBy('address_state')
            ->get(['address_city', 'address_state'])
            ->unique(fn (Customer $customer): string => $customer->address_city.'|'.($customer->address_state ?? ''))
            ->mapWithKeys(function (Customer $customer): array {
                $city = (string) $customer->address_city;
                $state = (string) ($customer->address_state ?? '');

                return [$city.'|'.$state => $city.($state !== '' ? '-'.$state : '')];
            })
            ->all();

        $districtOptions = Customer::withTrashed()
            ->where('company_id', $company->getKey())
            ->whereNotNull('address_district')
            ->where('address_district', '!=', '')
            ->orderBy('address_district')
            ->distinct()
            ->pluck('address_district')
            ->mapWithKeys(fn (?string $district): array => [(string) $district => (string) $district])
            ->all();

        return view('filament.resources.customers.pages.list-customers-header', [
            'total' => (clone $summaryQuery)->count(),
            'active' => (clone $summaryQuery)->where('is_active', true)->count(),
            'inactive' => (clone $summaryQuery)->where('is_active', false)->count(),
            'createUrl' => CustomerResource::getUrl('create'),
            'tableSearch' => (string) $this->tableSearch,
            'typeFilter' => $this->typeFilter,
            'statusFilter' => $this->statusFilter,
            'cityFilter' => $this->cityFilter,
            'districtFilter' => $this->districtFilter,
            'cityOptions' => $cityOptions,
            'districtOptions' => $districtOptions,
            'trashedFilter' => $this->trashedFilter,
            'activeFilterCount' => collect([$this->typeFilter, $this->statusFilter, $this->cityFilter, $this->districtFilter, $this->trashedFilter])
                ->filter(fn (string $value): bool => filled($value))
                ->count(),
            'columnConfig' => $columnConfig,
        ]);
    }

    /**
     * @param  list<string>  $names
     */
    protected function applyCustomerColumnOrder(array $names): void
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

    protected function getTableQuery(): Builder|Relation|null
    {
        $query = parent::getTableQuery();

        if (! $query instanceof Builder) {
            return $query;
        }

        return $this->applyCustomerFilters($query);
    }

    protected function applyCustomerFilters(Builder $query, bool $includeStatus = true): Builder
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
}
