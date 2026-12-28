<div class="acos-list-header acos-list-header--{{ $slug }}">
    <div class="acos-list-top">
        <div class="acos-list-heading">
            <nav class="fi-breadcrumbs acos-list-breadcrumbs" aria-label="Navegação estrutural">
                <ol class="fi-breadcrumbs-list">
                    <li class="fi-breadcrumbs-item">
                        <span class="acos-breadcrumb-parent">{{ $parentLabel ?? 'Cadastro' }}</span>
                    </li>
                    <li class="fi-breadcrumbs-item">
                        <svg class="fi-icon fi-breadcrumbs-item-separator fi-ltr" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5"/>
                        </svg>
                        <span class="fi-breadcrumbs-item-label" aria-current="page">{{ $title }}</span>
                    </li>
                </ol>
            </nav>
            <h1 class="acos-page-title">{{ $title }}</h1>
        </div>

        @if ($showSummaryCards ?? true)
            @php
                $summaryCards = $summaryCards ?? [
                    ['key' => 'total', 'label' => 'Total', 'value' => $total ?? 0, 'variant' => ''],
                    ['key' => 'active', 'label' => 'Ativos', 'value' => $active ?? 0, 'variant' => 'active'],
                    ['key' => 'inactive', 'label' => 'Inativos', 'value' => $inactive ?? 0, 'variant' => 'inactive'],
                ];
            @endphp
            <div class="acos-summary-cards" aria-label="{{ $summaryAria }}">
                @foreach ($summaryCards as $card)
                    <div class="acos-summary-card{{ filled($card['variant'] ?? null) ? ' acos-summary-card--'.$card['variant'] : '' }}">
                        <span class="acos-summary-label">{{ $card['label'] }}</span>
                        <span class="acos-summary-value" data-summary="{{ $card['key'] }}">{{ $card['value'] }}</span>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <div class="acos-list-search-card">
        <form class="acos-list-search-form" wire:submit.prevent>
            <div class="acos-list-search-field">
                <svg class="acos-list-search-icon" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z"/>
                </svg>
                <input
                    type="search"
                    class="acos-list-search-input"
                    wire:model.live.debounce.400ms="tableSearch"
                    wire:key="acos-{{ $slug }}-search"
                    placeholder="{{ $searchPlaceholder }}"
                    aria-label="{{ $searchAria }}"
                    autocomplete="off"
                    maxlength="1000"
                >
                @if (filled($tableSearch))
                    <button
                        type="button"
                        class="acos-list-search-clear"
                        wire:click="$set('tableSearch', '')"
                        aria-label="Limpar busca"
                        title="Limpar busca"
                    >
                        <svg fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true" style="width: 1rem; height: 1rem;">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/>
                        </svg>
                    </button>
                @endif
            </div>

            <div
                class="acos-filter"
                x-data="{ open: false }"
                x-on:click.outside="open = false"
                x-on:keydown.escape.window="open = false"
            >
                <button
                    type="button"
                    class="acos-filter-button"
                    x-on:click="open = ! open"
                    x-bind:aria-expanded="open ? 'true' : 'false'"
                    aria-haspopup="true"
                    aria-controls="acos-{{ $slug }}-filters"
                >
                    <svg class="acos-filter-button-icon" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 4.5h18l-7.5 8.25V19.5l-3 1.5v-8.25L3 4.5Z"/>
                    </svg>
                    <span>Filtrar</span>
                    @if ($activeFilterCount > 0)
                        <span class="acos-filter-count" aria-label="{{ $activeFilterCount }} filtro(s) ativo(s)">{{ $activeFilterCount }}</span>
                    @endif
                    <svg class="acos-filter-button-chevron" x-bind:class="{ 'acos-filter-button-chevron--open': open }" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5"/>
                    </svg>
                </button>

                <div id="acos-{{ $slug }}-filters" class="acos-filter-panel" x-show="open" x-cloak>
                    @foreach ($filters as $filter)
                        <div class="acos-filter-field">
                            <label class="acos-filter-label" for="{{ $filter['id'] }}">{{ $filter['label'] }}</label>
                            <select id="{{ $filter['id'] }}" class="acos-filter-select" wire:model.live="{{ $filter['prop'] }}">
                                @foreach ($filter['options'] as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endforeach

                    <button type="button" class="acos-filter-clear" wire:click="resetCadastroFilters">
                        Limpar filtros
                    </button>
                </div>
            </div>

            @if (! empty($reorderable))
                <button
                    type="button"
                    class="acos-filter-button acos-reorder-button{{ $isReordering ? ' acos-reorder-button--active' : '' }}"
                    wire:click="toggleTableReordering"
                    title="{{ $isReordering ? 'Concluir ordenação por arraste' : 'Reordenar linhas arrastando' }}"
                    aria-pressed="{{ $isReordering ? 'true' : 'false' }}"
                >
                    <svg class="acos-filter-button-icon" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 15 12 18.75 15.75 15M8.25 9 12 5.25 15.75 9"/>
                    </svg>
                    <span>{{ $isReordering ? 'Concluir ordem' : 'Reordenar' }}</span>
                </button>
            @endif

            @if ($showColumnManager ?? true)
                <div
                    class="acos-columns"
                    x-data="{ open: false }"
                    x-on:click.outside="open = false"
                    x-on:keydown.escape.window="open = false"
                >
                    <button
                        type="button"
                        class="acos-filter-button acos-columns-button"
                        x-on:click="open = ! open"
                        x-bind:aria-expanded="open ? 'true' : 'false'"
                        aria-haspopup="true"
                        aria-controls="acos-{{ $slug }}-columns"
                    >
                        <svg class="acos-filter-button-icon" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                            <rect x="3" y="4" width="5" height="16" rx="1.2"/>
                            <rect x="9.5" y="4" width="5" height="16" rx="1.2"/>
                            <rect x="16" y="4" width="5" height="16" rx="1.2"/>
                        </svg>
                        <span>Alternar colunas</span>
                        <svg class="acos-filter-button-chevron" x-bind:class="{ 'acos-filter-button-chevron--open': open }" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5"/>
                        </svg>
                    </button>

                    <div id="acos-{{ $slug }}-columns" class="acos-filter-panel acos-columns-panel" x-show="open" x-cloak>
                        <p class="acos-columns-title">Colunas e ordem</p>
                        <p class="acos-columns-hint">Arraste pela alça ou use as setas para reordenar.</p>

                        <div
                            class="acos-columns-list"
                            x-sortable
                            x-on:end.stop="$wire.reorderCadastroColumns($event.target.sortable.toArray())"
                            data-sortable-animation-duration="180"
                        >
                            @forelse ($columnConfig as $column)
                                <div
                                    class="acos-column-item"
                                    x-sortable-item="column::{{ $column['name'] }}"
                                    wire:key="acos-{{ $slug }}-column-{{ $column['name'] }}"
                                >
                                    <button
                                        type="button"
                                        class="acos-column-handle"
                                        x-sortable-handle
                                        aria-hidden="true"
                                        tabindex="-1"
                                        title="Arrastar para reordenar"
                                    >
                                        <svg fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <circle cx="9" cy="6" r="1.4"/>
                                            <circle cx="15" cy="6" r="1.4"/>
                                            <circle cx="9" cy="12" r="1.4"/>
                                            <circle cx="15" cy="12" r="1.4"/>
                                            <circle cx="9" cy="18" r="1.4"/>
                                            <circle cx="15" cy="18" r="1.4"/>
                                        </svg>
                                    </button>

                                    <label class="acos-column-option">
                                        <input
                                            type="checkbox"
                                            class="acos-column-checkbox"
                                            @checked($column['isToggled'])
                                            @disabled(! $column['isToggleable'])
                                            wire:click="toggleCadastroColumn('{{ $column['name'] }}')"
                                        >
                                        <span>{{ $column['label'] }}</span>
                                    </label>

                                    <div class="acos-column-move">
                                        <button
                                            type="button"
                                            class="acos-column-move-button"
                                            wire:click="moveCadastroColumn('{{ $column['name'] }}', 'up')"
                                            @disabled($loop->first)
                                            aria-label="Mover {{ $column['label'] }} para cima"
                                            title="Mover para cima"
                                        >
                                            <svg fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 15.75 7.5-7.5 7.5 7.5"/>
                                            </svg>
                                        </button>
                                        <button
                                            type="button"
                                            class="acos-column-move-button"
                                            wire:click="moveCadastroColumn('{{ $column['name'] }}', 'down')"
                                            @disabled($loop->last)
                                            aria-label="Mover {{ $column['label'] }} para baixo"
                                            title="Mover para baixo"
                                        >
                                            <svg fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5"/>
                                            </svg>
                                        </button>
                                    </div>
                                </div>
                            @empty
                                <p class="acos-columns-empty">Nenhuma coluna configurável.</p>
                            @endforelse
                        </div>

                        <button type="button" class="acos-filter-clear" wire:click="resetCadastroColumns">
                            Restaurar padrão
                        </button>
                    </div>
                </div>
            @endif

            <a href="{{ $createUrl }}" class="acos-new-button">{{ $createLabel }}</a>
        </form>
    </div>
</div>
