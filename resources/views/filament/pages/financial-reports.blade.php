@php
    use App\Modules\Financeiro\Enums\AccountType;
    use App\Support\Money;

    $maxBar = max(1, (int) $cashFlow->max(fn (array $row): int => max($row['receivable_cents'], $row['payable_cents'])));

    $cards = [
        [
            'label' => 'A receber em aberto',
            'value' => 'R$ '.Money::formatCents($summary['receivable_open_cents']),
            'hint' => 'Vencidas: R$ '.Money::formatCents($summary['overdue_receivable_cents']),
            'hintClass' => $summary['overdue_receivable_cents'] > 0 ? 'acos-kpi-hint--danger' : 'acos-kpi-hint--muted',
            'tone' => 'emerald',
            'icon' => 'M12 3v12m0 0 4-4m-4 4-4-4m-2 9h12',
        ],
        [
            'label' => 'A pagar em aberto',
            'value' => 'R$ '.Money::formatCents($summary['payable_open_cents']),
            'hint' => 'Vencidas: R$ '.Money::formatCents($summary['overdue_payable_cents']),
            'hintClass' => $summary['overdue_payable_cents'] > 0 ? 'acos-kpi-hint--danger' : 'acos-kpi-hint--muted',
            'tone' => 'rose',
            'icon' => 'M12 21V9m0 0 4 4m-4-4-4 4m-2 8h12',
        ],
        [
            'label' => 'Saldo previsto',
            'value' => 'R$ '.Money::formatCents($summary['projected_balance_cents']),
            'hint' => $summary['open_count'].' lançamento(s) em aberto',
            'hintClass' => 'acos-kpi-hint--muted',
            'tone' => 'sky',
            'icon' => 'M12 3v18m7.5-15h-11.25a3.75 3.75 0 0 0 0 7.5h7.5a3.75 3.75 0 0 1 0 7.5H4.5',
        ],
        [
            'label' => 'Recebido no período',
            'value' => 'R$ '.Money::formatCents($summary['received_period_cents']),
            'hint' => $periodLabel,
            'hintClass' => 'acos-kpi-hint--muted',
            'tone' => 'emerald',
            'icon' => 'M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3',
        ],
        [
            'label' => 'Pago no período',
            'value' => 'R$ '.Money::formatCents($summary['paid_period_cents']),
            'hint' => $periodLabel,
            'hintClass' => 'acos-kpi-hint--muted',
            'tone' => 'rose',
            'icon' => 'M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3',
        ],
        [
            'label' => 'Resultado do período',
            'value' => 'R$ '.Money::formatCents($summary['net_period_cents']),
            'hint' => match (true) {
                $summary['net_period_cents'] > 0 => 'Recebimentos superam pagamentos',
                $summary['net_period_cents'] < 0 => 'Pagamentos superam recebimentos',
                default => 'Recebimentos e pagamentos equilibrados',
            },
            'hintClass' => match (true) {
                $summary['net_period_cents'] > 0 => 'acos-kpi-hint--success',
                $summary['net_period_cents'] < 0 => 'acos-kpi-hint--danger',
                default => 'acos-kpi-hint--muted',
            },
            'tone' => 'amber',
            'icon' => 'M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75Zm6.75-4.5c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625Zm6.75-4.5c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z',
        ],
    ];
@endphp

