@php
    use App\Modules\Financeiro\Enums\AccountType;
    use App\Support\Money;

    $maxBar = max(1, (int) $cashFlow->max(fn (array $row): int => max($row['receivable_cents'], $row['payable_cents'])));
    $cards = [
        [
            'label' => 'A receber em aberto',
            'value' => 'R$ '.Money::formatCents($summary['receivable_open_cents']),
            'hint' => 'Vencidas: R$ '.Money::formatCents($summary['overdue_receivable_cents']),
            'hintClass' => $summary['overdue_receivable_cents'] > 0 ? 'text-rose-600' : 'text-zinc-400',
            'iconClass' => 'bg-emerald-50 text-emerald-600',
            'icon' => 'M12 3v12m0 0 4-4m-4 4-4-4m-2 9h12',
        ],
        [
            'label' => 'A pagar em aberto',
            'value' => 'R$ '.Money::formatCents($summary['payable_open_cents']),
            'hint' => 'Vencidas: R$ '.Money::formatCents($summary['overdue_payable_cents']),
            'hintClass' => $summary['overdue_payable_cents'] > 0 ? 'text-rose-600' : 'text-zinc-400',
            'iconClass' => 'bg-rose-50 text-rose-600',
            'icon' => 'M12 21V9m0 0 4 4m-4-4-4 4m-2 8h12',
        ],
        [
            'label' => 'Saldo previsto',
            'value' => 'R$ '.Money::formatCents($summary['projected_balance_cents']),
            'hint' => $summary['open_count'].' lançamento(s) em aberto',
            'hintClass' => 'text-zinc-400',
            'iconClass' => 'bg-sky-50 text-sky-600',
            'icon' => 'M12 3v18m7.5-15h-11.25a3.75 3.75 0 0 0 0 7.5h7.5a3.75 3.75 0 0 1 0 7.5H4.5',
        ],
        [
            'label' => 'Recebido no período',
            'value' => 'R$ '.Money::formatCents($summary['received_period_cents']),
            'hint' => $periodLabel,
            'hintClass' => 'text-zinc-400',
            'iconClass' => 'bg-emerald-50 text-emerald-600',
            'icon' => 'M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3',
        ],
        [
            'label' => 'Pago no período',
            'value' => 'R$ '.Money::formatCents($summary['paid_period_cents']),
            'hint' => $periodLabel,
            'hintClass' => 'text-zinc-400',
            'iconClass' => 'bg-rose-50 text-rose-600',
            'icon' => 'M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3',
        ],
        [
            'label' => 'Resultado do período',
            'value' => 'R$ '.Money::formatCents($summary['net_period_cents']),
            'hint' => $summary['net_period_cents'] >= 0 ? 'Recebimentos superam pagamentos' : 'Pagamentos superam recebimentos',
            'hintClass' => $summary['net_period_cents'] >= 0 ? 'text-emerald-600' : 'text-rose-600',
            'iconClass' => 'bg-amber-50 text-amber-600',
            'icon' => 'M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75Zm6.75-4.5c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625Zm6.75-4.5c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z',
        ],
    ];
@endphp

