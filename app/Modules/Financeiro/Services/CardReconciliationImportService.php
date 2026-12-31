<?php

namespace App\Modules\Financeiro\Services;

use App\Models\User;
use App\Modules\Core\Models\Company;
use App\Modules\Financeiro\Enums\CardPaymentMethod;
use App\Modules\Financeiro\Enums\CardReconciliationStatus;
use App\Modules\Financeiro\Models\Acquirer;
use App\Modules\Financeiro\Models\CardBrand;
use App\Modules\Financeiro\Models\CardReconciliation;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Throwable;

class CardReconciliationImportService
{
    /**
     * Colunas aceitas no CSV (cabeçalhos normalizados, sem acentos e em minúsculas).
     *
     * @var array<string, list<string>>
     */
    protected array $headerAliases = [
        'acquirer' => ['adquirente', 'acquirer', 'operadora', 'credenciadora', 'maquininha', 'recebedor', 'subadquirente'],
        'sale_number' => ['venda', 'venda numero', 'numero venda', 'numero da venda', 'sale', 'sale number', 'id da venda', 'codigo da venda', 'codigo venda', 'numero da transacao', 'numero transacao', 'id da transacao', 'id transacao', 'transaction id', 'identificador'],
        'payment_method' => ['forma de recebimento', 'forma recebimento', 'forma de pagamento', 'forma pagamento', 'modalidade', 'tipo', 'payment method', 'meio de pagamento', 'meio pagamento', 'tipo de pagamento', 'tipo pagamento', 'tipo de transacao', 'tipo transacao', 'transaction type', 'meio meio'],
        'acquirer_nsu' => ['nsu', 'identificador nsu', 'nsu adquirente', 'nsu da adquirente', 'nsu transacao', 'nsu transacao'],
        'card_brand' => ['bandeira', 'bandeira do cartao', 'bandeira cartao', 'card brand', 'card_brand', 'brand', 'rede', 'scheme', 'meio bandeira'],
        'emission_date' => ['emissao', 'data de emissao', 'data emissao', 'data da venda', 'data venda', 'emission date', 'emission_date', 'data', 'data da transacao', 'data transacao', 'data do pedido', 'data pedido', 'data de criacao', 'data criacao', 'created at', 'transaction date', 'data e hora', 'data hora', 'data e hora da venda', 'data e hora venda', 'data e hora transacao', 'data hora transacao'],
        'due_date' => ['vencimento', 'data de vencimento', 'data vencimento', 'due date', 'due_date', 'data prevista', 'data prevista de recebimento', 'data prevista recebimento'],
        'installment' => ['parcela', 'parcelas', 'installment', 'installment number', 'parcela atual', 'numero da parcela', 'numero parcela', 'parcela numero'],
        'total_installments' => ['total de parcelas', 'total parcelas', 'total installments', 'total_installments', 'parcelas totais', 'qtd de parcelas', 'qtd parcelas', 'quantidade de parcelas', 'quantidade parcelas', 'meio parcelas'],
        'compensation_date' => ['compensacao', 'data de compensacao', 'data compensacao', 'compensation date', 'compensation_date', 'data do pagamento', 'data pagamento', 'data de pagamento', 'data de recebimento', 'data recebimento', 'data de credito', 'data credito', 'data da liquidacao', 'data liquidacao', 'payment date', 'settlement date', 'pago em'],
        'gross_amount' => ['valor bruto', 'bruto', 'valor da venda', 'valor venda', 'valor', 'gross', 'gross amount', 'gross_amount', 'valor total', 'valor da transacao', 'valor transacao', 'valor do pagamento', 'valor pagamento', 'valor original', 'total', 'valor bruto da venda', 'valor bruto venda', 'valor r', 'valor bruto r', 'valor da venda r'],
        'fee_amount' => ['taxa', 'taxa real', 'taxa cobrada', 'valor da taxa', 'valor taxa', 'fee', 'fee amount', 'fee_amount', 'desconto', 'descontos', 'valor dos descontos', 'mdr', 'taxas', 'custo', 'custo da transacao', 'taxa da transacao', 'taxa r', 'taxa aplicada valor r', 'taxa aplicada valor', 'taxa aplicada r', 'taxa aplicada'],
        'net_amount' => ['valor liquido', 'valor liquido a receber', 'liquido', 'valor recebido', 'net', 'net amount', 'net_amount', 'valor a receber', 'valor a receber liquido', 'valor creditado', 'valor de recebimento', 'valor recebimento', 'valor liquido da venda', 'valor liquido venda', 'total liquido', 'total a receber', 'liquido r', 'valor liquido r', 'valor liquido a receber r'],
        'notes' => ['observacoes', 'observacao', 'notas', 'notes', 'descricao', 'detalhes', 'informacoes', 'informacoes adicionais', 'historico'],
        'csv_status' => ['status', 'situacao'],
        'csv_plan' => ['plano', 'plano de recebimento'],
        'csv_origin' => ['origem', 'tipo origem', 'origem nome', 'canal'],
        'csv_customer' => ['dados adicionais', 'tipo dados adicionais', 'cliente', 'nome cliente'],
    ];

