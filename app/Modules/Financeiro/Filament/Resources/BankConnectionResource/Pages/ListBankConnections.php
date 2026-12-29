<?php

namespace App\Modules\Financeiro\Filament\Resources\BankConnectionResource\Pages;

use App\Modules\Core\Models\Company;
use App\Modules\Financeiro\Enums\BankConnectionStatus;
use App\Modules\Financeiro\Enums\BankIntegrationProvider;
use App\Modules\Financeiro\Filament\Resources\BankConnectionResource;
use App\Modules\Financeiro\Models\BankConnection;
use Filament\Facades\Filament;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;

class ListBankConnections extends ListRecords
{
    protected static string $resource = BankConnectionResource::class;

    public string $providerFilter = '';

    public string $statusFilter = '';

    public string $trashedFilter = '';

    public function updatedProviderFilter(): void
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

    public function resetCadastroFilters(): void
    {
        $this->providerFilter = '';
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

        $this->applyBankConnectionColumnOrder($names);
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

        $this->applyBankConnectionColumnOrder(array_map(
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

        $summaryQuery = BankConnection::query()->where('company_id', $company->getKey());
        $this->applyBankConnectionFilters($summaryQuery, includeStatus: false);
        $this->applyBankConnectionSearch($summaryQuery, trim((string) $this->tableSearch));

        $filters = [
            [
                'id' => 'acos-filter-provider',
                'label' => 'Provedor',
                'prop' => 'providerFilter',
                'options' => ['' => 'Todos'] + BankIntegrationProvider::options(),
            ],
            [
                'id' => 'acos-filter-status',
                'label' => 'Status',
                'prop' => 'statusFilter',
                'options' => ['' => 'Todos'] + BankConnectionStatus::options(),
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

        $activeFilterCount = collect([$this->providerFilter, $this->statusFilter, $this->trashedFilter])
            ->filter(fn (string $value): bool => filled($value))
            ->count();

        return view('filament.resources.cadastros.pages.list-header', [
            'parentLabel' => 'Financeiro',
            'title' => 'Conexões bancárias',
            'slug' => 'bank-connections',
            'summaryAria' => 'Resumo de conexões bancárias',
            'summaryCards' => [
                ['key' => 'total', 'label' => 'Total', 'value' => (clone $summaryQuery)->count(), 'variant' => ''],
                ['key' => 'active', 'label' => 'Ativas', 'value' => (clone $summaryQuery)->where('status', BankConnectionStatus::Active->value)->count(), 'variant' => 'active'],
                ['key' => 'error', 'label' => 'Com erro', 'value' => (clone $summaryQuery)->where('status', BankConnectionStatus::Error->value)->count(), 'variant' => 'danger'],
            ],
            'searchPlaceholder' => 'Buscar por Nome, Instituição ou Conta',
            'searchAria' => 'Buscar conexões bancárias',
            'createUrl' => BankConnectionResource::getUrl('create'),
            'createLabel' => 'Nova conexão bancária',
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

        $this->applyBankConnectionFilters($query);
        $this->applyBankConnectionSearch($query, trim((string) $this->tableSearch));

        return $query;
    }

    protected function applyBankConnectionFilters(Builder $query, bool $includeStatus = true): Builder
    {
        if ($this->providerFilter !== '') {
            $query->where('provider', $this->providerFilter);
        }

        if ($includeStatus && $this->statusFilter !== '') {
            $query->where('status', $this->statusFilter);
        }

        if ($this->trashedFilter === 'only') {
            $query->onlyTrashed();
        } elseif ($this->trashedFilter === 'with') {
            $query->withTrashed();
        }

        return $query;
    }

    protected function applyBankConnectionSearch(Builder $query, string $term): void
    {
        if ($term === '') {
            return;
        }

        $like = "%{$term}%";

        $query->where(function (Builder $query) use ($like): void {
            $query->where('name', 'like', $like)
                ->orWhere('institution', 'like', $like)
                ->orWhere('provider', 'like', $like)
                ->orWhereHas('bank', function (Builder $bank) use ($like): void {
                    $bank->where('name', 'like', $like)
                        ->orWhere('legal_name', 'like', $like)
                        ->orWhere('code', 'like', $like);
                })
                ->orWhereHas('financialAccount', fn (Builder $account) => $account->where('name', 'like', $like));
        });
    }

    /**
     * @param  list<string>  $names
     */
    protected function applyBankConnectionColumnOrder(array $names): void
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