<div class="acos-reports">
    <header class="acos-reports-header">
        <div>
            <p class="acos-eyebrow">Financeiro</p>
            <h2 class="acos-page-title">Relatórios financeiros</h2>
            <p class="acos-page-description">
                Contas a pagar e receber, vencimentos, fluxo previsto e resultado por plano de contas.
            </p>
        </div>
        <div class="acos-period-pill" aria-label="Período analisado: {{ $periodLabel }}">
            <span>Período analisado</span>
            <span class="acos-period-pill-value">{{ $periodLabel }}</span>
        </div>
    </header>

    <section class="acos-card" aria-label="Filtros do relatório">
        <form class="acos-filters-form" wire:submit.prevent>
            <div class="acos-field">
                <label class="acos-form-label" for="report-start">Início</label>
                <input
                    id="report-start"
                    type="date"
                    wire:model.live="startDate"
                    class="acos-input"
                >
            </div>
            <div class="acos-field">
                <label class="acos-form-label" for="report-end">Fim</label>
                <input
                    id="report-end"
                    type="date"
                    wire:model.live="endDate"
                    class="acos-input"
                >
            </div>
            <div class="acos-field">
                <label class="acos-form-label" for="report-type">Tipo</label>
                <select id="report-type" wire:model.live="typeFilter" class="acos-input">
                    <option value="">Todos</option>
                    <option value="receivable">A receber</option>
                    <option value="payable">A pagar</option>
                </select>
            </div>
            <div class="acos-field">
                <label class="acos-form-label" for="report-status">Status</label>
                <select id="report-status" wire:model.live="statusFilter" class="acos-input">
                    <option value="">Todos</option>
                    <option value="open">Em aberto</option>
                    <option value="partially_settled">Baixa parcial</option>
                    <option value="settled">Baixado</option>
                    <option value="cancelled">Cancelado</option>
                </select>
            </div>
            <button type="button" wire:click="resetFilters" class="acos-btn-secondary">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99"/>
                </svg>
                Mês atual
            </button>
        </form>
    </section>

    <section class="acos-kpi-grid" aria-label="Indicadores do período">
        @foreach ($cards as $card)
            <article class="acos-kpi-card">
                <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 1rem;">
                    <div style="min-width: 0;">
                        <p class="acos-kpi-label">{{ $card['label'] }}</p>
                        <p class="acos-kpi-value">{{ $card['value'] }}</p>
                    </div>
                    <span class="acos-kpi-icon acos-kpi-icon--{{ $card['tone'] }}" aria-hidden="true">
                        <svg fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $card['icon'] }}"/>
                        </svg>
                    </span>
                </div>
                <p class="acos-kpi-hint {{ $card['hintClass'] }}">{{ $card['hint'] }}</p>
            </article>
        @endforeach
    </section>

    <div class="grid gap-6 xl:grid-cols-2">
        <section class="acos-card" aria-labelledby="acos-cash-flow-title">
            <header class="acos-card-header">
                <div>
                    <h3 id="acos-cash-flow-title" class="acos-card-title">Fluxo previsto mensal</h3>
                    <p class="acos-card-description">Saldo em aberto dos lançamentos com vencimento no período.</p>
                </div>
                <div class="acos-chart-legend">
                    <span><span class="acos-chart-legend-swatch" style="background:#34d399"></span>A receber</span>
                    <span><span class="acos-chart-legend-swatch" style="background:#fb7185"></span>A pagar</span>
                </div>
            </header>

            <div class="acos-card-padding">
                @if ($cashFlow->isEmpty())
                    <div class="acos-empty">
                        Nenhum lançamento em aberto com vencimento no período.
                    </div>
                @else
                    <div class="acos-table-wrap">
                        <div class="acos-chart">
                            @foreach ($cashFlow as $row)
                                @php
                                    $receivableHeight = max(2, (int) round(($row['receivable_cents'] / $maxBar) * 100));
                                    $payableHeight = max(2, (int) round(($row['payable_cents'] / $maxBar) * 100));
                                @endphp
                                <div
                                    class="acos-chart-column"
                                    role="group"
                                    aria-label="{{ $row['label'] }}: a receber R$ {{ Money::formatCents($row['receivable_cents']) }}, a pagar R$ {{ Money::formatCents($row['payable_cents']) }}, saldo R$ {{ Money::formatCents($row['net_cents']) }}"
                                >
                                    <div class="acos-chart-bars" aria-hidden="true">
                                        <div
                                            class="acos-chart-bar acos-chart-bar--receivable"
                                            style="height: {{ $receivableHeight }}%"
                                            title="A receber: R$ {{ Money::formatCents($row['receivable_cents']) }}"
                                        ></div>
                                        <div
                                            class="acos-chart-bar acos-chart-bar--payable"
                                            style="height: {{ $payableHeight }}%"
                                            title="A pagar: R$ {{ Money::formatCents($row['payable_cents']) }}"
                                        ></div>
                                    </div>
                                    <span class="acos-chart-label">{{ $row['label'] }}</span>
                                    <span class="acos-chart-net {{ $row['net_cents'] >= 0 ? 'acos-chart-net--positive' : 'acos-chart-net--negative' }}">
                                        R$ {{ Money::formatCents($row['net_cents']) }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </section>

        <section class="acos-card" aria-labelledby="acos-by-account-title">
            <header class="acos-card-header">
                <div>
                    <h3 id="acos-by-account-title" class="acos-card-title">Receitas e despesas por plano de contas</h3>
                    <p class="acos-card-description">Lançamentos com vencimento no período, excluindo cancelados.</p>
                </div>
            </header>

            <div class="acos-table-wrap">
                <table class="acos-table">
                    <thead>
                        <tr>
                            <th scope="col">Conta</th>
                            <th scope="col">Tipo</th>
                            <th scope="col" class="acos-num">Lançado</th>
                            <th scope="col" class="acos-num">Baixado</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($byAccount as $row)
                            @php
                                $accountType = AccountType::tryFrom($row->account_type);
                                $isIncome = $accountType?->value === 'income';
                            @endphp
                            <tr>
                                <td>
                                    <p class="acos-cell-title">{{ $row->account_name }}</p>
                                    <p class="acos-cell-subtitle">
                                        {{ $row->account_code }} · {{ $row->entries_count }} lançamento(s)
                                    </p>
                                </td>
                                <td>
                                    <span class="acos-badge {{ $isIncome ? 'acos-badge--success' : 'acos-badge--danger' }}">
                                        {{ $accountType?->label() ?? $row->account_type }}
                                    </span>
                                </td>
                                <td class="acos-num acos-cell-title">R$ {{ Money::formatCents($row->original_total_cents) }}</td>
                                <td class="acos-num">R$ {{ Money::formatCents($row->settled_total_cents) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4">
                                    <div class="acos-empty acos-empty--table">Nenhum lançamento no período.</div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <section class="acos-card" aria-labelledby="acos-entries-title">
        <header class="acos-card-header">
            <div>
                <h3 id="acos-entries-title" class="acos-card-title">Lançamentos do período</h3>
                <p class="acos-card-description">Detalhamento por vencimento, com saldo em aberto.</p>
            </div>
            <span class="acos-period-pill">{{ $entries->count() }} registro(s)</span>
        </header>

        <div class="acos-table-wrap">
            <table class="acos-table">
                <thead>
                    <tr>
                        <th scope="col">Descrição</th>
                        <th scope="col">Tipo</th>
                        <th scope="col">Cliente / Fornecedor</th>
                        <th scope="col">Vencimento</th>
                        <th scope="col" class="acos-num">Valor</th>
                        <th scope="col" class="acos-num">Baixado</th>
                        <th scope="col" class="acos-num">Saldo</th>
                        <th scope="col">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($entries as $entry)
                        @php
                            $party = $entry->customer?->name ?? $entry->supplier?->name ?? '—';
                            $statusTone = match ($entry->status?->value) {
                                'open' => 'warning',
                                'partially_settled' => 'info',
                                'settled' => 'success',
                                'cancelled' => 'neutral',
                                default => 'neutral',
                            };
                            $isReceivable = $entry->type?->value === 'receivable';
                        @endphp
                        <tr>
                            <td>
                                <p class="acos-cell-title">{{ $entry->description }}</p>
                                <p class="acos-cell-subtitle">
                                    {{ $entry->chartAccount?->code }} — {{ $entry->chartAccount?->name }}
                                    @if ($entry->total_installments > 1)
                                        · parcela {{ $entry->installment_number }}/{{ $entry->total_installments }}
                                    @endif
                                </p>
                            </td>
                            <td>
                                <span class="acos-badge {{ $isReceivable ? 'acos-badge--success' : 'acos-badge--danger' }}">
                                    {{ $entry->type?->label() ?? '—' }}
                                </span>
                            </td>
                            <td>{{ $party }}</td>
                            <td class="acos-num" style="text-align: left;">{{ $entry->due_date?->format('d/m/Y') ?? '—' }}</td>
                            <td class="acos-num acos-cell-title">R$ {{ Money::formatCents($entry->original_amount_cents) }}</td>
                            <td class="acos-num">R$ {{ Money::formatCents($entry->settled_amount_cents) }}</td>
                            <td class="acos-num" style="font-weight: 600; color: {{ $entry->remainingAmountCents() > 0 ? 'var(--acos-zinc-950)' : 'var(--acos-success-text)' }};">
                                R$ {{ Money::formatCents($entry->remainingAmountCents()) }}
                            </td>
                            <td>
                                <span class="acos-badge acos-badge--{{ $statusTone }}">
                                    {{ $entry->status?->label() ?? '—' }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8">
                                <div class="acos-empty acos-empty--table">Nenhum lançamento encontrado com os filtros atuais.</div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
