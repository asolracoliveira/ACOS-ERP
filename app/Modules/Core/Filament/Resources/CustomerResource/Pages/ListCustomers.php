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

    public function updatedTrashedFilter(): void
    {
        $this->resetPage();
        $this->deselectAllTableRecords();
    }

    public function resetCustomerFilters(): void
    {
        $this->typeFilter = '';
        $this->statusFilter = '';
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

        $query = Customer::query()->where('company_id', $company->getKey());

        $toggleableColumns = collect($this->tableColumns)
            ->filter(fn (array $column): bool => ($column['type'] ?? null) === 'column'
                && ($column['isToggleable'] ?? false)
                && ! ($column['isHidden'] ?? false))
            ->map(fn (array $column): array => [
                'name' => (string) $column['name'],
                'label' => (string) $column['label'],
                'isToggled' => (bool) ($column['isToggled'] ?? false),
            ])
            ->values()
            ->all();

        return view('filament.resources.customers.pages.list-customers-header', [
            'total' => (clone $query)->count(),
            'active' => (clone $query)->where('is_active', true)->count(),
            'inactive' => (clone $query)->where('is_active', false)->count(),
            'createUrl' => CustomerResource::getUrl('create'),
            'tableSearch' => (string) $this->tableSearch,
            'typeFilter' => $this->typeFilter,
            'statusFilter' => $this->statusFilter,
            'trashedFilter' => $this->trashedFilter,
            'activeFilterCount' => collect([$this->typeFilter, $this->statusFilter, $this->trashedFilter])
                ->filter(fn (string $value): bool => filled($value))
                ->count(),
            'toggleableColumns' => $toggleableColumns,
        ]);
    }

    protected function getTableQuery(): Builder|Relation|null
    {
        $query = parent::getTableQuery();

        if (! $query instanceof Builder) {
            return $query;
        }

        if ($this->typeFilter !== '') {
            $query->where('person_type', $this->typeFilter);
        }

        if ($this->statusFilter === 'active') {
            $query->where('is_active', true);
        } elseif ($this->statusFilter === 'inactive') {
            $query->where('is_active', false);
        }

        if ($this->trashedFilter === 'only') {
            $query->onlyTrashed();
        } elseif ($this->trashedFilter === 'with') {
            $query->withTrashed();
        }

        return $query;
    }
}