    /**
     * Apelidos usuais das bandeiras (chave compacta => aliases adicionais).
     *
     * @var array<string, list<string>>
     */
    protected array $cardBrandAliases = [
        'americanexpress' => ['amex'],
        'dinersclub' => ['diners'],
        'mastercard' => ['master', 'mc'],
        'applepay' => ['apple'],
        'googlepay' => ['google'],
        'samsungpay' => ['samsung'],
    ];

    /**
     * @return array{imported: int, duplicates: int, matched: int, unlinked: int, errors: list<string>}
     */
    public function importCsv(Company $company, string $content, ?User $user = null, ?Acquirer $defaultAcquirer = null): array
    {
        $content = $this->normalizeCsvEncoding($content);

        if (trim($content) === '') {
            throw new InvalidArgumentException('Arquivo CSV vazio.');
        }

        if ($this->looksLikeSpreadsheet($content)) {
            throw new InvalidArgumentException('O arquivo enviado parece ser uma planilha (XLSX/XLS), não um CSV. Exporte a planilha como CSV e envie novamente.');
        }

        $delimiter = $this->detectDelimiter($content);
        $stream = fopen('php://temp', 'r+');

        if ($stream === false) {
            throw new InvalidArgumentException('Não foi possível ler o arquivo CSV.');
        }

        fwrite($stream, $content);
        rewind($stream);

        $line = 0;
        $sample = [];

        while (count($sample) < 50 && ($row = fgetcsv($stream, 0, $delimiter)) !== false) {
            $line++;

            if (! is_array($row) || $this->isEmptyRow($row)) {
                continue;
            }

            $sample[] = ['line' => $line, 'row' => $row];
        }

        if ($sample === []) {
            fclose($stream);
            throw new InvalidArgumentException('Arquivo CSV sem cabeçalho.');
        }

        $headerIndex = 0;
        $bestScore = -1;
        $headerMap = [];

        foreach ($sample as $index => $item) {
            $map = $this->mapHeaders($item['row']);
            $score = count($map);

            if ($score > $bestScore) {
                $bestScore = $score;
                $headerIndex = $index;
                $headerMap = $map;
            }
        }

        $headerRow = $sample[$headerIndex]['row'];

        $acquirerResolutionError = null;

        if (! array_key_exists('acquirer', $headerMap) && $defaultAcquirer === null) {
            $activeAcquirers = Acquirer::query()
                ->where('company_id', $company->getKey())
                ->where('is_active', true)
                ->orderBy('name')
                ->get();

            if ($activeAcquirers->count() === 1) {
                $defaultAcquirer = $activeAcquirers->first();
            } elseif ($activeAcquirers->count() > 1) {
                $acquirerResolutionError = 'O CSV não possui a coluna Adquirente. Selecione o adquirente do arquivo na importação.';
            } else {
                $acquirerResolutionError = 'Nenhum adquirente ativo nesta empresa. Ative um adquirente em Financeiro › Adquirentes antes de importar.';
            }
        }

        $missing = [];

        foreach (['payment_method' => 'Forma de recebimento', 'emission_date' => 'Emissão', 'gross_amount' => 'Valor bruto'] as $field => $label) {
            if (! array_key_exists($field, $headerMap)) {
                $missing[] = $label;
            }
        }

        if (! array_key_exists('fee_amount', $headerMap) && ! array_key_exists('net_amount', $headerMap)) {
            $missing[] = 'Taxa ou Valor líquido';
        }

        if ($missing !== []) {
            fclose($stream);

            $foundHeaders = array_values(array_filter(
                array_map(fn (mixed $header): string => trim((string) $header), $headerRow),
                fn (string $header): bool => $header !== '',
            ));

            $delimiterLabel = $delimiter === "\t" ? 'tabulação' : $delimiter;
            $foundText = $foundHeaders !== [] ? implode(', ', array_slice($foundHeaders, 0, 15)) : 'nenhum';

            throw new InvalidArgumentException(
                'Colunas obrigatórias ausentes no CSV: '.implode(', ', $missing)
                .'. Cabeçalhos encontrados: '.$foundText
                .'. Separador detectado: '.$delimiterLabel.'.'
            );
        }

        if ($acquirerResolutionError !== null) {
            fclose($stream);
            throw new InvalidArgumentException($acquirerResolutionError);
        }

        $acquirerIndex = [];

        foreach (Acquirer::query()->where('company_id', $company->getKey())->where('is_active', true)->orderBy('name')->get() as $acquirer) {
            $nameKey = $this->normalizeName($acquirer->name);

            if ($nameKey !== '' && ! isset($acquirerIndex[$nameKey])) {
                $acquirerIndex[$nameKey] = $acquirer;
            }

            $aliasKey = $this->normalizeName((string) $acquirer->csv_alias);

            if ($aliasKey !== '' && ! isset($acquirerIndex[$aliasKey])) {
                $acquirerIndex[$aliasKey] = $acquirer;
            }
        }

        $acquirers = $acquirerIndex;
        $cardBrands = $this->buildCardBrandIndex();

        $imported = 0;
        $duplicates = 0;
        $matched = 0;
        $unlinked = 0;
        $errors = [];

        $processRow = function (array $row, int $rowLine) use ($company, $headerMap, $acquirers, $cardBrands, $user, $defaultAcquirer, &$imported, &$duplicates, &$matched, &$unlinked, &$errors): void {
            try {
                $parsed = $this->parseRow($row, $headerMap, $acquirers, $cardBrands, $user, $defaultAcquirer);
                $reference = $parsed['reference'];

                $alreadyImported = CardReconciliation::query()
                    ->where('company_id', $company->getKey())
                    ->where('import_reference', $reference)
                    ->exists();

                if ($alreadyImported) {
                    $duplicates++;

                    return;
                }

                $candidates = CardReconciliation::query()
                    ->where('company_id', $company->getKey())
                    ->whereNotNull('sale_id')
                    ->whereNotNull('expected_gross_amount_cents')
                    ->whereNull('realized_gross_amount_cents')
                    ->where('acquirer_id', $parsed['acquirer_id'])
                    ->where('card_brand_id', $parsed['card_brand_id'])
                    ->whereDate('emission_date', $parsed['emission_date'])
                    ->where('total_installments', $parsed['total_installments'])
                    ->where('expected_gross_amount_cents', $parsed['gross_amount_cents'])
                    ->whereBetween('expected_net_amount_cents', [
                        (int) $parsed['net_amount_cents'] - 1,
                        (int) $parsed['net_amount_cents'] + 1,
                    ])
                    ->get();

                if ($candidates->count() === 1) {
                    app(CardReconciliationService::class)->mergeRealized($candidates->first(), [
                        'gross_amount_cents' => $parsed['gross_amount_cents'],
                        'fee_amount_cents' => $parsed['fee_amount_cents'],
                        'net_amount_cents' => $parsed['net_amount_cents'],
                        'compensation_date' => $parsed['compensation_date'],
                        'import_reference' => $reference,
                        'notes' => $parsed['notes'],
                        'acquirer_nsu' => $parsed['acquirer_nsu'],
                    ], $user);

                    $imported++;
                    $matched++;

                    return;
                }

                $notes = $parsed['notes'];

                if ($candidates->count() > 1) {
                    $notes = trim(($notes !== '' ? $notes.' · ' : '').'Mais de uma venda compatível: vínculo manual necessário.');
                }

                CardReconciliation::create([
                    'company_id' => $company->getKey(),
                    'acquirer_id' => $parsed['acquirer_id'],
                    'card_brand_id' => $parsed['card_brand_id'],
                    'sale_id' => null,
                    'sale_number' => $parsed['sale_number'],
                    'acquirer_nsu' => $parsed['acquirer_nsu'],
                    'payment_method' => $parsed['payment_method'],
                    'emission_date' => $parsed['emission_date'],
                    'emission_time' => $parsed['emission_time'],
                    'due_date' => $parsed['due_date'],
                    'installment_number' => $parsed['installment_number'],
                    'total_installments' => $parsed['total_installments'],
                    'compensation_date' => null,
                    'gross_amount_cents' => $parsed['gross_amount_cents'],
                    'fee_amount_cents' => $parsed['fee_amount_cents'],
                    'net_amount_cents' => $parsed['net_amount_cents'],
                    'actual_fee_percent' => $parsed['fee_percent'],
                    'realized_gross_amount_cents' => $parsed['gross_amount_cents'],
                    'realized_fee_amount_cents' => $parsed['fee_amount_cents'],
                    'realized_net_amount_cents' => $parsed['net_amount_cents'],
                    'realized_fee_percent' => $parsed['fee_percent'],
                    'realized_compensation_date' => $parsed['compensation_date'],
                    'realized_at' => now(),
                    'status' => CardReconciliationStatus::Unlinked->value,
                    'external_reference' => $reference,
                    'import_reference' => $reference,
                    'notes' => $notes !== '' ? $notes : null,
                ]);

                $imported++;
                $unlinked++;
            } catch (InvalidArgumentException $exception) {
                $errors[] = "Linha {$rowLine}: {$exception->getMessage()}";
            } catch (Throwable $exception) {
                $errors[] = "Linha {$rowLine}: não foi possível importar o lançamento.";
            }
        };

        foreach (array_slice($sample, $headerIndex + 1) as $item) {
            $processRow($item['row'], $item['line']);
        }

        while (($row = fgetcsv($stream, 0, $delimiter)) !== false) {
            $line++;

            if (! is_array($row) || $this->isEmptyRow($row)) {
                continue;
            }

            $processRow($row, $line);
        }

        fclose($stream);

        return [
            'imported' => $imported,
            'duplicates' => $duplicates,
            'matched' => $matched,
            'unlinked' => $unlinked,
            'errors' => $errors,
        ];
    }

