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

    public function getHeader(): ?View
    {
        $company = Filament::getTenant();

        if (! $company instanceof Company) {
            return null;
        }

        $query = Customer::query()->where('company_id', $company->getKey());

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
