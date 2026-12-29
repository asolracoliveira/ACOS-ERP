<?php

namespace App\Modules\Financeiro\Services\BankIntegration;

use App\Models\User;
use App\Modules\Financeiro\Enums\BankIntegrationProvider;
use App\Modules\Financeiro\Enums\BankStatementImportStatus;
use App\Modules\Financeiro\Enums\BankTransactionStatus;
use App\Modules\Financeiro\Models\BankConnection;
use App\Modules\Financeiro\Models\BankStatementImport;
use App\Modules\Financeiro\Models\BankTransaction;
use App\Modules\Financeiro\Models\FinancialAccount;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Throwable;

class BankStatementImportService
{
    public function importOfx(
        FinancialAccount $account,
        string $content,
        string $filename,
        ?User $user = null,
        ?BankConnection $connection = null,
    ): BankStatementImport {
        $transactions = $this->parseOfx($content);

        return $this->importTransactions(
            $account,
            BankIntegrationProvider::Ofx,
            $transactions,
            ['filename' => $filename],
            $connection,
            $user,
        );
    }

    public function importCsv(
        FinancialAccount $account,
        string $content,
        string $filename,
        ?User $user = null,
        ?BankConnection $connection = null,
    ): BankStatementImport {
        $transactions = $this->parseCsv($content);

        return $this->importTransactions(
            $account,
            BankIntegrationProvider::Csv,
            $transactions,
            ['filename' => $filename],
            $connection,
            $user,
        );
    }

    /**
     * @param  list<array{external_id: string, transaction_date: string, amount_cents: int, balance_cents?: int|null, description: string, counterparty_name?: ?string, counterparty_document?: ?string, category?: ?string, raw_payload?: array<string, mixed>}>  $transactions
     * @param  array{filename?: ?string, period_start?: ?string, period_end?: ?string}  $meta
     */
    public function importTransactions(
        FinancialAccount $account,
        BankIntegrationProvider $provider,
        array $transactions,
        array $meta = [],
        ?BankConnection $connection = null,
        ?User $user = null,
    ): BankStatementImport {
        if ($transactions === []) {
            throw new InvalidArgumentException('Nenhum lançamento bancário encontrado para importar.');
        }

        $dates = collect($transactions)->pluck('transaction_date')->filter()->sort()->values();
        $periodStart = $meta['period_start'] ?? $dates->first();
        $periodEnd = $meta['period_end'] ?? $dates->last();

        return DB::transaction(function () use ($account, $provider, $transactions, $meta, $connection, $user, $periodStart, $periodEnd): BankStatementImport {
            $import = BankStatementImport::create([
                'company_id' => $account->company_id,
                'financial_account_id' => $account->getKey(),
                'bank_connection_id' => $connection?->getKey(),
                'provider' => $provider->value,
                'filename' => $meta['filename'] ?? null,
                'period_start' => $periodStart,
                'period_end' => $periodEnd,
                'imported_count' => 0,
                'duplicate_count' => 0,
                'status' => BankStatementImportStatus::Completed->value,
                'created_by' => $user?->getKey() ?? auth()->id(),
            ]);

            $imported = 0;
            $duplicates = 0;

            foreach ($transactions as $transaction) {
                $externalId = trim((string) ($transaction['external_id'] ?? ''));

                if ($externalId === '') {
                    throw new InvalidArgumentException('Lançamento sem identificador externo.');
                }

                $transactionDate = (string) ($transaction['transaction_date'] ?? '');
                CarbonImmutable::parse($transactionDate);

                $model = BankTransaction::query()->firstOrCreate(
                    [
                        'company_id' => $account->company_id,
                        'financial_account_id' => $account->getKey(),
                        'provider' => $provider->value,
                        'external_id' => mb_substr($externalId, 0, 191),
                    ],
                    [
                        'bank_connection_id' => $connection?->getKey(),
                        'bank_statement_import_id' => $import->getKey(),
                        'transaction_date' => $transactionDate,
                        'amount_cents' => (int) ($transaction['amount_cents'] ?? 0),
                        'balance_cents' => $transaction['balance_cents'] ?? null,
                        'description' => mb_substr((string) ($transaction['description'] ?? 'Lançamento bancário'), 0, 255),
                        'counterparty_name' => filled($transaction['counterparty_name'] ?? null) ? mb_substr((string) $transaction['counterparty_name'], 0, 255) : null,
                        'counterparty_document' => filled($transaction['counterparty_document'] ?? null) ? mb_substr((string) $transaction['counterparty_document'], 0, 30) : null,
                        'category' => filled($transaction['category'] ?? null) ? mb_substr((string) $transaction['category'], 0, 40) : null,
                        'raw_payload' => $transaction['raw_payload'] ?? null,
                        'status' => BankTransactionStatus::Pending->value,
                    ],
                );

                if ($model->wasRecentlyCreated) {
                    $imported++;
                } else {
                    $duplicates++;
                }
            }

            $import->update([
                'imported_count' => $imported,
                'duplicate_count' => $duplicates,
                'period_start' => $periodStart,
                'period_end' => $periodEnd,
            ]);

            return $import->refresh();
        });
    }

