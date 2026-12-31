<?php

namespace App\Modules\Financeiro\Services;

use App\Modules\Core\Models\Company;
use App\Modules\Financeiro\Enums\SettlementPlan;
use App\Modules\Financeiro\Models\CardReconciliation;
use App\Support\Money;
use App\Support\SimplePdfTable;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

class CardReconciliationReportService
{
    /**
     * @param  array{start_date?:?string, end_date?:?string, acquirer_id?:?string, card_brand_id?:?string, payment_method?:?string}  $filters
     */
    public function query(Company $company, array $filters = []): Builder
    {
        $query = CardReconciliation::query()
            ->where('company_id', $company->getKey())
            ->whereNotNull('expected_gross_amount_cents')
            ->whereNull('realized_gross_amount_cents')
            ->with(['acquirer', 'cardBrand', 'sale']);

        if (filled($filters['start_date'] ?? null)) {
            $query->whereDate('emission_date', '>=', $filters['start_date']);
        }

        if (filled($filters['end_date'] ?? null)) {
            $query->whereDate('emission_date', '<=', $filters['end_date']);
        }

        if (filled($filters['acquirer_id'] ?? null)) {
            $query->where('acquirer_id', $filters['acquirer_id']);
        }

        if (filled($filters['card_brand_id'] ?? null)) {
            $query->where('card_brand_id', $filters['card_brand_id']);
        }

        if (filled($filters['payment_method'] ?? null)) {
            $query->where('payment_method', $filters['payment_method']);
        }

        return $query->orderBy('emission_date')->orderBy('sale_number')->orderBy('created_at');
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return list<array<string, mixed>>
     */
    public function rows(Company $company, array $filters = []): array
    {
        $records = $this->query($company, $filters)->get();

        return $records->map(function (CardReconciliation $record): array {
            $dateTime = $record->emission_date?->format('d/m/Y') ?? '—';

            if (filled($record->emission_time)) {
                $dateTime .= ' '.$record->emission_time;
            }

            $saleNumber = $record->sale_number;

            if (filled($saleNumber) && ctype_digit((string) $saleNumber)) {
                $saleNumber = sprintf('#%04d', (int) $saleNumber);
            } elseif (blank($saleNumber)) {
                $saleNumber = '—';
            } else {
                $saleNumber = '#'.$saleNumber;
            }

            $feePercent = $record->expectedFeePercent();
            $feeCents = $record->expectedFeeCents();
            $net = $record->expected_net_amount_cents;
            $plan = $record->settlement_plan;

            return [
                'data_hora' => $dateTime,
                'venda' => $saleNumber,
                'adquirente' => $record->acquirer?->name ?? '—',
                'forma' => $record->payment_method?->label() ?? '—',
                'bandeira' => $record->cardBrand?->name ?? '—',
                'parcelas' => ((int) $record->total_installments).'x',
                'bruto_previsto' => (int) ($record->expected_gross_amount_cents ?? 0),
                'taxa_prevista_percentual' => $feePercent,
                'taxa_prevista_valor' => $feeCents,
                'liquido_previsto' => $net !== null ? (int) $net : null,
                'compensacao_prevista' => $record->expected_compensation_date?->format('d/m/Y') ?? $record->due_date?->format('d/m/Y') ?? '—',
                'plano' => $plan !== null ? (SettlementPlan::tryFrom($plan)?->label() ?? $plan) : '—',
                'nsu' => $record->acquirer_nsu ?: ($record->sale?->acquirer_nsu ?: '—'),
                'status' => $record->status?->label() ?? '—',
            ];
        })->values()->all();
    }

    /**
     * @return list<string>
     */
    public function headers(): array
    {
        return [
            'Data/Hora',
            'Venda',
            'Adquirente',
            'Forma',
            'Bandeira',
            'Parcelas',
            'Bruto previsto (R$)',
            'Taxa prevista (%)',
            'Taxa prevista (R$)',
            'Líquido previsto (R$)',
            'Compensação prevista',
            'Plano',
            'NSU/Identificador',
            'Status',
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{filename: string, content: string, mime: string}
     */
    public function generate(Company $company, string $format, array $filters = []): array
    {
        $format = strtolower($format);
        $rows = $this->rows($company, $filters);
        $date = CarbonImmutable::now()->format('Ymd_His');
        $baseName = "relatorio_conferencia_cartoes_{$date}";

        return match ($format) {
            'csv' => [
                'filename' => "{$baseName}.csv",
                'content' => $this->csv($rows),
                'mime' => 'text/csv; charset=UTF-8',
            ],
            'xlsx' => [
                'filename' => "{$baseName}.xlsx",
                'content' => $this->xlsx($rows),
                'mime' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ],
            'ofx' => [
                'filename' => "{$baseName}.ofx",
                'content' => $this->ofx($rows, $filters),
                'mime' => 'application/x-ofx',
            ],
            'pdf' => [
                'filename' => "{$baseName}.pdf",
                'content' => $this->pdf($rows, $company, $filters),
                'mime' => 'application/pdf',
            ],
            default => throw new RuntimeException('Formato de relatório inválido.'),
        };
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     */
    protected function csv(array $rows): string
    {
        $handle = fopen('php://temp', 'r+');

        if ($handle === false) {
            throw new RuntimeException('Não foi possível gerar o CSV.');
        }

        fwrite($handle, "\xEF\xBB\xBF");
        fputcsv($handle, $this->headers(), ';', '"', '');

        foreach ($rows as $row) {
            fputcsv($handle, $this->formattedRow($row), ';', '"', '');
        }

        rewind($handle);
        $content = stream_get_contents($handle) ?: '';
        fclose($handle);

        return $content;
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return list<list<string>>
     */
    protected function formattedRows(array $rows): array
    {
        return array_map(fn (array $row): array => $this->formattedRow($row), $rows);
    }

    /**
     * @param  array<string, mixed>  $row
     * @return list<string>
     */
    protected function formattedRow(array $row): array
    {
        $percent = $row['taxa_prevista_percentual'];

        return [
            (string) $row['data_hora'],
            (string) $row['venda'],
            (string) $row['adquirente'],
            (string) $row['forma'],
            (string) $row['bandeira'],
            (string) $row['parcelas'],
            Money::formatCents((int) $row['bruto_previsto']),
            $percent !== null ? number_format((float) $percent, 2, ',', '.') : '',
            $row['taxa_prevista_valor'] !== null ? Money::formatCents((int) $row['taxa_prevista_valor']) : '',
            $row['liquido_previsto'] !== null ? Money::formatCents((int) $row['liquido_previsto']) : '',
            (string) $row['compensacao_prevista'],
            (string) $row['plano'],
            (string) $row['nsu'],
            (string) $row['status'],
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     */
    protected function xlsx(array $rows): string
    {
        $path = tempnam(sys_get_temp_dir(), 'acos-xlsx-');

        if ($path === false) {
            throw new RuntimeException('Não foi possível gerar o Excel.');
        }

        $zip = new ZipArchive;

        if ($zip->open($path, ZipArchive::OVERWRITE) !== true) {
            @unlink($path);
            throw new RuntimeException('Não foi possível gerar o Excel.');
        }

        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            .'</Types>');

        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>');

        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets><sheet name="Previstos" sheetId="1" r:id="rId1"/></sheets>'
            .'</workbook>');

        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            .'</Relationships>');

        $zip->addFromString('xl/styles.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<fonts count="2"><font><sz val="10"/><name val="Calibri"/></font><font><b/><sz val="10"/><name val="Calibri"/></font></fonts>'
            .'<fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills>'
            .'<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="2"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/><xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/></cellXfs>'
            .'<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            .'</styleSheet>');

        $sheetRows = [];
        $headerCells = '';

        foreach ($this->headers() as $index => $header) {
            $column = $this->columnName($index);
            $headerCells .= "<c r=\"{$column}1\" t=\"inlineStr\" s=\"1\"><is><t>".$this->xml($header).'</t></is></c>';
        }

        $sheetRows[] = '<row r="1">'.$headerCells.'</row>';

        foreach ($this->formattedRows($rows) as $rowIndex => $values) {
            $excelRow = $rowIndex + 2;
            $cells = '';

            foreach ($values as $columnIndex => $value) {
                $column = $this->columnName($columnIndex);
                $cells .= "<c r=\"{$column}{$excelRow}\" t=\"inlineStr\"><is><t>".$this->xml($value).'</t></is></c>';
            }

            $sheetRows[] = "<row r=\"{$excelRow}\">{$cells}</row>";
        }

        $cols = '<cols>';
        foreach (range(0, count($this->headers()) - 1) as $index) {
            $cols .= '<col min="'.($index + 1).'" max="'.($index + 1).'" width="18" customWidth="1"/>';
        }
        $cols .= '</cols>';

        $zip->addFromString('xl/worksheets/sheet1.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .$cols
            .'<sheetData>'.implode('', $sheetRows).'</sheetData>'
            .'<autoFilter ref="A1:'.$this->columnName(count($this->headers()) - 1).max(1, count($rows) + 1).'"/>'
            .'</worksheet>');

        $zip->close();
        $content = file_get_contents($path) ?: '';
        @unlink($path);

        return $content;
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @param  array<string, mixed>  $filters
     */
    protected function ofx(array $rows, array $filters): string
    {
        $now = CarbonImmutable::now()->format('YmdHis');
        $dates = array_values(array_filter(array_map(
            fn (array $row): ?string => $this->ofxDate($row['compensacao_prevista']),
            $rows,
        )));
        $start = $dates !== [] ? min($dates) : ($filters['start_date'] ?? null ? CarbonImmutable::parse($filters['start_date'])->format('Ymd').'000000' : $now);
        $end = $dates !== [] ? max($dates) : ($filters['end_date'] ?? null ? CarbonImmutable::parse($filters['end_date'])->format('Ymd').'235959' : $now);

        $lines = [
            'OFXHEADER:100',
            'DATA:OFXSGML',
            'VERSION:102',
            'SECURITY:NONE',
            'ENCODING:UTF-8',
            'CHARSET:1252',
            'COMPRESSION:NONE',
            'OLDFILEUID:NONE',
            'NEWFILEUID:NONE',
            '',
            '<OFX>',
            '  <SIGNONMSGSRSV1>',
            '    <SONRS>',
            '      <STATUS><CODE>0</CODE><SEVERITY>INFO</SEVERITY></STATUS>',
            "      <DTSERVER>{$now}</DTSERVER>",
            '      <LANGUAGE>POR</LANGUAGE>',
            '      <FI><ORG>ACOS-ERP</ORG><FID>CONCILIACAO-CARTOES</FID></FI>',
            '    </SONRS>',
            '  </SIGNONMSGSRSV1>',
            '  <BANKMSGSRSV1>',
            '    <STMTTRNRS>',
            '      <TRNUID>1</TRNUID>',
            '      <STMTRS>',
            '        <CURDEF>BRL</CURDEF>',
            '        <BANKACCTFROM>',
            '          <BANKID>ACOS</BANKID>',
            '          <ACCTID>CONCILIACAO-CARTOES</ACCTID>',
            '          <ACCTTYPE>CHECKING</ACCTTYPE>',
            '        </BANKACCTFROM>',
            '        <BANKTRANLIST>',
            "          <DTSTART>{$start}</DTSTART>",
            "          <DTEND>{$end}</DTEND>",
        ];

        foreach ($rows as $row) {
            $amount = ((int) ($row['liquido_previsto'] ?? 0)) / 100;
            $date = $this->ofxDate($row['compensacao_prevista']) ?? $now;
            $fitid = Str::upper(Str::ascii(str_replace(['#', ' ', '/'], ['', '', '-'], (string) $row['venda'])));
            $fitid = 'CARD-'.$fitid.'-'.Str::upper(Str::ascii((string) $row['bandeira'])).'-'.Str::upper((string) $row['parcelas']);
            $name = Str::upper(Str::ascii(trim($row['adquirente'].' - '.$row['forma'].' '.$row['bandeira'].' '.$row['parcelas'])));
            $memo = Str::ascii(trim('Venda '.$row['venda'].' - Plano '.$row['plano'].' - NSU '.$row['nsu']));

            $lines[] = '          <STMTTRN>';
            $lines[] = '            <TRNTYPE>CREDIT</TRNTYPE>';
            $lines[] = "            <DTPOSTED>{$date}</DTPOSTED>";
            $lines[] = '            <TRNAMT>'.number_format($amount, 2, '.', '').'</TRNAMT>';
            $lines[] = '            <FITID>'.htmlspecialchars($fitid, ENT_XML1).'</FITID>';
            $lines[] = '            <NAME>'.htmlspecialchars($name, ENT_XML1).'</NAME>';
            $lines[] = '            <MEMO>'.htmlspecialchars($memo, ENT_XML1).'</MEMO>';
            $lines[] = '          </STMTTRN>';
        }

        $lines = array_merge($lines, [
            '        </BANKTRANLIST>',
            '        <LEDGERBAL><BALAMT>0.00</BALAMT><DTASOF>'.$end.'</DTASOF></LEDGERBAL>',
            '      </STMTRS>',
            '    </STMTTRNRS>',
            '  </BANKMSGSRSV1>',
            '</OFX>',
        ]);

        return implode("\n", $lines)."\n";
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @param  array<string, mixed>  $filters
     */
    protected function pdf(array $rows, Company $company, array $filters): string
    {
        $start = filled($filters['start_date'] ?? null) ? CarbonImmutable::parse($filters['start_date'])->format('d/m/Y') : 'início';
        $end = filled($filters['end_date'] ?? null) ? CarbonImmutable::parse($filters['end_date'])->format('d/m/Y') : 'hoje';
        $subtitle = "{$company->name} · Emissão de {$start} a {$end} · Somente previstos";

        return SimplePdfTable::render('Relatório para conferência — Conciliação de cartões', $subtitle, $this->headers(), $this->formattedRows($rows));
    }

    protected function columnName(int $index): string
    {
        $name = '';
        $index++;

        while ($index > 0) {
            $remainder = ($index - 1) % 26;
            $name = chr(65 + $remainder).$name;
            $index = intdiv($index - 1, 26);
        }

        return $name;
    }

    protected function xml(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    protected function ofxDate(string $value): ?string
    {
        if (preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/', trim($value), $matches) !== 1) {
            return null;
        }

        return "{$matches[3]}{$matches[2]}{$matches[1]}000000";
    }
}