<div class="space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-xs font-semibold uppercase tracking-widest text-amber-600">Financeiro</p>
            <h2 class="mt-1 text-2xl font-semibold tracking-tight text-zinc-950">Relatórios financeiros</h2>
            <p class="mt-1 text-sm text-zinc-500">
                Contas a pagar e receber, vencimentos, fluxo previsto e resultado por plano de contas.
            </p>
        </div>
        <div class="rounded-xl border border-zinc-200 bg-white px-4 py-2 text-xs font-medium text-zinc-500 shadow-sm">
            Período analisado: <span class="font-semibold text-zinc-900">{{ $periodLabel }}</span>
        </div>
    </div>

    <div class="rounded-2xl border border-zinc-200 bg-white p-5 shadow-sm">
        <form class="flex flex-wrap items-end gap-3" wire:submit.prevent>
            <div>
                <label class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-zinc-500" for="report-start">Início</label>
                <input id="report-start" type="date" wire:model.live="startDate"
                       class="rounded-xl border border-zinc-300 bg-white px-3 py-2 text-sm text-zinc-900 shadow-sm outline-none focus:border-zinc-900 focus:ring-2 focus:ring-zinc-900/10">
            </div>
            <div>
                <label class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-zinc-500" for="report-end">Fim</label>
                <input id="report-end" type="date" wire:model.live="endDate"
                       class="rounded-xl border border-zinc-300 bg-white px-3 py-2 text-sm text-zinc-900 shadow-sm outline-none focus:border-zinc-900 focus:ring-2 focus:ring-zinc-900/10">
            </div>
            <div>
                <label class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-zinc-500" for="report-type">Tipo</label>
                <select id="report-type" wire:model.live="typeFilter"
                        class="rounded-xl border border-zinc-300 bg-white px-3 py-2 text-sm text-zinc-900 shadow-sm outline-none focus:border-zinc-900">
                    <option value="">Todos</option>
                    <option value="receivable">A receber</option>
                    <option value="payable">A pagar</option>
                </select>
            </div>
            <div>
                <label class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-zinc-500" for="report-status">Status</label>
                <select id="report-status" wire:model.live="statusFilter"
                        class="rounded-xl border border-zinc-300 bg-white px-3 py-2 text-sm text-zinc-900 shadow-sm outline-none focus:border-zinc-900">
                    <option value="">Todos</option>
                    <option value="open">Em aberto</option>
                    <option value="partially_settled">Baixa parcial</option>
                    <option value="settled">Baixado</option>
                    <option value="cancelled">Cancelado</option>
                </select>
            </div>
            <button type="button" wire:click="resetFilters"
                    class="rounded-xl border border-zinc-200 bg-white px-4 py-2 text-sm font-semibold text-zinc-700 shadow-sm transition hover:border-zinc-900 hover:text-zinc-950">
                Mês atual
            </button>
        </form>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @foreach ($cards as $card)
            <div class="rounded-2xl border border-zinc-200 bg-white p-5 shadow-sm">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wide text-zinc-500">{{ $card['label'] }}</p>
                        <p class="mt-2 text-2xl font-semibold tracking-tight text-zinc-950">{{ $card['value'] }}</p>
                    </div>
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl {{ $card['iconClass'] }}">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $card['icon'] }}"/>
                        </svg>
                    </span>
                </div>
                <p class="mt-3 text-xs {{ $card['hintClass'] }}">{{ $card['hint'] }}</p>
            </div>
        @endforeach
    </div>

    <div class="grid gap-6 xl:grid-cols-2">
        <div class="rounded-2xl border border-zinc-200 bg-white p-5 shadow-sm">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h3 class="text-sm font-semibold text-zinc-950">Fluxo previsto mensal</h3>
                    <p class="text-xs text-zinc-500">Saldo em aberto dos lançamentos com vencimento no período.</p>
                </div>
                <div class="flex items-center gap-3 text-[11px] text-zinc-500">
                    <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-sm bg-emerald-400"></span>A receber</span>
                    <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-sm bg-rose-400"></span>A pagar</span>
                </div>
            </div>

            @if ($cashFlow->isEmpty())
                <div class="mt-8 rounded-xl border border-dashed border-zinc-200 px-4 py-8 text-center text-sm text-zinc-500">
                    Nenhum lançamento em aberto com vencimento no período.
                </div>
            @else
                <div class="mt-6 overflow-x-auto">
                    <div class="flex min-w-max items-end gap-6 px-1">
                        @foreach ($cashFlow as $row)
                            @php
                                $receivableHeight = max(2, (int) round(($row['receivable_cents'] / $maxBar) * 100));
                                $payableHeight = max(2, (int) round(($row['payable_cents'] / $maxBar) * 100));
                            @endphp
                            <div class="flex w-24 flex-col items-center gap-2">
                                <div class="flex h-40 w-full items-end justify-center gap-1.5">
                                    <div class="w-7 rounded-t-md bg-emerald-400"
                                         style="height: {{ $receivableHeight }}%"
                                         title="A receber: R$ {{ Money::formatCents($row['receivable_cents']) }}"></div>
                                    <div class="w-7 rounded-t-md bg-rose-400"
                                         style="height: {{ $payableHeight }}%"
                                         title="A pagar: R$ {{ Money::formatCents($row['payable_cents']) }}"></div>
                                </div>
                                <span class="text-[11px] font-medium text-zinc-500">{{ $row['label'] }}</span>
                                <span class="text-[10px] font-semibold {{ $row['net_cents'] >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                                    R$ {{ Money::formatCents($row['net_cents']) }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        <div class="overflow-hidden rounded-2xl border border-zinc-200 bg-white shadow-sm">
            <div class="border-b border-zinc-100 px-5 py-4">
                <h3 class="text-sm font-semibold text-zinc-950">Receitas e despesas por plano de contas</h3>
                <p class="text-xs text-zinc-500">Lançamentos com vencimento no período, excluindo cancelados.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-zinc-50 text-[11px] uppercase tracking-wide text-zinc-500">
                        <tr>
                            <th class="px-5 py-3 font-semibold">Conta</th>
                            <th class="px-5 py-3 font-semibold">Tipo</th>
                            <th class="px-5 py-3 text-right font-semibold">Lançado</th>
                            <th class="px-5 py-3 text-right font-semibold">Baixado</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100">
                        @forelse ($byAccount as $row)
                            @php $accountType = AccountType::tryFrom($row->account_type); @endphp
                            <tr class="hover:bg-zinc-50/70">
                                <td class="px-5 py-3">
                                    <p class="font-medium text-zinc-900">{{ $row->account_name }}</p>
                                    <p class="text-xs text-zinc-400">{{ $row->account_code }} · {{ $row->entries_count }} lançamento(s)</p>
                                </td>
                                <td class="px-5 py-3">
                                    <span class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $accountType?->value === 'income' ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                                        {{ $accountType?->label() ?? $row->account_type }}
                                    </span>
                                </td>
                                <td class="px-5 py-3 text-right font-medium text-zinc-900">R$ {{ Money::formatCents($row->original_total_cents) }}</td>
                                <td class="px-5 py-3 text-right text-zinc-600">R$ {{ Money::formatCents($row->settled_total_cents) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-5 py-8 text-center text-sm text-zinc-500">Nenhum lançamento no período.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="overflow-hidden rounded-2xl border border-zinc-200 bg-white shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-zinc-100 px-5 py-4">
            <div>
                <h3 class="text-sm font-semibold text-zinc-950">Lançamentos do período</h3>
                <p class="text-xs text-zinc-500">Detalhamento por vencimento, com saldo em aberto.</p>
            </div>
            <span class="text-xs text-zinc-400">{{ $entries->count() }} registro(s)</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-zinc-50 text-[11px] uppercase tracking-wide text-zinc-500">
                    <tr>
                        <th class="px-5 py-3 font-semibold">Descrição</th>
                        <th class="px-5 py-3 font-semibold">Tipo</th>
                        <th class="px-5 py-3 font-semibold">Cliente / Fornecedor</th>
                        <th class="px-5 py-3 font-semibold">Vencimento</th>
                        <th class="px-5 py-3 text-right font-semibold">Valor</th>
                        <th class="px-5 py-3 text-right font-semibold">Baixado</th>
                        <th class="px-5 py-3 text-right font-semibold">Saldo</th>
                        <th class="px-5 py-3 font-semibold">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100">
                    @forelse ($entries as $entry)
                        @php
                            $party = $entry->customer?->name ?? $entry->supplier?->name ?? '—';
                            $statusColor = match ($entry->status?->value) {
                                'open' => 'bg-amber-50 text-amber-700',
                                'partially_settled' => 'bg-sky-50 text-sky-700',
                                'settled' => 'bg-emerald-50 text-emerald-700',
                                'cancelled' => 'bg-zinc-100 text-zinc-500',
                                default => 'bg-zinc-100 text-zinc-600',
                            };
                        @endphp
                        <tr class="hover:bg-zinc-50/70">
                            <td class="px-5 py-3">
                                <p class="font-medium text-zinc-900">{{ $entry->description }}</p>
                                <p class="text-xs text-zinc-400">
                                    {{ $entry->chartAccount?->code }} — {{ $entry->chartAccount?->name }}
                                    @if ($entry->total_installments > 1)
                                        · parcela {{ $entry->installment_number }}/{{ $entry->total_installments }}
                                    @endif
                                </p>
                            </td>
                            <td class="px-5 py-3">
                                <span class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $entry->type?->value === 'receivable' ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                                    {{ $entry->type?->label() ?? '—' }}
                                </span>
                            </td>
                            <td class="px-5 py-3 text-zinc-600">{{ $party }}</td>
                            <td class="px-5 py-3 text-zinc-600">{{ $entry->due_date?->format('d/m/Y') ?? '—' }}</td>
                            <td class="px-5 py-3 text-right font-medium text-zinc-900">R$ {{ Money::formatCents($entry->original_amount_cents) }}</td>
                            <td class="px-5 py-3 text-right text-zinc-600">R$ {{ Money::formatCents($entry->settled_amount_cents) }}</td>
                            <td class="px-5 py-3 text-right font-semibold {{ $entry->remainingAmountCents() > 0 ? 'text-zinc-900' : 'text-emerald-600' }}">
                                R$ {{ Money::formatCents($entry->remainingAmountCents()) }}
                            </td>
                            <td class="px-5 py-3">
                                <span class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $statusColor }}">
                                    {{ $entry->status?->label() ?? '—' }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-5 py-8 text-center text-sm text-zinc-500">Nenhum lançamento encontrado com os filtros atuais.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
