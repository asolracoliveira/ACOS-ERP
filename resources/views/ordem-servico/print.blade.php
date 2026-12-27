<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ordem de Serviço #{{ str_pad((string) $order->number, 4, '0', STR_PAD_LEFT) }} · ACOS-ERP</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 24px;
            background: #f4f4f5;
            color: #18181b;
            font-family: "Instrument Sans", ui-sans-serif, system-ui, -apple-system, "Segoe UI", sans-serif;
            font-size: 13px;
            line-height: 1.45;
        }
        .sheet {
            max-width: 210mm;
            margin: 0 auto;
            background: #fff;
            border: 1px solid #e4e4e7;
            border-radius: 16px;
            padding: 28px 32px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, .06);
        }
        .topbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            border-bottom: 2px solid #09090b;
            padding-bottom: 16px;
            margin-bottom: 20px;
        }
        .brand { display: flex; align-items: center; gap: 10px; }
        .brand-mark {
            width: 36px; height: 36px; border-radius: 10px; background: #fbbf24; color: #09090b;
            display: flex; align-items: center; justify-content: center; font-weight: 900; font-size: 17px;
        }
        .brand-name { font-size: 18px; font-weight: 700; letter-spacing: -.02em; }
        .brand-sub { font-size: 10px; text-transform: uppercase; letter-spacing: .16em; color: #71717a; }
        .doc-title { text-align: right; }
        .doc-title h1 { margin: 0; font-size: 20px; letter-spacing: -.02em; }
        .doc-title p { margin: 2px 0 0; color: #71717a; font-size: 12px; }
        .badges { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 20px; }
        .badge {
            display: inline-flex; align-items: center; padding: 4px 10px; border-radius: 999px;
            font-size: 11px; font-weight: 600; background: #f4f4f5; color: #3f3f46;
        }
        .grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px 24px; margin-bottom: 20px; }
        .grid-3 { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px 20px; margin-bottom: 20px; }
        .field-label { display: block; font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: .08em; color: #71717a; margin-bottom: 3px; }
        .field-value { font-size: 13px; color: #18181b; word-break: break-word; }
        .section { margin-bottom: 18px; }
        .section h2 {
            margin: 0 0 8px; padding-bottom: 6px; border-bottom: 1px solid #e4e4e7;
            font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: .08em; color: #52525b;
        }
        .text-block { white-space: pre-line; color: #27272a; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th {
            text-align: left; font-size: 10px; text-transform: uppercase; letter-spacing: .06em; color: #71717a;
            background: #fafafa; border-bottom: 1px solid #e4e4e7; padding: 8px 8px;
        }
        td { padding: 8px; border-bottom: 1px solid #f4f4f5; vertical-align: top; }
        th.num, td.num { text-align: right; white-space: nowrap; }
        .totals { margin-left: auto; margin-top: 10px; width: 300px; }
        .totals .row { display: flex; justify-content: space-between; padding: 4px 0; color: #3f3f46; }
        .totals .row.total { margin-top: 6px; padding-top: 8px; border-top: 2px solid #09090b; color: #09090b; font-size: 16px; font-weight: 700; }
        .signature { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 48px; margin-top: 56px; }
        .signature-line { border-top: 1px solid #a1a1aa; padding-top: 6px; text-align: center; font-size: 11px; color: #52525b; }
        .footer { margin-top: 24px; padding-top: 10px; border-top: 1px solid #e4e4e7; font-size: 10px; color: #a1a1aa; display: flex; justify-content: space-between; gap: 16px; }
        .toolbar { max-width: 210mm; margin: 0 auto 14px; display: flex; justify-content: flex-end; gap: 8px; }
        .btn {
            border: 0; border-radius: 12px; padding: 9px 16px; font-size: 13px; font-weight: 600; cursor: pointer;
            background: #09090b; color: #fff;
        }
        .btn-secondary { background: #fff; color: #18181b; border: 1px solid #d4d4d8; }
        @media print {
            body { background: #fff; padding: 0; font-size: 11.5px; }
            .toolbar { display: none !important; }
            .sheet { max-width: none; border: 0; border-radius: 0; box-shadow: none; padding: 0; }
            .badge { border: 1px solid #d4d4d8; background: #fff; }
        }
    </style>
</head>
<body>
@php
    use App\Support\Money;

    $status = $order->status;
    $priority = $order->priority;
    $companyName = $order->company?->trade_name ?: $order->company?->corporate_name ?: 'ACOS-ERP';
@endphp

<div class="toolbar">
    <a href="javascript:history.back()" class="btn btn-secondary" style="text-decoration:none;">Voltar</a>
    <button type="button" class="btn" onclick="window.print()">Imprimir / Salvar PDF</button>
</div>

<div class="sheet">
    <div class="topbar">
        <div class="brand">
            <div class="brand-mark">A</div>
            <div>
                <div class="brand-name">ACOS-ERP</div>
                <div class="brand-sub">{{ $companyName }}</div>
            </div>
        </div>
        <div class="doc-title">
            <h1>Ordem de Serviço #{{ str_pad((string) $order->number, 4, '0', STR_PAD_LEFT) }}</h1>
            <p>Emitida em {{ now()->format('d/m/Y H:i') }}</p>
        </div>
    </div>

    <div class="badges">
        <span class="badge">Status: {{ $status?->label() ?? '—' }}</span>
        <span class="badge">Prioridade: {{ $priority?->label() ?? '—' }}</span>
        <span class="badge">Financeiro: {{ $order->financial_status?->label() ?? '—' }}</span>
        @if ($order->ticket)
            <span class="badge">Chamado #{{ str_pad((string) $order->ticket->number, 4, '0', STR_PAD_LEFT) }}</span>
        @endif
    </div>

    <div class="grid">
        <div>
            <span class="field-label">Cliente</span>
            <div class="field-value">{{ $order->customer?->name ?? '—' }}</div>
        </div>
        <div>
            <span class="field-label">Documento</span>
            <div class="field-value">{{ $order->customer?->document ?: '—' }}</div>
        </div>
        <div>
            <span class="field-label">Contato</span>
            <div class="field-value">
                {{ $order->customer?->phone ?: '—' }}
                @if ($order->customer?->email)
                    · {{ $order->customer->email }}
                @endif
            </div>
        </div>
        <div>
            <span class="field-label">Endereço</span>
            <div class="field-value">
                @php
                    $addressParts = array_filter([
                        $order->customer?->address_street,
                        $order->customer?->address_number,
                        $order->customer?->address_complement,
                        $order->customer?->address_district,
                        $order->customer?->address_city,
                        $order->customer?->address_state,
                    ]);
                @endphp
                {{ $addressParts ? implode(', ', $addressParts) : '—' }}
            </div>
        </div>
    </div>

    <div class="grid-3">
        <div>
            <span class="field-label">Equipamento</span>
            <div class="field-value">{{ $order->equipment ?: '—' }}</div>
        </div>
        <div>
            <span class="field-label">Técnico responsável</span>
            <div class="field-value">{{ $order->technician?->name ?? '—' }}</div>
        </div>
        <div>
            <span class="field-label">Abertura</span>
            <div class="field-value">{{ $order->opened_at?->format('d/m/Y') ?? '—' }}</div>
        </div>
        <div>
            <span class="field-label">Início</span>
            <div class="field-value">{{ $order->started_at?->format('d/m/Y') ?? '—' }}</div>
        </div>
        <div>
            <span class="field-label">Previsão</span>
            <div class="field-value">{{ $order->estimated_at?->format('d/m/Y') ?? '—' }}</div>
        </div>
        <div>
            <span class="field-label">Conclusão</span>
            <div class="field-value">{{ $order->completed_at?->format('d/m/Y') ?? '—' }}</div>
        </div>
    </div>

    <div class="section">
        <h2>Defeito relatado</h2>
        <div class="text-block">{{ $order->reported_issue ?: '—' }}</div>
    </div>

    <div class="grid">
        <div class="section">
            <h2>Diagnóstico</h2>
            <div class="text-block">{{ $order->diagnosis ?: '—' }}</div>
        </div>
        <div class="section">
            <h2>Solução aplicada</h2>
            <div class="text-block">{{ $order->solution_applied ?: '—' }}</div>
        </div>
    </div>

    @if ($order->customer_notes)
        <div class="section">
            <h2>Observações para o cliente</h2>
            <div class="text-block">{{ $order->customer_notes }}</div>
        </div>
    @endif

    <div class="section">
        <h2>Itens e serviços</h2>
        <table>
            <thead>
                <tr>
                    <th>Tipo</th>
                    <th>Descrição</th>
                    <th class="num">Qtd.</th>
                    <th class="num">Valor unit.</th>
                    <th class="num">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($order->items as $item)
                    <tr>
                        <td>{{ $item->type?->label() ?? '—' }}</td>
                        <td>{{ $item->description }}</td>
                        <td class="num">{{ number_format((float) $item->quantity, 3, ',', '.') }}</td>
                        <td class="num">R$ {{ Money::formatCents($item->unit_price_cents) }}</td>
                        <td class="num">R$ {{ Money::formatCents($item->subtotal_cents) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" style="color:#71717a;">Nenhum item lançado.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <div class="totals">
            <div class="row"><span>Produtos</span><span>R$ {{ Money::formatCents($order->products_total_cents) }}</span></div>
            <div class="row"><span>Serviços</span><span>R$ {{ Money::formatCents($order->services_total_cents) }}</span></div>
            <div class="row"><span>Desconto</span><span>R$ {{ Money::formatCents($order->discount_cents) }}</span></div>
            <div class="row total"><span>Total</span><span>R$ {{ Money::formatCents($order->total_cents) }}</span></div>
        </div>
    </div>

    @if ($order->internal_notes)
        <div class="section">
            <h2>Observações internas</h2>
            <div class="text-block">{{ $order->internal_notes }}</div>
        </div>
    @endif

    <div class="signature">
        <div class="signature-line">Assinatura do cliente</div>
        <div class="signature-line">Assinatura do técnico</div>
    </div>

    <div class="footer">
        <span>ACOS-ERP · {{ $companyName }} · Documento gerado eletronicamente</span>
        <span>OS #{{ str_pad((string) $order->number, 4, '0', STR_PAD_LEFT) }}</span>
    </div>
</div>
</body>
</html>