    /**
     * @return list<array{external_id: string, transaction_date: string, amount_cents: int, balance_cents: null, description: string, counterparty_name: null, counterparty_document: null, category: ?string, raw_payload: array<string, mixed>}>
     */
    protected function parseOfx(string $content): array
    {
        if (stripos($content, '<STMTTRN>') === false && stripos($content, '<STMTTRN ') === false) {
            throw new InvalidArgumentException('Arquivo OFX inválido ou sem transações.');
        }

        preg_match_all('/<STMTTRN\b[^>]*>(.*?)<\/STMTTRN>/is', $content, $matches);

        $rows = [];

        foreach ($matches[1] as $block) {
            $type = $this->ofxField($block, 'TRNTYPE');
            $dateRaw = $this->ofxField($block, 'DTPOSTED');
            $amountRaw = $this->ofxField($block, 'TRNAMT');
            $fitId = $this->ofxField($block, 'FITID');
            $name = $this->ofxField($block, 'NAME');
            $memo = $this->ofxField($block, 'MEMO');

            if ($amountRaw === null || $amountRaw === '') {
                continue;
            }

            $date = $this->parseOfxDate($dateRaw);
            $amountCents = Money::toCents($amountRaw);
            $parts = [];

            if (filled($name)) {
                $parts[] = $name;
            }

            if (filled($memo) && $memo !== $name) {
                $parts[] = $memo;
            }

            $description = trim(implode(' — ', $parts));
            $description = $description !== '' ? $description : (string) ($type ?? 'Lançamento OFX');

            $rows[] = [
                'external_id' => filled($fitId) ? (string) $fitId : 'ofx:'.hash('sha256', $block),
                'transaction_date' => $date,
                'amount_cents' => $amountCents,
                'balance_cents' => null,
                'description' => $description,
                'counterparty_name' => null,
                'counterparty_document' => null,
                'category' => $type,
                'raw_payload' => [
                    'TRNTYPE' => $type,
                    'DTPOSTED' => $dateRaw,
                    'TRNAMT' => $amountRaw,
                    'FITID' => $fitId,
                    'NAME' => $name,
                    'MEMO' => $memo,
                ],
            ];
        }

        if ($rows === []) {
            throw new InvalidArgumentException('Nenhuma transação encontrada no arquivo OFX.');
        }

        return $rows;
    }

    protected function ofxField(string $block, string $tag): ?string
    {
        if (preg_match('/<'.preg_quote($tag, '/').'>([^<\r\n]*)/i', $block, $match)) {
            $value = trim($match[1]);

            return $value !== '' ? $value : null;
        }

        return null;
    }

    protected function parseOfxDate(?string $raw): string
    {
        $digits = preg_replace('/\D+/', '', (string) $raw) ?? '';

        if (strlen($digits) >= 8) {
            try {
                return CarbonImmutable::createFromFormat('Ymd', substr($digits, 0, 8))->toDateString();
            } catch (Throwable) {
                // fallback below
            }
        }

        throw new InvalidArgumentException('Data inválida em um lançamento do extrato OFX.');
    }

    /**
     * @return list<array{external_id: string, transaction_date: string, amount_cents: int, balance_cents: null, description: string, counterparty_name: null, counterparty_document: null, category: ?string, raw_payload: array<string, mixed>}>
     */
    protected function parseCsv(string $content): array
    {
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content) ?? $content;
        $lines = preg_split('/\r\n|\n|\r/', trim($content)) ?: [];
        $lines = array_values(array_filter($lines, fn (string $line): bool => trim($line) !== ''));

        if (count($lines) < 2) {
            throw new InvalidArgumentException('Arquivo CSV vazio ou sem cabeçalho/linhas.');
        }

        $first = $lines[0];
        $delimiter = substr_count($first, ';') >= substr_count($first, ',') ? ';' : ',';
        $headers = array_map(fn (?string $header): string => $this->normalizeHeader((string) $header), str_getcsv($first, $delimiter));
        $index = [];

