@php
    $isSelected = $selectedId === $node['id'];
    $isCollapsed = in_array($node['id'], $collapsed, true);
    $hasChildren = ! empty($node['children']);
@endphp

<li
    class="pcm-node"
    x-sortable-item="{{ $node['id'] }}"
    data-category-id="{{ $node['id'] }}"
    wire:key="pcm-node-{{ $node['id'] }}"
>
    <div class="pcm-row {{ $isSelected ? 'is-selected' : '' }}" wire:click="selectCategory('{{ $node['id'] }}')">
        <div class="pcm-indent" style="width: {{ ($node['depth'] - 1) * 28 }}px;"></div>
        <span class="pcm-branch">↳</span>
        <button type="button" class="pcm-drag" x-sortable-handle title="Arraste para mover" wire:click.stop>⋮⋮</button>

        @if ($hasChildren)
            <button
                type="button"
                class="pcm-toggle"
                wire:click.stop="toggleCollapse('{{ $node['id'] }}')"
                title="{{ $isCollapsed ? 'Expandir' : 'Recolher' }}"
            >{{ $isCollapsed ? '▸' : '▾' }}</button>
        @else
            <span class="pcm-toggle pcm-toggle--placeholder"></span>
        @endif

        <span class="pcm-name">{{ $node['name'] }}</span>
        <span class="pcm-check {{ $isSelected ? 'is-selected' : '' }}">✓</span>

        <div class="pcm-actions">
            @if ($node['depth'] < 4)
                <button
                    type="button"
                    class="pcm-action"
                    wire:click.stop="startAddChild('{{ $node['id'] }}')"
                    title="Adicionar subcategoria"
                >+</button>
            @endif
            <button type="button" class="pcm-action" wire:click.stop="startEdit('{{ $node['id'] }}')" title="Editar">✎</button>
            <button type="button" class="pcm-action pcm-action--danger" wire:click.stop="deleteCategory('{{ $node['id'] }}')" title="Excluir">×</button>
        </div>
    </div>

    @if ($editingId === $node['id'])
        <div class="pcm-inline" style="margin-left: {{ $node['depth'] * 28 }}px;">
            <div class="pcm-inline-form">
                <input type="text" class="pcm-input" wire:model="editingName" wire:keydown.enter="saveEdit">
                <button type="button" class="pcm-confirm" wire:click="saveEdit" title="Confirmar">✓</button>
                <button type="button" class="pcm-cancel" wire:click="cancelInline" title="Cancelar">✕</button>
            </div>
            @error('editingName')
                <div class="pcm-error">{{ $message }}</div>
            @enderror
        </div>
    @endif

    @if ($addingChildTo === $node['id'])
        <div class="pcm-inline" style="margin-left: {{ $node['depth'] * 28 }}px;">
            <div class="pcm-inline-form">
                <input type="text" class="pcm-input" wire:model="newChildName" wire:keydown.enter="createChild" placeholder="Nome da subcategoria">
                <button type="button" class="pcm-confirm" wire:click="createChild" title="Confirmar">✓</button>
                <button type="button" class="pcm-cancel" wire:click="cancelInline" title="Cancelar">✕</button>
            </div>
            @error('newChildName')
                <div class="pcm-error">{{ $message }}</div>
            @enderror
        </div>
    @endif

    @if ($node['depth'] < 4)
        <ul
            class="pcm-level{{ $hasChildren ? '' : ' pcm-level--empty' }}"
            x-sortable
            x-sortable-group="product-categories"
            x-on:end.stop="$wire.reorderCategory($event.item.dataset.categoryId, $event.to.dataset.parentId, $event.target.sortable.toArray())"
            data-parent-id="{{ $node['id'] }}"
            style="margin-top: .35rem; {{ $isCollapsed ? 'display: none;' : '' }}"
        >
            @foreach ($node['children'] as $child)
                @include('livewire.partials.product-category-node', ['node' => $child])
            @endforeach
        </ul>
    @endif
</li>
