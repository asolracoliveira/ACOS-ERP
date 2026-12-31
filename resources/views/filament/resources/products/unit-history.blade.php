@php
    $statusLabel = \App\Modules\Estoque\Models\ProductSerial::statusLabel($serial->status);
    $typeOptions = \App\Modules\Estoque\Models\StockMovement::typeOptions();
@endphp

<div class="space-y-4 text-sm text-gray-950 dark:text-white">
    <div class="grid grid-cols-2 gap-3 rounded-lg border border-gray-200 p-3 dark:border-white/10">
        <div>
            <div class="text-xs text-gray-500">Código ACOtech</div>
            <div class="font-semibold">{{ $serial->acotech_code }}</div>
        </div>
        <div>
            <div class="text-xs text-gray-500">Número de série</div>
            <div class="font-semibold">{{ $serial->serial_number }}</div>
        </div>
        <div>
            <div class="text-xs text-gray-500">Situação</div>
            <div class="font-semibold">{{ $statusLabel }}</div>
        </div>
        <div>
            <div class="text-xs text-gray-500">Condição</div>
            <div class="font-semibold">{{ \App\Modules\Estoque\Models\ProductSerial::conditionLabel($serial->condition) }}</div>
        </div>
        <div>
            <div class="text-xs text-gray-500">Origem</div>
            <div>{{ $serial->supplier?->name ?? '—' }}@if (filled($serial->invoice_number)) · NF {{ $serial->invoice_number }}@endif</div>
        </div>
        <div>
            <div class="text-xs text-gray-500">Compra / garantia</div>
            <div>
                {{ $serial->purchased_at?->format('d/m/Y') ?? '—' }}
                @if ($serial->warranty_until)
                    · Garantia: {{ $serial->warranty_until->format('d/m/Y') }}
                @endif
            </div>
        </div>
        <div>
            <div class="text-xs text-gray-500">Localização</div>
            <div>{{ $serial->locationDisplay() }}</div>
        </div>
        <div>
            <div class="text-xs text-gray-500">Rastreamento</div>
            <div>{{ $serial->trackingLabel() }}</div>
        </div>
    </div>

    <div>
        <div class="mb-2 text-sm font-semibold">Movimentações da unidade</div>

        @if ($movements->isEmpty())
            <p class="text-sm text-gray-500">Nenhuma movimentação de estoque registrada para esta unidade.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-white/10">
                        <tr>
                            <th class="py-2 pr-3">Data/hora</th>
                            <th class="py-2 pr-3">Tipo</th>
                            <th class="py-2 pr-3">Armazém</th>
                            <th class="py-2 pr-3">Quantidade</th>
                            <th class="py-2">Observações</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($movements as $movement)
                            <tr class="border-b border-gray-100 dark:border-white/5">
                                <td class="py-2 pr-3">{{ $movement->occurred_at?->format('d/m/Y H:i') ?? '—' }}</td>
                                <td class="py-2 pr-3">{{ $typeOptions[$movement->type] ?? $movement->type }}</td>
                                <td class="py-2 pr-3">{{ $movement->warehouse?->name ?? '—' }}</td>
                                <td class="py-2 pr-3">{{ number_format((float) $movement->quantity, 3, ',', '.') }}</td>
                                <td class="py-2">{{ $movement->notes ?: '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
