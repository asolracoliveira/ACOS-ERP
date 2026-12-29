<?php

namespace App\Modules\Financeiro\Filament\Resources\BankTransactionResource\Pages;

use App\Modules\Core\Models\Company;
use App\Modules\Financeiro\Enums\BankTransactionStatus;
use App\Modules\Financeiro\Filament\Resources\BankConnectionResource;
use App\Modules\Financeiro\Filament\Resources\BankTransactionResource;
use App\Modules\Financeiro\Models\BankTransaction;
use App\Modules\Financeiro\Models\FinancialAccount;
use Filament\Facades\Filament;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;

class ListBankTransactions extends ListRecords
{
    protected static string $resource = BankTransactionResource::class;

    public string $accountFilter = '';

    public string $statusFilter = '';

    public string $typeFilter = '';

    public function updatedAccountFilter(): void
    {
        $this->resetPage();
        $this->deselectAllTableRecords();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
        $this->deselectAllTableRecords();
    }

    public function updatedTypeFilter(): void
    {
        $this->resetPage();
        $this->deselectAllTableRecords();
    }

    public function resetCadastroFilters(): void
    {
        $this->accountFilter = '';
        $this->statusFilter = '';
        $this->typeFilter = '';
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

        $this->applyBankTransactionColumnOrder($names);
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

        $this->applyBankTransactionColumnOrder(array_map(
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

        $summaryQuery = BankTransaction::query()->where('company_id', $company->getKey());
        $this->applyBankTransactionFilters($summaryQuery, includeStatus: false);
        $this->applyBankTransactionSearch($summaryQuery, trim((string) $this->tableSearch));

        $accountOptions = FinancialAccount::query()
            ->where('company_id', $company->getKey())
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();

        $filters = [
            [
                'id' => 'acos-filter-account',
                'label' => 'Conta financeira',
                'prop' => 'accountFilter',
                'options' => ['' => 'Todas'] + $accountOptions,
            ],
            [
                'id' => 'acos-filter-status',
                'label' => 'Status',
                'prop' => 'statusFilter',
                'options' => ['' => 'Todos'] + BankTransactionStatus::options(),
            ],
            [
                'id' => 'acos-filter-type',
                'label' => 'Tipo',
                'prop' => 'typeFilter',
                'options' => [
                    '' => 'Todos',
                    'credit' => 'Crédito (entrada)',
                    'debit' => 'Débito (saída)',
                ],
            ],
        ];

        $activeFilterCount = collect([$this->accountFilter, $this->statusFilter, $this->typeFilter])
            ->filter(fn (string $value): bool => filled($value))
            ->count();

        return view('filament.resources.cadastros.pages.list-header', [
            'parentLabel' => 'Financeiro',
            'title' => 'Conciliação bancária',
            'slug' => 'bank-transactions',
            'summaryAria' => 'Resumo da conciliação bancária',
            'summaryCards' => [
                ['key' => 'total', 'label' => 'Total', 'value' => (clone $summaryQuery)->count(), 'variant' => ''],
                ['key' => 'pending', 'label' => 'Pendentes', 'value' => (clone $summaryQuery)->where('status', BankTransactionStatus::Pending->value)->count(), 'variant' => 'inactive'],
                ['key' => 'reconciled', 'label' => 'Conciliados', 'value' => (clone $summaryQuery)->where('status', BankTransactionStatus::Reconciled->value)->count(), 'variant' => 'active'],
            ],
            'searchPlaceholder' => 'Buscar por Descrição, Contraparte ou Documento',
            'searchAria' => 'Buscar lançamentos bancários',
            'createUrl' => BankConnectionResource::getUrl('index'),
            'createLabel' => 'Importar extrato',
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

        $this->applyBankTransactionFilters($query);
        $this->applyBankTransactionSearch($query, trim((string) $this->tableSearch));

        return $query;
    }

    protected function applyBankTransactionFilters(Builder $query, bool $includeStatus = true): Builder
    {
        if ($this->accountFilter !== '') {
            $query->where('financial_account_id', $this->accountFilter);
        }

        if ($includeStatus && $this->statusFilter !== '') {
            $query->where('status', $this->statusFilter);
        }

        if ($this->typeFilter === 'credit') {
            $query->where('amount_cents', '>=', 0);
        } elseif ($this->typeFilter === 'debit') {
            $query->where('amount_cents', '<', 0);
        }

        return $query;
    }

    protected function applyBankTransactionSearch(Builder $query, string $term): void
    {
        if ($term === '') {
            return;
        }

        $like = "%{$term}%";

        $query->where(function (Builder $query) use ($like): void {
            $query->where('description', 'like', $like)
                ->orWhere('counterparty_name', 'like', $like)
                ->orWhere('counterparty_document', 'like', $like);
        });
    }

    /**
     * @param  list<string>  $names
     */
    protected function applyBankTransactionColumnOrder(array $names): void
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
