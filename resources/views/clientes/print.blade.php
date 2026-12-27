<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ficha de Cadastro · {{ $customer->name }} · ACOS-ERP</title>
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
        .grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px 24px; margin-bottom: 4px; }
        .grid-3 { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px 20px; margin-bottom: 4px; }
        .span-2 { grid-column: span 2; }
        .field-label { display: block; font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: .08em; color: #71717a; margin-bottom: 3px; }
        .field-value { font-size: 13px; color: #18181b; word-break: break-word; }
        .section { margin-bottom: 18px; break-inside: avoid; }
        .section h2 {
            margin: 0 0 10px; padding-bottom: 6px; border-bottom: 1px solid #e4e4e7;
            font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: .08em; color: #52525b;
        }
        .text-block { white-space: pre-line; color: #27272a; }
        .footer { margin-top: 24px; padding-top: 10px; border-top: 1px solid #e4e4e7; font-size: 10px; color: #a1a1aa; display: flex; justify-content: space-between; gap: 16px; }
        .toolbar { max-width: 210mm; margin: 0 auto 14px; display: flex; justify-content: flex-end; gap: 8px; }
        .btn {
            border: 0; border-radius: 12px; padding: 9px 16px; font-size: 13px; font-weight: 600; cursor: pointer;
            background: #09090b; color: #fff;
        }
        .btn-secondary { background: #fff; color: #18181b; border: 1px solid #d4d4d8; }
        @page { size: A4; margin: 14mm; }
        @media print {
            body { background: #fff; padding: 0; font-size: 11.5px; }
            .toolbar { display: none !important; }
            .sheet { max-width: none; border: 0; border-radius: 0; box-shadow: none; padding: 0; }
            .badge { border: 1px solid #d4d4d8; background: #fff; }
        }
        @media (max-width: 640px) {
            .grid-3 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .topbar { align-items: flex-start; flex-direction: column; }
            .doc-title { text-align: left; }
        }
    </style>
</head>
<body>
@php
    use App\Modules\Core\Concerns\HasPartyAttributes;

    $show = fn ($value): string => filled($value) ? (string) $value : '—';
    $formatDate = fn ($value): string => $value?->format('d/m/Y') ?? '—';
    $formatPhone = fn (?string $value): string => HasPartyAttributes::formatPhone($value) ?? '—';

    $document = HasPartyAttributes::formatDocument($customer->document) ?? '—';
    $personType = $customer->person_type?->label() ?? '—';
    $taxpayer = $customer->taxpayer?->label();
    $gender = $customer->gender?->label();

    $cepDigits = preg_replace('/\D+/', '', (string) $customer->address_postal_code) ?? '';
    $postalCode = strlen($cepDigits) === 8
        ? substr($cepDigits, 0, 5).'-'.substr($cepDigits, 5)
        : $customer->address_postal_code;

    $cityUf = implode('-', array_filter(
        [$customer->address_city, $customer->address_state],
        fn ($value): bool => filled($value),
    ));

    $companyName = $customer->company?->trade_name ?: $customer->company?->corporate_name ?: 'ACOS-ERP';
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
            <h1>Ficha de Cadastro</h1>
            <p>Cliente · Código {{ $numericCode }} · Emitida em {{ now()->format('d/m/Y H:i') }}</p>
        </div>
    </div>

    <div class="badges">
        <span class="badge">Tipo: {{ $personType }}</span>
        <span class="badge">Situação: {{ $customer->is_active ? 'Ativo' : 'Inativo' }}</span>
        @if ($taxpayer)
            <span class="badge">Contribuinte: {{ $taxpayer }}</span>
        @endif
    </div>

    <div class="section">
        <h2>Identificação</h2>
        <div class="grid-3">
            <div>
                <span class="field-label">Código</span>
                <span class="field-value">{{ $numericCode }}</span>
            </div>
            <div>
                <span class="field-label">Tipo</span>
                <span class="field-value">{{ $personType }}</span>
            </div>
            <div>
                <span class="field-label">Situação</span>
                <span class="field-value">{{ $customer->is_active ? 'Ativo' : 'Inativo' }}</span>
            </div>
            <div class="span-2">
                <span class="field-label">Nome / Razão social</span>
                <span class="field-value">{{ $show($customer->name) }}</span>
            </div>
            <div>
                <span class="field-label">Nome fantasia</span>
                <span class="field-value">{{ $show($customer->trade_name) }}</span>
            </div>
            <div>
                <span class="field-label">CPF/CNPJ</span>
                <span class="field-value">{{ $document }}</span>
            </div>
            <div>
                <span class="field-label">RG</span>
                <span class="field-value">{{ $show($customer->rg) }}</span>
            </div>
            <div>
                <span class="field-label">Data de nascimento</span>
                <span class="field-value">{{ $formatDate($customer->birth_date) }}</span>
            </div>
            <div>
                <span class="field-label">Gênero</span>
                <span class="field-value">{{ $show($gender) }}</span>
            </div>
            <div>
                <span class="field-label">Data de abertura</span>
                <span class="field-value">{{ $formatDate($customer->opened_at) }}</span>
            </div>
            <div>
                <span class="field-label">Contribuinte</span>
                <span class="field-value">{{ $show($taxpayer) }}</span>
            </div>
            <div>
                <span class="field-label">Inscrição estadual</span>
                <span class="field-value">{{ $show($customer->state_registration) }}</span>
            </div>
            <div>
                <span class="field-label">Inscrição municipal</span>
                <span class="field-value">{{ $show($customer->municipal_registration) }}</span>
            </div>
            <div>
                <span class="field-label">E-mail</span>
                <span class="field-value">{{ $show($customer->email) }}</span>
            </div>
        </div>
    </div>

    <div class="section">
        <h2>Contato</h2>
        <div class="grid-3">
            <div>
                <span class="field-label">Telefone</span>
                <span class="field-value">{{ $formatPhone($customer->phone) }}</span>
            </div>
            <div>
                <span class="field-label">Celular</span>
                <span class="field-value">{{ $formatPhone($customer->mobile) }}</span>
            </div>
            <div>
                <span class="field-label">WhatsApp</span>
                <span class="field-value">{{ $formatPhone($customer->whatsapp) }}</span>
            </div>
        </div>
    </div>

    <div class="section">
        <h2>Endereço</h2>
        <div class="grid-3">
            <div>
                <span class="field-label">CEP</span>
                <span class="field-value">{{ $show($postalCode) }}</span>
            </div>
            <div>
                <span class="field-label">Logradouro</span>
                <span class="field-value">{{ $show($customer->address_street) }}</span>
            </div>
            <div>
                <span class="field-label">Número</span>
                <span class="field-value">{{ $show($customer->address_number) }}</span>
            </div>
            <div>
                <span class="field-label">Complemento</span>
                <span class="field-value">{{ $show($customer->address_complement) }}</span>
            </div>
            <div>
                <span class="field-label">Bairro</span>
                <span class="field-value">{{ $show($customer->address_district) }}</span>
            </div>
            <div>
                <span class="field-label">Município-UF</span>
                <span class="field-value">{{ $show($cityUf) }}</span>
            </div>
        </div>
    </div>

    <div class="section">
        <h2>Observações</h2>
        <div class="text-block field-value">{{ $show($customer->notes) }}</div>
    </div>

    <div class="footer">
        <span>ACOS-ERP · Ficha de Cadastro de Cliente</span>
        <span>Emitida em {{ now()->format('d/m/Y H:i') }}</span>
    </div>
</div>
</body>
</html>