    /**
     * @param  list<?string>  $row
     * @param  array<string, int>  $headerMap
     * @param  array<string, Acquirer>  $acquirers
     * @param  array<string, CardBrand>  $cardBrands
     * @return array{reference: string, acquirer_id: string, card_brand_id: ?string, sale_number: ?string, acquirer_nsu: ?string, payment_method: string, emission_date: string, emission_time: ?string, due_date: string, installment_number: int, total_installments: int, gross_amount_cents: int, fee_amount_cents: int, net_amount_cents: int, fee_percent: float, compensation_date: ?string, notes: ?string}
     */
    protected function parseRow(array $row, array $headerMap, array $acquirers, array $cardBrands, ?User $user = null, ?Acquirer $defaultAcquirer = null): array
    {
        $value = function (string $field) use ($row, $headerMap): string {
            if (! array_key_exists($field, $headerMap)) {
                return '';
            }

            return trim((string) ($row[$headerMap[$field]] ?? ''));
        };

        $acquirerName = $value('acquirer');

        if ($acquirerName !== '') {
            $acquirer = $acquirers[$this->normalizeName($acquirerName)] ?? null;

            if ($acquirer === null) {
                throw new InvalidArgumentException("adquirente \"{$acquirerName}\" não configurado nesta empresa.");
            }
        } elseif ($defaultAcquirer !== null) {
            $acquirer = $defaultAcquirer;
        } else {
            throw new InvalidArgumentException('adquirente não informado e nenhum adquirente padrão selecionado.');
        }

        $method = $this->parsePaymentMethod($value('payment_method'));

        $cardBrand = $this->resolveCardBrand($value('card_brand'), $cardBrands);

        $emissionRaw = $value('emission_date');
        $emissionDate = $this->parseDate($emissionRaw);

        if ($emissionDate === null) {
            throw new InvalidArgumentException('data de emissão inválida.');
        }

        $emissionTime = null;

        if (preg_match('/(\d{1,2}):(\d{2})(?::\d{2})?/', $emissionRaw, $timeMatches) === 1) {
            $emissionTime = str_pad($timeMatches[1], 2, '0', STR_PAD_LEFT).':'.$timeMatches[2];
        }

        $dueRaw = $value('due_date');
        $dueDate = $dueRaw !== '' ? $this->parseDate($dueRaw) : $emissionDate;

        if ($dueDate === null) {
            throw new InvalidArgumentException('data de vencimento inválida.');
        }

        $compensationDate = null;
        $compensationRaw = $value('compensation_date');

        if ($compensationRaw !== '') {
            $compensationDate = $this->parseDate($compensationRaw);

            if ($compensationDate === null) {
                throw new InvalidArgumentException('data de compensação inválida.');
            }
        }

        $grossRaw = $value('gross_amount');
        $grossCents = Money::toCents($grossRaw);
        $feeRaw = $value('fee_amount');
        $netRaw = $value('net_amount');

        if ($grossRaw === '' || $grossCents <= 0) {
            throw new InvalidArgumentException('valor bruto inválido.');
        }

        if ($feeRaw !== '') {
            $feeCents = abs(Money::toCents($feeRaw));
        } elseif ($netRaw !== '') {
            $feeCents = $grossCents - Money::toCents($netRaw);
        } else {
            $feeCents = 0;
        }

        if ($feeCents < 0) {
            throw new InvalidArgumentException('taxa inválida (valor líquido maior que o valor bruto).');
        }

        if ($feeCents > $grossCents) {
            throw new InvalidArgumentException('a taxa não pode ser maior que o valor bruto.');
        }

        [$installmentNumber, $totalInstallments] = $this->parseInstallments(
            $value('installment'),
            $value('total_installments'),
        );

        $saleNumber = $value('sale_number');
        $acquirerNsu = $value('acquirer_nsu');

        if ($saleNumber === '' && $acquirerNsu !== '') {
            $saleNumber = $acquirerNsu;
        }

        $notes = $value('notes');
        $noteParts = [];

        if ($notes !== '') {
            $noteParts[] = $notes;
        }

        foreach (['csv_status' => 'Status', 'csv_plan' => 'Plano', 'csv_origin' => 'Origem', 'csv_customer' => 'Dados adicionais'] as $field => $label) {
            $extra = $value($field);

            if ($extra !== '') {
                $noteParts[] = "{$label}: {$extra}";
            }
        }

        $notes = implode(' · ', $noteParts);
        $netCents = $grossCents - $feeCents;
        $feePercent = $grossCents > 0 ? round($feeCents / $grossCents * 100, 4) : 0.0;
        $reference = 'csv:'.hash('sha256', implode('|', [
            $acquirer->getKey(),
            $saleNumber,
            $method->value,
            $emissionDate->toDateString(),
            $dueDate->toDateString(),
            $installmentNumber,
            $totalInstallments,
            (string) $grossCents,
        ]));

        return [
            'reference' => $reference,
            'acquirer_id' => (string) $acquirer->getKey(),
            'card_brand_id' => $cardBrand?->getKey(),
            'sale_number' => $saleNumber !== '' ? mb_substr($saleNumber, 0, 40) : null,
            'acquirer_nsu' => $acquirerNsu !== '' ? mb_substr($acquirerNsu, 0, 120) : null,
            'payment_method' => $method->value,
            'emission_date' => $emissionDate->toDateString(),
            'emission_time' => $emissionTime,
            'due_date' => $dueDate->toDateString(),
            'installment_number' => $installmentNumber,
            'total_installments' => $totalInstallments,
            'gross_amount_cents' => $grossCents,
            'fee_amount_cents' => $feeCents,
            'net_amount_cents' => $netCents,
            'fee_percent' => $feePercent,
            'compensation_date' => $compensationDate?->toDateString(),
            'notes' => $notes !== '' ? mb_substr($notes, 0, 2000) : null,
        ];
    }

