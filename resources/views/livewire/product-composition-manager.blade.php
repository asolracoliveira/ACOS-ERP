<div class="pcomp">
    <style>
        .pcomp { color: #18181b; font-size: 14px; }
        .pcomp * { box-sizing: border-box; }
        .pcomp-header { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .75rem; margin-bottom: 1rem; }
        .pcomp-title { font-weight: 700; font-size: 15px; }
        .pcomp-badge { display: inline-flex; align-items: center; padding: .25rem .65rem; border-radius: 9999px; background: #eff6ff; color: #1d4ed8; font-size: 12px; font-weight: 600; }
        .pcomp-toolbar { display: flex; justify-content: flex-start; margin-bottom: .75rem; }
        .pcomp-primary { display: inline-flex; align-items: center; gap: .4rem; padding: .5rem 1rem; border: 1px solid #60a5fa; border-radius: 9999px; background: #eff6ff; color: #1d4ed8; font-weight: 600; font-size: 13px; cursor: pointer; }
        .pcomp-primary:hover { background: #dbeafe; }
        .pcomp-form { display: flex; flex-direction: column; gap: .75rem; margin-bottom: 1rem; padding: .9rem; border: 1px solid #99f6e4; border-radius: 10px; background: #f0fdfa; }
        .pcomp-form-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: .65rem; }
        .pcomp-field { display: flex; flex-direction: column; gap: .25rem; font-size: 12px; color: #52525b; font-weight: 600; }
        .pcomp-input, .pcomp-select { width: 100%; min-height: 36px; padding: .35rem .55rem; border: 1px solid #d4d4d8; border-radius: 6px; background: #fff; color: #18181b; font-size: 13px; font-weight: 400; outline: 0; }
        .pcomp-input:focus, .pcomp-select:focus { border-color: #14b8a6; box-shadow: 0 0 0 2px rgba(20, 184, 166, .18); }
        .pcomp-check { display: inline-flex; align-items: center; gap: .4rem; font-weight: 500; color: #3f3f46; font-size: 13px; }
        .pcomp-form-actions { display: flex; justify-content: flex-end; gap: .5rem; }
        .pcomp-btn { padding: .4rem .9rem; border: 1px solid #d4d4d8; border-radius: 6px; background: #fff; color: #3f3f46; font-size: 12px; font-weight: 600; cursor: pointer; }
        .pcomp-btn:hover { background: #fafafa; }
        .pcomp-btn-primary { border-color: #0d9488; background: #0d9488; color: #fff; }
        .pcomp-btn-primary:hover { background: #0f766e; }
        .pcomp-error { color: #b91c1c; font-size: 12px; font-weight: 400; }
        .pcomp-table { width: 100%; border-collapse: collapse; }
        .pcomp-table th { padding: .45rem .5rem; text-align: left; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: .02em; color: #71717a; border-bottom: 1px solid #e4e4e7; }
        .pcomp-table td { padding: .55rem .5rem; border-bottom: 1px solid #f4f4f5; font-size: 13px; vertical-align: middle; }
        .pcomp-table tr:last-child td { border-bottom: 0; }
        .pcomp-muted { color: #71717a; font-size: 12px; }
        .pcomp-actions { display: flex; justify-content: flex-end; gap: .25rem; white-space: nowrap; }
        .pcomp-icon-btn { display: inline-flex; align-items: center; justify-content: center; width: 28px; height: 28px; border: 0; border-radius: 9999px; background: transparent; color: #2563eb; font-size: 13px; cursor: pointer; }
        .pcomp-icon-btn:hover { background: #eff6ff; }
        .pcomp-icon-btn--danger { color: #dc2626; }
        .pcomp-icon-btn--danger:hover { background: #fef2f2; }
        .pcomp-empty { padding: 1.4rem; border: 1px dashed #d4d4d8; border-radius: 8px; color: #71717a; text-align: center; font-size: 13px; }
        .pcomp-active { display: inline-flex; padding: .15rem .5rem; border-radius: 9999px; font-size: 11px; font-weight: 600; background: #dcfce7; color: #166534; }
        .pcomp-inactive { display: inline-flex; padding: .15rem .5rem; border-radius: 9999px; font-size: 11px; font-weight: 600; background: #f4f4f5; color: #52525b; }
    </style>

    @if ($product === null)
        <div class="pcomp-empty">Produto não encontrado.</div>
    @else
        <div class="pcomp-header">
            <div class="pcomp-title">{{ $product->sku }} — {{ $product->name }}</div>
            <span class="pcomp-badge">{{ $kindLabel }}</span>
        </div>

        @if ($product->kind === \App\Modules\Estoque\Enums\ProductKind::Variable)
            <div class="pcomp-toolbar">
                <button type="button" class="pcomp-primary" wire:click="startCreateVariation">+ Nova variação</button>
            </div>

            @if ($creatingVariation || $editingVariationId !== null)
                <div class="pcomp-form">
                    <div class="pcomp-form-grid">
                        <label class="pcomp-field">
                            Variação *
                            <input type="text" class="pcomp-input" wire:model="variationName" placeholder="Ex.: Cor: Azul / Tamanho: M">
                            @error('variationName') <span class="pcomp-error">{{ $message }}</span> @enderror
                        </label>
                        <label class="pcomp-field">
                            Código
                            <input type="text" class="pcomp-input" wire:model="variationCode" placeholder="Automático (ex.: 0001)">
                            @error('variationCode') <span class="pcomp-error">{{ $message }}</span> @enderror
                        </label>
                        <label class="pcomp-field">
                            Código de barras
                            <input type="text" class="pcomp-input" wire:model="variationBarcode">
                        </label>
                        <label class="pcomp-field">
                            Custo (R$)
                            <input type="text" class="pcomp-input" wire:model="variationCost" placeholder="0,00">
                        </label>
                        <label class="pcomp-field">
                            Preço de venda (R$)
                            <input type="text" class="pcomp-input" wire:model="variationPrice" placeholder="0,00">
                        </label>
                        <label class="pcomp-check" style="align-self: end; padding-bottom: .45rem;">
                            <input type="checkbox" wire:model="variationActive"> Ativa
                        </label>
                    </div>
                    <div class="pcomp-form-actions">
                        <button type="button" class="pcomp-btn" wire:click="cancelVariationForm">Cancelar</button>
                        <button type="button" class="pcomp-btn pcomp-btn-primary" wire:click="saveVariation">Salvar variação</button>
                    </div>
                </div>
            @endif

            @if ($variations->isEmpty())
                <div class="pcomp-empty">Nenhuma variação cadastrada para este produto.</div>
            @else
                <table class="pcomp-table">
                    <thead>
                        <tr>
                            <th>Código</th>
                            <th>Variação</th>
                            <th>Código de barras</th>
                            <th>Custo</th>
                            <th>Preço</th>
                            <th>Ativo</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($variations as $variation)
                            <tr wire:key="variation-{{ $variation->id }}">
                                <td>{{ $variation->code }}</td>
                                <td><strong>{{ $variation->name }}</strong></td>
                                <td>{{ $variation->barcode ?: '—' }}</td>
                                <td>R$ {{ \App\Support\Money::formatCents((int) $variation->getRawOriginal('cost_cents')) }}</td>
                                <td>R$ {{ \App\Support\Money::formatCents((int) $variation->getRawOriginal('price_cents')) }}</td>
                                <td>
                                    <span class="{{ $variation->is_active ? 'pcomp-active' : 'pcomp-inactive' }}">
                                        {{ $variation->is_active ? 'Ativa' : 'Inativa' }}
                                    </span>
                                </td>
                                <td>
                                    <div class="pcomp-actions">
                                        <button type="button" class="pcomp-icon-btn" wire:click="startEditVariation('{{ $variation->id }}')" title="Editar variação">✎</button>
                                        <button type="button" class="pcomp-icon-btn pcomp-icon-btn--danger" wire:click="deleteVariation('{{ $variation->id }}')" title="Excluir variação">×</button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        @elseif ($product->kind === \App\Modules\Estoque\Enums\ProductKind::Kit)
            <div class="pcomp-toolbar">
                <button type="button" class="pcomp-primary" wire:click="startAddKitItem">+ Adicionar produto</button>
            </div>

            @if ($addingKitItem || $editingKitItemId !== null)
                <div class="pcomp-form">
                    <div class="pcomp-form-grid">
                        <label class="pcomp-field">
                            Produto componente *
                            <select class="pcomp-select" wire:model="kitProductId">
                                <option value="">Selecione um produto</option>
                                @foreach ($componentOptions as $id => $label)
                                    <option value="{{ $id }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('kitProductId') <span class="pcomp-error">{{ $message }}</span> @enderror
                        </label>
                        <label class="pcomp-field">
                            Quantidade *
                            <input type="text" class="pcomp-input" wire:model="kitQuantity" placeholder="Ex.: 1">
                            @error('kitQuantity') <span class="pcomp-error">{{ $message }}</span> @enderror
                        </label>
                    </div>
                    <div class="pcomp-form-actions">
                        <button type="button" class="pcomp-btn" wire:click="cancelKitForm">Cancelar</button>
                        <button type="button" class="pcomp-btn pcomp-btn-primary" wire:click="saveKitItem">Salvar item</button>
                    </div>
                </div>
            @endif

            @if ($kitItems->isEmpty())
                <div class="pcomp-empty">Nenhum produto adicionado ao kit.</div>
            @else
                <table class="pcomp-table">
                    <thead>
                        <tr>
                            <th>Código</th>
                            <th>Produto componente</th>
                            <th>Quantidade</th>
                            <th>Preço unitário</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($kitItems as $item)
                            <tr wire:key="kit-item-{{ $item->id }}">
                                <td>{{ $item->component?->sku ?? '—' }}</td>
                                <td><strong>{{ $item->component?->name ?? 'Produto removido' }}</strong></td>
                                <td>{{ rtrim(rtrim(number_format((float) $item->quantity, 3, ',', ''), '0'), ',') }}</td>
                                <td>R$ {{ number_format((float) ($item->component?->price_cents ?? 0), 2, ',', '.') }}</td>
                                <td>
                                    <div class="pcomp-actions">
                                        <button type="button" class="pcomp-icon-btn" wire:click="startEditKitItem('{{ $item->id }}')" title="Editar item">✎</button>
                                        <button type="button" class="pcomp-icon-btn pcomp-icon-btn--danger" wire:click="deleteKitItem('{{ $item->id }}')" title="Remover item">×</button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        @else
            <div class="pcomp-empty">Selecione o tipo “Produto com variações” ou “Kit de produtos” para gerenciar a composição.</div>
        @endif
    @endif
</div>
