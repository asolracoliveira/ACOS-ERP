<?php

namespace App\Modules\Financeiro\Filament\Resources\PaymentMethodResource\Pages;

use App\Modules\Core\Models\Company;
use App\Modules\Financeiro\Enums\PaymentMethodPurpose;
use App\Modules\Financeiro\Filament\Resources\PaymentMethodResource;
use App\Modules\Financeiro\Models\PaymentMethod;
use Filament\Facades\Filament;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;

class ListPaymentMethods extends ListRecords
{
    protected static string $resource = PaymentMethodResource::class;

    public string $typeFilter = '';

    public string $purposeFilter = '';

    public string $statusFilter = '';

    public string $trashedFilter = '';

    public function updatedTypeFilter(): void
    {
        $this->resetPage();
        $this->deselectAllTableRecords();
    }

    public function updatedPurposeFilter(): void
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
        $this->typeFilter = '';
        $this->purposeFilter = '';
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

        $summaryQuery = PaymentMethod::query()->where('company_id', $company->getKey());
        $this->applyPaymentFilters($summaryQuery, includeStatus: false);

        $term = trim((string) $this->tableSearch);

        if ($term !== '') {
            $this->applyPaymentSearch($summaryQuery, $term);
        }

        $filters = [
            [
                'id' => 'acos-filter-type',
                'label' => 'Tipo',
                'prop' => 'typeFilter',
                'options' => ['' => 'Todos'] + PaymentMethod::typeOptions($company),
            ],
            [
                'id' => 'acos-filter-purpose',
                'label' => 'Finalidade',
                'prop' => 'purposeFilter',
                'options' => ['' => 'Todos'] + PaymentMethodPurpose::options(),
            ],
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

        $activeFilterCount = collect([$this->typeFilter, $this->purposeFilter, $this->statusFilter, $this->trashedFilter])
            ->filter(fn (string $value): bool => filled($value))
            ->count();

        return view('filament.resources.cadastros.pages.list-header', [
            'parentLabel' => 'Financeiro',
            'title' => 'Meios de pagamento',
            'slug' => 'payment-methods',
            'summaryAria' => 'Resumo de meios de pagamento',
            'searchPlaceholder' => 'Buscar por Nome ou Tipo',
            'searchAria' => 'Buscar meios de pagamento',
            'total' => (clone $summaryQuery)->count(),
            'active' => (clone $summaryQuery)->where('is_active', true)->count(),
            'inactive' => (clone $summaryQuery)->where('is_active', false)->count(),
            'createUrl' => PaymentMethodResource::getUrl('create'),
            'createLabel' => 'Novo meio de pagamento',
            'tableSearch' => (string) $this->tableSearch,
            'filters' => $filters,
            'activeFilterCount' => $activeFilterCount,
            'showColumnManager' => false,
            'reorderable' => PaymentMethodResource::canReorderPaymentMethods(),
            'isReordering' => $this->isTableReordering(),
        ]);
    }

    protected function getTableQuery(): Builder|Relation|null
    {
        $query = parent::getTableQuery();

        if (! $query instanceof Builder) {
            return $query;
        }

        $this->applyPaymentFilters($query);

        $term = trim((string) $this->tableSearch);

        if ($term !== '') {
            $this->applyPaymentSearch($query, $term);
        }

        return $query;
    }

    protected function applyPaymentFilters(Builder $query, bool $includeStatus = true): Builder
    {
        if ($this->typeFilter !== '') {
            $query->where('type', $this->typeFilter);
        }

        if ($this->purposeFilter !== '') {
            $query->where('purpose', $this->purposeFilter);
        }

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

    protected function applyPaymentSearch(Builder $query, string $term): void
    {
        $query->where(function (Builder $query) use ($term): void {
            $query->where('name', 'like', "%{$term}%")
                ->orWhere('type', 'like', "%{$term}%");
        });
    }
}
