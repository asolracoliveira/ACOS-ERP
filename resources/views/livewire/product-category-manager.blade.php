<div class="pcm">
    <style>
        .pcm { color: #18181b; font-size: 14px; }
        .pcm * { box-sizing: border-box; }
        .pcm-toolbar { display: flex; align-items: center; justify-content: space-between; gap: 1rem; margin-bottom: 1rem; }
        .pcm-primary { display: inline-flex; align-items: center; gap: .5rem; padding: .55rem 1.1rem; border: 1px solid #60a5fa; border-radius: 9999px; background: #eff6ff; color: #1d4ed8; font-weight: 600; font-size: 13px; cursor: pointer; }
        .pcm-primary:hover { background: #dbeafe; }
        .pcm-primary-icon { display: inline-flex; align-items: center; justify-content: center; width: 18px; height: 18px; border: 1.5px solid currentColor; border-radius: 9999px; font-size: 14px; line-height: 1; }
        .pcm-link { display: inline-flex; align-items: center; gap: .35rem; border: 0; background: transparent; color: #52525b; font-size: 12px; font-weight: 600; cursor: pointer; padding: .35rem .25rem; }
        .pcm-link:hover { color: #18181b; }
        .pcm-list { max-height: 460px; overflow-y: auto; padding: .15rem .25rem .25rem; display: flex; flex-direction: column; gap: .5rem; }
        .pcm-level { list-style: none; margin: 0; padding: 0; display: flex; flex-direction: column; gap: .45rem; }
        .pcm-level--empty { min-height: 12px; border-radius: 6px; }
        .pcm-level--empty:hover { background: #eff6ff; }
        .pcm-node { list-style: none; }
        .pcm-row { display: flex; align-items: center; gap: .45rem; min-height: 46px; padding: .4rem .65rem; border: 1px solid #e4e4e7; border-radius: 8px; background: #fff; box-shadow: 0 1px 2px rgba(0, 0, 0, .04); cursor: pointer; transition: border-color .15s, background .15s; }
        .pcm-row:hover { border-color: #bfdbfe; }
        .pcm-row.is-selected { border-color: #60a5fa; background: #eff6ff; }
        .pcm-indent { flex: 0 0 auto; }
        .pcm-branch { color: #71717a; font-size: 13px; flex: 0 0 auto; }
        .pcm-drag { border: 0; background: transparent; color: #71717a; cursor: grab; font-size: 15px; line-height: 1; padding: .2rem .25rem; letter-spacing: -2px; flex: 0 0 auto; }
        .pcm-drag:active { cursor: grabbing; }
        .pcm-toggle { display: inline-flex; align-items: center; justify-content: center; width: 22px; height: 22px; padding: 0; border: 0; border-radius: 5px; background: transparent; color: #52525b; font-size: 12px; cursor: pointer; flex: 0 0 auto; }
        .pcm-toggle:hover { background: #f4f4f5; }
        .pcm-toggle--placeholder { cursor: default; }
        .pcm-name { flex: 1 1 auto; min-width: 0; font-weight: 600; color: #27272a; overflow-wrap: anywhere; }
        .pcm-check { display: inline-flex; align-items: center; justify-content: center; width: 20px; height: 20px; border: 1px solid #d4d4d8; border-radius: 4px; color: transparent; font-size: 12px; font-weight: 700; flex: 0 0 auto; }
        .pcm-check.is-selected { border-color: #2563eb; background: #2563eb; color: #fff; }
        .pcm-actions { display: flex; align-items: center; gap: .15rem; flex: 0 0 auto; }
        .pcm-action { display: inline-flex; align-items: center; justify-content: center; width: 28px; height: 28px; border: 1px solid transparent; border-radius: 9999px; background: transparent; color: #2563eb; font-size: 15px; line-height: 1; cursor: pointer; }
        .pcm-action:hover { background: #eff6ff; }
        .pcm-action--danger { color: #dc2626; }
        .pcm-action--danger:hover { background: #fef2f2; }
        .pcm-inline { margin-top: .35rem; }
        .pcm-inline-form { display: flex; align-items: center; gap: .5rem; padding: .35rem .5rem; border: 1px solid #14b8a6; border-radius: 8px; background: #ccfbf1; }
        .pcm-input { flex: 1 1 auto; min-width: 0; border: 0; outline: 0; background: transparent; color: #0f172a; font-size: 13px; }
        .pcm-confirm { display: inline-flex; align-items: center; justify-content: center; width: 24px; height: 24px; border: 0; border-radius: 9999px; background: transparent; color: #047857; font-size: 14px; cursor: pointer; }
        .pcm-confirm:hover { background: rgba(4, 120, 87, .12); }
        .pcm-cancel { display: inline-flex; align-items: center; justify-content: center; width: 24px; height: 24px; border: 1px solid #ef4444; border-radius: 9999px; background: transparent; color: #dc2626; font-size: 11px; cursor: pointer; }
        .pcm-cancel:hover { background: #fef2f2; }
        .pcm-error { margin-top: .25rem; color: #b91c1c; font-size: 12px; }
        .pcm-empty { padding: 1.5rem; border: 1px dashed #d4d4d8; border-radius: 8px; color: #71717a; text-align: center; list-style: none; }
        .pcm-footer { display: flex; justify-content: center; gap: .75rem; margin-top: 1.25rem; padding-top: 1rem; border-top: 1px solid #e4e4e7; }
        .pcm-button { min-width: 132px; padding: .55rem 1.25rem; border: 1px solid #d4d4d8; border-radius: 9999px; background: #fff; color: #3f3f46; font-weight: 600; font-size: 13px; cursor: pointer; }
        .pcm-button:hover { background: #fafafa; }
        .pcm-button:disabled { border-color: #e4e4e7; background: #f4f4f5; color: #a1a1aa; cursor: not-allowed; }
    </style>

    <div class="pcm-toolbar">
        <button type="button" class="pcm-primary" wire:click="startCreateRoot">
            <span class="pcm-primary-icon">+</span>
            Criar nova categoria principal
        </button>

        <button type="button" class="pcm-link" wire:click="toggleAllLevels">
            <span>{{ empty($collapsed) ? '▾' : '▸' }}</span>
            {{ empty($collapsed) ? 'Recolher níveis' : 'Expandir níveis' }}
        </button>
    </div>

    <div class="pcm-list">
        @if ($creatingRoot)
            <div class="pcm-inline">
                <div class="pcm-inline-form">
                    <input
                        type="text"
                        class="pcm-input"
                        wire:model="newRootName"
                        wire:keydown.enter="createRoot"
                        placeholder="Nome da categoria principal"
                        autofocus
                    >
                    <button type="button" class="pcm-confirm" wire:click="createRoot" title="Confirmar">✓</button>
                    <button type="button" class="pcm-cancel" wire:click="cancelInline" title="Cancelar">✕</button>
                </div>
                @error('newRootName')
                    <div class="pcm-error">{{ $message }}</div>
                @enderror
            </div>
        @endif

        <ul
            class="pcm-level"
            x-sortable
            x-sortable-group="product-categories"
            x-on:end.stop="$wire.reorderCategory($event.item.dataset.categoryId, $event.to.dataset.parentId, $event.target.sortable.toArray())"
            data-parent-id=""
        >
            @forelse ($tree as $node)
                @include('livewire.partials.product-category-node', ['node' => $node])
            @empty
                @if (! $creatingRoot)
                    <li class="pcm-empty">Nenhuma categoria cadastrada. Crie a primeira categoria principal.</li>
                @endif
            @endforelse
        </ul>
    </div>

    <div class="pcm-footer">
        <button type="button" class="pcm-button" wire:click="closeManager">Fechar</button>
        <button type="button" class="pcm-button" wire:click="confirmSelection" @disabled(blank($selectedId))>Selecionar</button>
    </div>
</div>