    /**
     * @return array<string, CardBrand>
     */
    protected function buildCardBrandIndex(): array
    {
        $index = [];

        foreach (CardBrand::query()->where('is_active', true)->orderBy('code')->orderBy('name')->get() as $brand) {
            $nameKey = $this->normalizeCompact((string) $brand->name);
            $keys = [
                $this->normalizeCompact((string) $brand->code),
                $nameKey,
                ...($this->cardBrandAliases[$nameKey] ?? []),
            ];

            foreach ($keys as $key) {
                if ($key !== '' && ! isset($index[$key])) {
                    $index[$key] = $brand;
                }
            }
        }

        return $index;
    }

    /**
     * @param  array<string, CardBrand>  $cardBrands
     */
    protected function resolveCardBrand(string $value, array $cardBrands): ?CardBrand
    {
        $value = trim($value);

        if ($value === '') {
            return null;
        }

        $brand = $cardBrands[$this->normalizeCompact($value)] ?? null;

        if ($brand === null) {
            throw new InvalidArgumentException("bandeira \"{$value}\" não encontrada no catálogo de bandeiras.");
        }

        return $brand;
    }

    protected function parsePaymentMethod(string $value): CardPaymentMethod
    {
        $normalized = Str::lower(Str::ascii(trim($value)));

        if (str_contains($normalized, 'pix')) {
            return CardPaymentMethod::Pix;
        }

        if (str_contains($normalized, 'debito') || str_contains($normalized, 'debit')) {
            return CardPaymentMethod::Debit;
        }

        if (str_contains($normalized, 'credito') || str_contains($normalized, 'credit')) {
            return CardPaymentMethod::Credit;
        }

        throw new InvalidArgumentException("forma de recebimento \"{$value}\" inválida (use Crédito, Débito ou PIX).");
    }

