<?php

namespace App\Modules\Vendas\Filament\Resources\SalesOrderResource\Pages;

use App\Modules\Core\Models\Company;
use App\Modules\Financeiro\Models\PaymentMethod;
use App\Modules\Vendas\Enums\SalesOrderStatus;
use App\Modules\Vendas\Filament\Resources\SalesOrderResource;
use Filament\Facades\Filament;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;

class ListSalesOrders extends ListRecords
{
    protected static string $resource = SalesOrderResource::class;

    public string $statusFilter = '';

    public string $paymentMethodFilter = '';

    public string $trashedFilter = '';

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
        $this->deselectAllTableRecords();
    }

    public function updatedPaymentMethodFilter(): void
    {
        $this->resetPage();
        $this->deselectAllTableRecords();
    }

    public function updatedTrashedFilter(): void
    {
        $this->resetPage();
        $this->deselectAllTableRecords();
    }

    public function resetSalesOrderFilters(): void
    {
        $this->statusFilter = '';
        $this->paymentMethodFilter = '';
        $this->trashedFilter = '';
        $this->resetPage();
        $this->deselectAllTableRecords();
    }

    public function toggleOrderColumn(string $name): void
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
    public function reorderOrderColumns(array $ids): void
    {
        $names = [];

        foreach ($ids as $id) {
            if (! is_string($id) || trim($id) === '') {
                continue;
            }

            $names[] = str_contains($id, '::') ? explode('::', $id, 2)[1] : $id;
        }

        $this->applyOrderColumnOrder($names);
    }

    public function moveOrderColumn(string $name, string $direction): void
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

        $this->applyOrderColumnOrder(array_map(
            fn (array $column): string => (string) ($column['name'] ?? ''),
            $columns,
        ));
    }

    public function resetOrderColumns(): void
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

        $paymentOptions = ['' => 'Todas'] + PaymentMethod::query()
            ->where('company_id', $company->getKey())
            ->orderBy('position')
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();

        $filters = [
            [
                'id' => 'acos-filter-status',
                'label' => 'Status',
                'prop' => 'statusFilter',
                'options' => ['' => 'Todos'] + SalesOrderStatus::options(),
            ],
            [
                'id' => 'acos-filter-payment',
                'label' => 'Forma de pagamento',
                'prop' => 'paymentMethodFilter',
                'options' => $paymentOptions,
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

        $activeFilterCount = collect([$this->statusFilter, $this->paymentMethodFilter, $this->trashedFilter])
            ->filter(fn (string $value): bool => filled($value))
            ->count();

        return view('filament.resources.vendas.pages.sales-orders-header', [
            'tableSearch' => (string) $this->tableSearch,
            'filters' => $filters,
            'activeFilterCount' => $activeFilterCount,
            'columnConfig' => $columnConfig,
            'createUrl' => SalesOrderResource::getUrl('create'),
        ]);
    }

    protected function getTableQuery(): Builder|Relation|null
    {
        $query = parent::getTableQuery();

        if (! $query instanceof Builder) {
            return $query;
        }

        if ($this->statusFilter !== '') {
            $query->where('status', $this->statusFilter);
        }

        if ($this->paymentMethodFilter !== '') {
            $query->where('payment_method_id', $this->paymentMethodFilter);
        }

        if ($this->trashedFilter === 'only') {
            $query->onlyTrashed();
        } elseif ($this->trashedFilter === 'with') {
            $query->withTrashed();
        }

        $term = trim((string) $this->tableSearch);

        if ($term !== '') {
            $digits = preg_replace('/\D+/', '', $term) ?? '';

            $query->where(function (Builder $query) use ($term, $digits): void {
                if ($digits !== '') {
                    $query->orWhere('number', (int) $digits);
                }

                $query->orWhereHas('customer', function (Builder $customer) use ($term): void {
                    $customer->where('name', 'like', "%{$term}%")
                        ->orWhere('trade_name', 'like', "%{$term}%");
                });

                $query->orWhereHas('seller', fn (Builder $seller) => $seller->where('name', 'like', "%{$term}%"));
                $query->orWhereHas('paymentMethod', fn (Builder $method) => $method->where('name', 'like', "%{$term}%"));
                $query->orWhere('payment_terms', 'like', "%{$term}%");
            });
        }

        return $query;
    }

    /**
     * @param  list<string>  $names
     */
    protected function applyOrderColumnOrder(array $names): void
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
