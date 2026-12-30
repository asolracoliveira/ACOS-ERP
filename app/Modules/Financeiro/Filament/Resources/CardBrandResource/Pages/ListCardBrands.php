<?php

namespace App\Modules\Financeiro\Filament\Resources\CardBrandResource\Pages;

use App\Modules\Financeiro\Filament\Resources\CardBrandResource;
use App\Modules\Financeiro\Models\CardBrand;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Str;

class ListCardBrands extends ListRecords
{
    protected static string $resource = CardBrandResource::class;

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

        $this->applyCardBrandColumnOrder($names);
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

        $this->applyCardBrandColumnOrder(array_map(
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

        $summaryQuery = CardBrand::query();
        $this->applyCardBrandFilters($summaryQuery, includeStatus: false);
        $this->applyCardBrandSearch($summaryQuery, trim((string) $this->tableSearch));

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
            'title' => 'Catálogo de bandeiras',
            'slug' => 'card-brands',
            'summaryAria' => 'Resumo do catálogo de bandeiras',
            'summaryCards' => [
                ['key' => 'total', 'label' => 'Total', 'value' => (clone $summaryQuery)->count(), 'variant' => ''],
                ['key' => 'active', 'label' => 'Ativos', 'value' => (clone $summaryQuery)->where('is_active', true)->count(), 'variant' => 'active'],
                ['key' => 'inactive', 'label' => 'Inativos', 'value' => (clone $summaryQuery)->where('is_active', false)->count(), 'variant' => 'inactive'],
            ],
            'searchPlaceholder' => 'Buscar por Nome ou Código',
            'searchAria' => 'Buscar bandeiras',
            'createUrl' => CardBrandResource::getUrl('create'),
            'createLabel' => 'Nova bandeira',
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

        $this->applyCardBrandFilters($query);
        $this->applyCardBrandSearch($query, trim((string) $this->tableSearch));

        return $query;
    }

    protected function applyCardBrandFilters(Builder $query, bool $includeStatus = true): Builder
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

    protected function applyCardBrandSearch(Builder $query, string $term): void
    {
        $term = trim($term);

        if ($term === '') {
            return;
        }

        // Busca sem diferenciar caixa e ignorando espaços/hífens (ex.: "samsungpay" encontra "Samsung Pay").
        $normalized = Str::lower(Str::ascii($term));
        $compact = preg_replace('/[^a-z0-9]+/', '', $normalized) ?? '';
        $like = '%'.$normalized.'%';
        $compactLike = '%'.$compact.'%';

        $query->where(function (Builder $query) use ($like, $compact, $compactLike): void {
            $query->whereRaw('LOWER(name) LIKE ?', [$like])
                ->orWhereRaw('LOWER(code) LIKE ?', [$like]);

            if ($compact !== '') {
                $query->orWhereRaw("REPLACE(REPLACE(LOWER(name), ' ', ''), '-', '') LIKE ?", [$compactLike]);
            }
        });
    }

    /**
     * @param  list<string>  $names
     */
    protected function applyCardBrandColumnOrder(array $names): void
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
