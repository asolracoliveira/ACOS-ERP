<?php

namespace App\Modules\Estoque\Filament\Resources\ProductResource\Pages;

use App\Modules\Core\Models\Company;
use App\Modules\Estoque\Enums\ProductType;
use App\Modules\Estoque\Filament\Resources\ProductResource;
use App\Modules\Estoque\Models\Product;
use App\Modules\Estoque\Models\ProductCategory;
use App\Modules\Estoque\Models\StockMovement;
use Filament\Facades\Filament;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;

class ListProducts extends ListRecords
{
    protected static string $resource = ProductResource::class;

    public string $typeFilter = '';

    public string $statusFilter = '';

    public string $categoryFilter = '';

    public string $unitFilter = '';

    public string $controlFilter = '';

    public string $stockFilter = '';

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

    public function updatedCategoryFilter(): void
    {
        $this->resetPage();
        $this->deselectAllTableRecords();
    }

    public function updatedUnitFilter(): void
    {
        $this->resetPage();
        $this->deselectAllTableRecords();
    }

    public function updatedControlFilter(): void
    {
        $this->resetPage();
        $this->deselectAllTableRecords();
    }

    public function updatedStockFilter(): void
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
        $this->categoryFilter = '';
        $this->unitFilter = '';
        $this->controlFilter = '';
        $this->stockFilter = '';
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

        $this->applyProductColumnOrder($names);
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

        $this->applyProductColumnOrder(array_map(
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

        $summaryQuery = Product::query()->where('company_id', $company->getKey());
        $this->applyProductFilters($summaryQuery, includeStatus: false);
        $this->applyProductSearch($summaryQuery, trim((string) $this->tableSearch));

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

        $unitOptions = Product::withTrashed()
            ->where('company_id', $company->getKey())
            ->whereNotNull('unit')
            ->where('unit', '!=', '')
            ->orderBy('unit')
            ->distinct()
            ->pluck('unit')
            ->mapWithKeys(fn (?string $unit): array => [(string) $unit => (string) $unit])
            ->all();

        $categoryOptions = ProductCategory::withTrashed()
            ->where('company_id', $company->getKey())
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();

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
                'id' => 'acos-filter-type',
                'label' => 'Tipo',
                'prop' => 'typeFilter',
                'options' => ['' => 'Todos'] + ProductType::options(),
            ],
            [
                'id' => 'acos-filter-category',
                'label' => 'Categoria',
                'prop' => 'categoryFilter',
                'options' => ['' => 'Todas'] + $categoryOptions,
            ],
            [
                'id' => 'acos-filter-unit',
                'label' => 'Unidade',
                'prop' => 'unitFilter',
                'options' => ['' => 'Todas'] + $unitOptions,
            ],
            [
                'id' => 'acos-filter-control',
                'label' => 'Controle',
                'prop' => 'controlFilter',
                'options' => [
                    '' => 'Todos',
                    'batches' => 'Controla lotes',
                    'serials' => 'Controla números de série',
                ],
            ],
            [
                'id' => 'acos-filter-stock',
                'label' => 'Estoque',
                'prop' => 'stockFilter',
                'options' => [
                    '' => 'Todos',
                    'low' => 'Estoque baixo',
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
            $this->statusFilter,
            $this->typeFilter,
            $this->categoryFilter,
            $this->unitFilter,
            $this->controlFilter,
            $this->stockFilter,
            $this->trashedFilter,
        ])->filter(fn (string $value): bool => filled($value))->count();

        return view('filament.resources.cadastros.pages.list-header', [
            'parentLabel' => 'Estoque',
            'title' => 'Produtos',
            'slug' => 'products',
            'summaryAria' => 'Resumo de produtos',
            'searchPlaceholder' => 'Buscar por SKU, nome, código de barras, descrição, categoria ou marca',
            'searchAria' => 'Buscar produtos',
            'total' => (clone $summaryQuery)->count(),
            'active' => (clone $summaryQuery)->where('is_active', true)->count(),
            'inactive' => (clone $summaryQuery)->where('is_active', false)->count(),
            'createUrl' => ProductResource::getUrl('create'),
            'createLabel' => 'Novo produto',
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

        $this->applyProductFilters($query);

        $term = trim((string) $this->tableSearch);

        if ($term !== '') {
            $this->applyProductSearch($query, $term);
        }

        return $query;
    }

    protected function applyProductFilters(Builder $query, bool $includeStatus = true): Builder
    {
        if ($this->typeFilter !== '') {
            $query->where('products.type', $this->typeFilter);
        }

        if ($includeStatus) {
            if ($this->statusFilter === 'active') {
                $query->where('products.is_active', true);
            } elseif ($this->statusFilter === 'inactive') {
                $query->where('products.is_active', false);
            }
        }

        if ($this->categoryFilter !== '') {
            $query->where('products.category_id', $this->categoryFilter);
        }

        if ($this->unitFilter !== '') {
            $query->where('products.unit', $this->unitFilter);
        }

        if ($this->controlFilter === 'batches') {
            $query->where('products.manages_batches', true);
        } elseif ($this->controlFilter === 'serials') {
            $query->where('products.manages_serials', true);
        }

        if ($this->stockFilter === 'low') {
            $query->where('products.type', ProductType::Product->value)
                ->where('products.min_stock', '>', 0)
                ->whereRaw(
                    '(SELECT COALESCE(SUM(CASE WHEN sm.type = ? THEN sm.quantity ELSE -sm.quantity END), 0) FROM stock_movements sm WHERE sm.product_id = products.id AND sm.deleted_at IS NULL) <= products.min_stock',
                    [StockMovement::TYPE_IN],
                );
        }

        if ($this->trashedFilter === 'only') {
            $query->onlyTrashed();
        } elseif ($this->trashedFilter === 'with') {
            $query->withTrashed();
        }

        return $query;
    }

    protected function applyProductSearch(Builder $query, string $term): void
    {
        $query->where(function (Builder $query) use ($term): void {
            $like = "%{$term}%";

            $query->where('products.sku', 'like', $like)
                ->orWhere('products.name', 'like', $like)
                ->orWhere('products.barcode', 'like', $like)
                ->orWhere('products.description', 'like', $like)
                ->orWhereHas('category', fn (Builder $categoryQuery): Builder => $categoryQuery->where('name', 'like', $like))
                ->orWhereHas('brand', fn (Builder $brandQuery): Builder => $brandQuery->where('name', 'like', $like));
        });
    }

    /**
     * @param  list<string>  $names
     */
    protected function applyProductColumnOrder(array $names): void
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
