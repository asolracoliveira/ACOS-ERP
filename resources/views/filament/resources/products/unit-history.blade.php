@php
    $statusLabel = \App\Modules\Estoque\Models\ProductSerial::statusLabel($serial->status);
    $statusColor = \App\Modules\Estoque\Models\ProductSerial::statusColor($serial->status);
    $conditionLabel = \App\Modules\Estoque\Models\ProductSerial::conditionLabel($serial->condition);
    $statusBadgeClasses = match ($statusColor) {
        'success' => 'background-color: #dcfce7; color: #166534;',
        'warning' => 'background-color: #fef3c7; color: #92400e;',
        'info' => 'background-color: #dbeafe; color: #1e40af;',
        'danger' => 'background-color: #fee2e2; color: #991b1b;',
        default => 'background-color: #f4f4f5; color: #3f3f46;',
    };
    $location = $serial->locationDisplay();
    $locationLabel = $location === '—' ? 'Não informada' : $location;
    $batchLabel = $serial->batch?->code ?? '—';
    $invoiceOrBatch = ($serial->invoice_number ?: '—').' / '.$batchLabel;
    $costFormatted = 'R$ '.\App\Support\Money::formatCents((int) $serial->getRawOriginal('cost_cents'));
    $eventDotColors = [
        'entry' => '#0f766e',
        'stock_in' => '#0f766e',
        'stock_out' => '#b45309',
        'os_link' => '#0f766e',
        'os_unlink' => '#b45309',
        'status' => '#52525b',
    ];
@endphp

<div class="space-y-4 text-sm text-gray-950 dark:text-white">
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-200 pb-3 dark:border-white/10">
        <div>
            <div class="text-base font-semibold">Ficha da unidade {{ $serial->acotech_code }}</div>
            <div class="mt-1 flex flex-wrap items-center gap-2 text-xs text-gray-500">
                <span class="font-semibold text-gray-950 dark:text-white">{{ $serial->serial_number }}</span>
                <span class="rounded-full px-2 py-0.5 font-semibold" style="{{ $statusBadgeClasses }}">{{ $statusLabel }}</span>
            </div>
        </div>
    </div>

    <div class="grid gap-3 md:grid-cols-3">
        <div class="rounded-lg border border-gray-200 bg-gray-50 p-3 dark:border-white/10 dark:bg-white/5">
            <div class="mb-2 text-[11px] font-semibold uppercase tracking-wide text-gray-500">Identificação</div>
            <div class="space-y-1.5">
                <div><span class="font-semibold">Condição:</span> {{ $conditionLabel }}</div>
                <div><span class="font-semibold">Localização:</span> {{ $locationLabel }}</div>
                <div><span class="font-semibold">Entrada:</span> {{ $serial->created_at?->format('d/m/Y H:i') ?? '—' }}</div>
            </div>
        </div>

        <div class="rounded-lg border border-gray-200 bg-gray-50 p-3 dark:border-white/10 dark:bg-white/5">
            <div class="mb-2 text-[11px] font-semibold uppercase tracking-wide text-gray-500">Aquisição</div>
            <div class="space-y-1.5">
                <div><span class="font-semibold">Fornecedor:</span> {{ $serial->supplier?->name ?? '—' }}</div>
                <div><span class="font-semibold">Nota/lote:</span> {{ $invoiceOrBatch }}</div>
                <div><span class="font-semibold">Custo:</span> {{ $costFormatted }}</div>
            </div>
        </div>

        <div class="rounded-lg border border-gray-200 bg-gray-50 p-3 dark:border-white/10 dark:bg-white/5">
            <div class="mb-2 text-[11px] font-semibold uppercase tracking-wide text-gray-500">Garantia e observações</div>
            <div class="space-y-1.5">
                <div><span class="font-semibold">Compra:</span> {{ $serial->purchased_at?->format('d/m/Y') ?? '—' }}</div>
                <div><span class="font-semibold">Garantia até:</span> {{ $serial->warranty_until?->format('d/m/Y') ?? '—' }}</div>
                <div class="text-gray-600 dark:text-gray-300">{{ filled($serial->notes) ? $serial->notes : 'Nenhuma observação.' }}</div>
            </div>
        </div>
    </div>

    <div>
        <div class="mb-3 text-sm font-semibold">Trilha desta unidade</div>

        @if ($events->isEmpty())
            <p class="text-sm text-gray-500">Nenhum evento registrado para esta unidade.</p>
        @else
            <div class="relative space-y-3 border-l border-gray-200 pl-5 dark:border-white/10">
                @foreach ($events as $event)
                    @php
                        $dotColor = $eventDotColors[$event->type] ?? '#71717a';
                        $reference = null;
                        if ($event->type === 'os_link' || $event->type === 'os_unlink' || filled($event->serviceOrder?->number)) {
                            $number = $event->serviceOrder?->number ?? ($event->meta['service_order_number'] ?? null);
                            if ($number !== null) {
                                $reference = 'OS #'.$number;
                            }
                        } elseif (filled($event->meta['product_sku'] ?? null)) {
                            $reference = 'PRODUTO #'.$event->meta['product_sku'];
                        }
                    @endphp
                    <div class="relative">
                        <span class="absolute -left-[26px] top-1.5 h-2.5 w-2.5 rounded-full ring-4 ring-white dark:ring-gray-900" style="background-color: {{ $dotColor }};"></span>
                        <div class="font-semibold">{{ $event->title }}</div>
                        <div class="text-xs text-gray-500">
                            {{ $event->occurred_at?->format('d/m/Y H:i') ?? '—' }}
                            @if ($event->user)
                                · {{ $event->user->name }}
                            @endif
                            @if ($reference)
                                · {{ $reference }}
                            @endif
                        </div>
                        @if (filled($event->description))
                            <div class="mt-0.5 text-xs text-gray-600 dark:text-gray-300">{{ $event->description }}</div>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