        foreach ($headers as $column => $header) {
            $index[$header] = $column;
        }

        $dateColumn = $this->firstColumn($index, ['data', 'date', 'data_transacao', 'data_lancamento', 'data_movimento']);
        $descriptionColumn = $this->firstColumn($index, ['descricao', 'description', 'historico', 'titulo', 'lancamento', 'memo']);
        $amountColumn = $this->firstColumn($index, ['valor', 'amount', 'value', 'valor_r', 'valor_brl']);
        $typeColumn = $this->firstColumn($index, ['tipo', 'type']);
        $idColumn = $this->firstColumn($index, ['id', 'fitid', 'external_id', 'identificador']);

        if ($dateColumn === null || $descriptionColumn === null || $amountColumn === null) {
            throw new InvalidArgumentException('O CSV precisa ter colunas de data, descrição e valor (ex.: Data;Descrição;Valor).');
        }

        $rows = [];
        $occurrences = [];

        foreach (array_slice($lines, 1) as $line) {
            $columns = str_getcsv($line, $delimiter);
            $dateRaw = trim((string) ($columns[$dateColumn] ?? ''));
            $description = trim((string) ($columns[$descriptionColumn] ?? ''));
            $amountRaw = trim((string) ($columns[$amountColumn] ?? ''));

            if ($dateRaw === '' && $description === '' && $amountRaw === '') {
                continue;
            }

            if ($dateRaw === '' || $amountRaw === '') {
                continue;
            }

            $date = $this->parseCsvDate($dateRaw);
            $amountCents = Money::toCents($amountRaw);
            $type = $typeColumn !== null ? $this->normalizeHeader((string) ($columns[$typeColumn] ?? '')) : '';

            if ($amountCents > 0 && in_array($type, ['d', 'debito', 'debit', 'saida'], true)) {
                $amountCents *= -1;
            } elseif ($amountCents < 0 && in_array($type, ['c', 'credito', 'credit', 'entrada'], true)) {
                $amountCents = abs($amountCents);
            }

            $base = implode('|', [$date, $amountCents, $description]);
            $occurrence = ($occurrences[$base] ?? 0) + 1;
            $occurrences[$base] = $occurrence;
            $externalId = $idColumn !== null ? trim((string) ($columns[$idColumn] ?? '')) : '';
            $externalId = $externalId !== '' ? $externalId : 'csv:'.hash('sha256', $base.'|'.$occurrence);

            $rows[] = [
                'external_id' => $externalId,
                'transaction_date' => $date,
                'amount_cents' => $amountCents,
                'balance_cents' => null,
                'description' => $description !== '' ? $description : 'Lançamento importado',
                'counterparty_name' => null,
                'counterparty_document' => null,
                'category' => $type !== '' ? mb_substr($type, 0, 40) : null,
                'raw_payload' => array_combine($headers, array_pad($columns, count($headers), null)) ?: [],
            ];
        }

        if ($rows === []) {
            throw new InvalidArgumentException('Nenhuma transação encontrada no arquivo CSV.');
        }

        return $rows;
    }

    protected function parseCsvDate(string $value): string
    {
        $formats = ['Y-m-d', 'd/m/Y', 'd-m-Y', 'Y/m/d', 'd.m.Y'];

        foreach ($formats as $format) {
            try {
                $date = CarbonImmutable::createFromFormat('!'.$format, $value);

                if ($date !== false && $date->format($format) === $value) {
                    return $date->toDateString();
                }
            } catch (Throwable) {
                continue;
            }
        }

        try {
            return CarbonImmutable::parse($value)->toDateString();
        } catch (Throwable) {
            throw new InvalidArgumentException("Data inválida no CSV: {$value}");
        }
    }

    protected function normalizeHeader(string $header): string
    {
        $header = Str::ascii(trim($header));
        $header = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '_', $header) ?? $header);

        return trim($header, '_');
    }

    /**
     * @param  array<string, int>  $index
     * @param  list<string>  $candidates
     */
    protected function firstColumn(array $index, array $candidates): ?int
    {
        foreach ($candidates as $candidate) {
            if (array_key_exists($candidate, $index)) {
                return $index[$candidate];
            }
        }

        foreach ($index as $header => $column) {
            foreach ($candidates as $candidate) {
                if (str_contains($header, $candidate)) {
                    return $column;
                }
            }
        }

        return null;
    }
}
