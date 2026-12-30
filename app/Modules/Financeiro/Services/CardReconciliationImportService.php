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
        'acquirer' => ['adquirente', 'acquirer', 'operadora', 'credenciadora'],
        'sale_number' => ['venda', 'venda numero', 'numero venda', 'numero da venda', 'sale', 'sale number', 'nsu'],
        'payment_method' => ['forma de recebimento', 'forma recebimento', 'forma de pagamento', 'forma pagamento', 'modalidade', 'tipo', 'payment method'],
        'card_brand' => ['bandeira', 'bandeira do cartao', 'bandeira cartao', 'card brand', 'card_brand', 'brand', 'rede', 'scheme'],
        'emission_date' => ['emissao', 'data de emissao', 'data emissao', 'data da venda', 'data venda', 'emission date', 'emission_date'],
        'due_date' => ['vencimento', 'data de vencimento', 'data vencimento', 'due date', 'due_date'],
        'installment' => ['parcela', 'parcelas', 'installment', 'installment number'],
        'total_installments' => ['total de parcelas', 'total parcelas', 'total installments', 'total_installments'],
        'compensation_date' => ['compensacao', 'data de compensacao', 'data compensacao', 'compensation date', 'compensation_date'],
        'gross_amount' => ['valor bruto', 'bruto', 'valor da venda', 'valor venda', 'valor', 'gross', 'gross amount', 'gross_amount'],
        'fee_amount' => ['taxa', 'taxa real', 'taxa cobrada', 'valor da taxa', 'valor taxa', 'fee', 'fee amount', 'fee_amount', 'desconto', 'mdr'],
        'net_amount' => ['valor liquido', 'valor liquido a receber', 'liquido', 'valor recebido', 'net', 'net amount', 'net_amount'],
        'notes' => ['observacoes', 'observacao', 'notas', 'notes', 'descricao'],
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
     * @return array{imported: int, duplicates: int, errors: list<string>}
     */
    public function importCsv(Company $company, string $content, ?User $user = null): array
    {
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content) ?? $content;

        if (trim($content) === '') {
            throw new InvalidArgumentException('Arquivo CSV vazio.');
        }

        $delimiter = $this->detectDelimiter($content);
        $stream = fopen('php://temp', 'r+');

        if ($stream === false) {
            throw new InvalidArgumentException('Não foi possível ler o arquivo CSV.');
        }

        fwrite($stream, $content);
        rewind($stream);

        $headerRow = fgetcsv($stream, 0, $delimiter);

        if (! is_array($headerRow) || $headerRow === [null]) {
            fclose($stream);
            throw new InvalidArgumentException('Arquivo CSV sem cabeçalho.');
        }

        $headerMap = $this->mapHeaders($headerRow);
        $missing = [];

        foreach (['acquirer' => 'Adquirente', 'payment_method' => 'Forma de recebimento', 'emission_date' => 'Emissão', 'due_date' => 'Vencimento', 'gross_amount' => 'Valor bruto'] as $field => $label) {
            if (! array_key_exists($field, $headerMap)) {
                $missing[] = $label;
            }
        }

        if (! array_key_exists('fee_amount', $headerMap) && ! array_key_exists('net_amount', $headerMap)) {
            $missing[] = 'Taxa ou Valor líquido';
        }

        if ($missing !== []) {
            fclose($stream);
            throw new InvalidArgumentException('Colunas obrigatórias ausentes no CSV: '.implode(', ', $missing).'.');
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
        $errors = [];
        $line = 1;

        while (($row = fgetcsv($stream, 0, $delimiter)) !== false) {
            $line++;

            if (! is_array($row) || $this->isEmptyRow($row)) {
                continue;
            }

            try {
                $acquired = $this->parseRow($row, $headerMap, $acquirers, $cardBrands, $user);

                $record = CardReconciliation::query()->firstOrCreate(
                    [
                        'company_id' => $company->getKey(),
                        'external_reference' => $acquired['external_reference'],
                    ],
                    $acquired['attributes'],
                );

                if ($record->wasRecentlyCreated) {
                    $imported++;
                } else {
                    $duplicates++;
                }
            } catch (InvalidArgumentException $exception) {
                $errors[] = "Linha {$line}: {$exception->getMessage()}";
            } catch (Throwable $exception) {
                $errors[] = "Linha {$line}: não foi possível importar o lançamento.";
            }
        }

        fclose($stream);

        return [
            'imported' => $imported,
            'duplicates' => $duplicates,
            'errors' => $errors,
        ];
    }

    /**
     * @param  list<?string>  $row
     * @param  array<string, int>  $headerMap
     * @param  array<string, Acquirer>  $acquirers
     * @param  array<string, CardBrand>  $cardBrands
     * @return array{external_reference: string, attributes: array<string, mixed>}
     */
    protected function parseRow(array $row, array $headerMap, array $acquirers, array $cardBrands, ?User $user = null): array
    {
        $value = function (string $field) use ($row, $headerMap): string {
            if (! array_key_exists($field, $headerMap)) {
                return '';
            }

            return trim((string) ($row[$headerMap[$field]] ?? ''));
        };

        $acquirerName = $value('acquirer');
        $acquirer = $acquirers[$this->normalizeName($acquirerName)] ?? null;

        if ($acquirer === null) {
            throw new InvalidArgumentException("adquirente \"{$acquirerName}\" não configurado nesta empresa.");
        }

        $method = $this->parsePaymentMethod($value('payment_method'));

        $cardBrand = $this->resolveCardBrand($value('card_brand'), $cardBrands);

        $emissionDate = $this->parseDate($value('emission_date'));

        if ($emissionDate === null) {
            throw new InvalidArgumentException('data de emissão inválida.');
        }

        $dueDate = $this->parseDate($value('due_date'));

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
            $feeCents = Money::toCents($feeRaw);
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
        $notes = $value('notes');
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

        $attributes = [
            'acquirer_id' => $acquirer->getKey(),
            'card_brand_id' => $cardBrand?->getKey(),
            'sale_number' => $saleNumber !== '' ? mb_substr($saleNumber, 0, 40) : null,
            'payment_method' => $method->value,
            'emission_date' => $emissionDate->toDateString(),
            'due_date' => $dueDate->toDateString(),
            'installment_number' => $installmentNumber,
            'total_installments' => $totalInstallments,
            'compensation_date' => $compensationDate?->toDateString(),
            'gross_amount_cents' => $grossCents,
            'fee_amount_cents' => $feeCents,
            'net_amount_cents' => $grossCents - $feeCents,
            'status' => $compensationDate !== null
                ? CardReconciliationStatus::Reconciled->value
                : CardReconciliationStatus::Pending->value,
            'reconciled_at' => $compensationDate !== null ? now() : null,
            'reconciled_by' => $compensationDate !== null ? $user?->getKey() : null,
            'notes' => $notes !== '' ? mb_substr($notes, 0, 2000) : null,
        ];

        return [
            'external_reference' => $reference,
            'attributes' => $attributes,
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

        foreach (['d/m/Y', 'd/m/y', 'd-m-Y', 'Y/m/d'] as $format) {
            $date = CarbonImmutable::createFromFormat('!'.$format, $value);

            if ($date !== false && $date->format($format) === $value) {
                return $date;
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

    protected function detectDelimiter(string $content): string
    {
        $firstLine = strtok($content, "\r\n");

        if ($firstLine === false) {
            return ';';
        }

        $semicolons = substr_count($firstLine, ';');
        $commas = substr_count($firstLine, ',');
        $tabs = substr_count($firstLine, "\t");

        if ($semicolons >= $commas && $semicolons >= $tabs) {
            return ';';
        }

        return $tabs > $commas ? "\t" : ',';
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
