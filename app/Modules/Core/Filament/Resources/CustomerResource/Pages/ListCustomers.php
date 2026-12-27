<?php

namespace App\Modules\Core\Filament\Resources\CustomerResource\Pages;

use App\Modules\Core\Filament\Resources\CustomerResource;
use App\Modules\Core\Models\Company;
use App\Modules\Core\Models\Customer;
use Filament\Facades\Filament;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Contracts\View\View;

class ListCustomers extends ListRecords
{
    protected static string $resource = CustomerResource::class;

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
        ]);
    }
}
