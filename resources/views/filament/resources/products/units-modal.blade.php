@php
    /** @var \App\Modules\Estoque\Models\Product|null $product */
    $managerClass = \App\Modules\Estoque\Filament\Resources\ProductResource\RelationManagers\ProductUnitsRelationManager::class;
    $pageClass = \App\Modules\Estoque\Filament\Resources\ProductResource\Pages\EditProduct::class;
@endphp

@if ($product === null)
    <div class="acos-units-modal-prompt">
        <div class="acos-units-prompt-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <rect x="4" y="4" width="6" height="6" rx="1"/>
                <rect x="14" y="4" width="6" height="6" rx="1"/>
                <rect x="4" y="14" width="6" height="6" rx="1"/>
                <path d="M14 14h2v2h-2zM18 14h2v2h-2zM14 18h2v2h-2zM18 18h2v2h-2z" fill="currentColor" stroke="none"/>
            </svg>
        </div>
        <p class="acos-units-prompt-title">Salve o produto para controlar as unidades</p>
        <p class="acos-units-prompt-text">O controle de números de série fica vinculado ao produto. Salve o cadastro e o controle abrirá automaticamente em seguida.</p>
        <button type="button" class="acos-units-prompt-btn" wire:click="createAndOpenUnits" wire:loading.attr="disabled">
            <span wire:loading.remove>Salvar produto e gerenciar unidades</span>
            <span wire:loading>Salvando…</span>
        </button>
    </div>
@else
    <div class="acos-units-modal-wrap">
        @livewire($managerClass, [
            'ownerRecord' => $product,
            'pageClass' => $pageClass,
        ], key('product-units-modal-'.$product->getKey()))
    </div>
@endif