    /**
     * @return array{0: int, 1: int}
     */
    protected function parseInstallments(string $installmentRaw, string $totalRaw): array
    {
        $installmentRaw = trim($installmentRaw);
        $totalRaw = trim($totalRaw);

        if (preg_match('/^(\d+)\s*\/\s*(\d+)$/', $installmentRaw, $matches) === 1) {
            $installment = (int) $matches[1];
            $total = (int) $matches[2];
        } else {
            $installment = $installmentRaw !== '' ? (int) preg_replace('/\D+/', '', $installmentRaw) : 1;
            $total = $totalRaw !== '' ? (int) preg_replace('/\D+/', '', $totalRaw) : max(1, $installment);
        }

        if ($installment < 1 || $total < 1 || $installment > $total) {
            throw new InvalidArgumentException('parcela inválida (use, por exemplo, 1/3).');
        }

        return [$installment, $total];
    }

    protected function parseDate(string $value): ?CarbonImmutable
    {
        $value = trim($value);

        if ($value === '') {
            return null;
        }

        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $value, $matches) === 1) {
            $value = "{$matches[3]}/{$matches[2]}/{$matches[1]}";
        }

        foreach (['d/m/Y H:i:s', 'd/m/Y H:i', 'd/m/Y', 'd/m/y H:i:s', 'd/m/y H:i', 'd/m/y', 'd-m-Y H:i:s', 'd-m-Y H:i', 'd-m-Y', 'Y/m/d H:i:s', 'Y/m/d H:i', 'Y/m/d'] as $format) {
            try {
                $date = CarbonImmutable::createFromFormat('!'.$format, $value);
            } catch (Throwable) {
                continue;
            }

            if ($date !== false && $date->format($format) === $value) {
                return $date->startOfDay();
            }
        }

        try {
            return CarbonImmutable::parse($value)->startOfDay();
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @param  list<?string>  $headerRow
     * @return array<string, int>
     */
    protected function mapHeaders(array $headerRow): array
    {
        $map = [];

        foreach ($headerRow as $index => $header) {
            $normalized = $this->normalizeName((string) $header);

            foreach ($this->headerAliases as $field => $aliases) {
                if (isset($map[$field])) {
                    continue;
                }

                if (in_array($normalized, $aliases, true)) {
                    $map[$field] = $index;
                    break;
                }
            }
        }

        return $map;
    }

    protected function normalizeCsvEncoding(string $content): string
    {
        if (str_starts_with($content, "\xFF\xFE")) {
            return mb_convert_encoding(substr($content, 2), 'UTF-8', 'UTF-16LE');
        }

        if (str_starts_with($content, "\xFE\xFF")) {
            return mb_convert_encoding(substr($content, 2), 'UTF-8', 'UTF-16BE');
        }

        return preg_replace('/^\xEF\xBB\xBF/', '', $content) ?? $content;
    }

    protected function looksLikeSpreadsheet(string $content): bool
    {
        return str_starts_with($content, "PK\x03\x04")
            || str_starts_with($content, "\xD0\xCF\x11\xE0");
    }

    protected function detectDelimiter(string $content): string
    {
        $lines = preg_split('/\r\n|\r|\n/', $content) ?: [];
        $sample = [];

        foreach ($lines as $line) {
            if (trim($line) === '') {
                continue;
            }

            $sample[] = $line;

            if (count($sample) >= 30) {
                break;
            }
        }

        $scores = [';' => 0, ',' => 0, "\t" => 0];

        foreach ($sample as $line) {
            $clean = preg_replace('/"(?:[^"]|"")*"/', '', $line) ?? $line;

            foreach (array_keys($scores) as $delimiter) {
                $scores[$delimiter] += substr_count($clean, $delimiter);
            }
        }

        if ($scores[';'] > 0 && $scores[';'] >= $scores[','] && $scores[';'] >= $scores["\t"]) {
            return ';';
        }

        if ($scores[','] > 0 && $scores[','] >= $scores["\t"]) {
            return ',';
        }

        return $scores["\t"] > 0 ? "\t" : ';';
    }

    protected function normalizeName(string $value): string
    {
        $value = Str::lower(Str::ascii(trim($value)));
        $value = preg_replace('/[^a-z0-9]+/', ' ', $value) ?? '';

        return trim($value);
    }

    protected function normalizeCompact(string $value): string
    {
        return preg_replace('/[^a-z0-9]+/', '', Str::lower(Str::ascii(trim($value)))) ?? '';
    }

    /**
     * @param  list<?string>  $row
     */
    protected function isEmptyRow(array $row): bool
    {
        foreach ($row as $value) {
            if (trim((string) $value) !== '') {
                return false;
            }
        }

        return true;
    }
}
