<div class="acos-list-header">
    <div class="acos-list-top">
        <div class="acos-list-heading">
            <p class="acos-eyebrow">Cadastro</p>
            <h1 class="acos-page-title">Clientes</h1>
            <p class="acos-page-description">Consulte e gerencie os clientes da empresa.</p>
        </div>

        <div class="acos-summary-cards" aria-label="Resumo de clientes">
            <div class="acos-summary-card">
                <span class="acos-summary-label">Total</span>
                <span class="acos-summary-value" data-summary="total">{{ $total }}</span>
            </div>
            <div class="acos-summary-card acos-summary-card--active">
                <span class="acos-summary-label">Ativos</span>
                <span class="acos-summary-value" data-summary="active">{{ $active }}</span>
            </div>
            <div class="acos-summary-card acos-summary-card--inactive">
                <span class="acos-summary-label">Inativos</span>
                <span class="acos-summary-value" data-summary="inactive">{{ $inactive }}</span>
            </div>
        </div>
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
                    wire:key="acos-customers-search"
                    placeholder="Buscar cliente por Nome, Nome fantasia, Razão social, Telefone, CPF ou CNPJ"
                    aria-label="Buscar clientes"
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

            <a href="{{ $createUrl }}" class="acos-new-button">Novo cliente</a>
        </form>
    </div>
</div>
