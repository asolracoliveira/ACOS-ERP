<?php

namespace App\Modules\Financeiro\Services\BankIntegration;

use App\Modules\Financeiro\Enums\BankEnvironment;
use App\Modules\Financeiro\Models\BankConnection;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class C6BankClient
{
    public const MAX_DAYS_PER_REQUEST = 30;

    public function fetchBalance(BankConnection $connection): array
    {
        $this->assertCredentials($connection);
        $base = $this->baseUrl($connection);

        return $this->withTlsFiles($connection, function (array $tlsOptions) use ($connection, $base): array {
            $token = $this->token($connection, $base, $tlsOptions);

            $response = Http::withOptions($tlsOptions)
                ->withToken($token)
                ->acceptJson()
                ->timeout(30)
                ->connectTimeout(10)
                ->get($base.'/v1/statement/balance');

            if (! $response->successful()) {
                throw new RuntimeException("Falha ao consultar saldo no Banco C6 (HTTP {$response->status()}).");
            }

            $data = $response->json();
            $data = is_array($data) ? $data : [];

            return [
                'available_cents' => $this->toCents($data['available'] ?? 0),
                'locked_cents' => $this->toCents($data['locked'] ?? 0),
                'future_cents' => $this->toCents($data['future'] ?? 0),
                'charges_cents' => $this->toCents($data['charges'] ?? 0),
            ];
        });
    }

    /**
     * @return list<array{external_id: string, transaction_date: string, amount_cents: int, balance_cents: null, description: string, counterparty_name: null, counterparty_document: null, category: ?string, raw_payload: array<string, mixed>}>
     */
    public function fetchStatement(BankConnection $connection, CarbonInterface $start, CarbonInterface $end): array
    {
        $this->assertCredentials($connection);

        $startDate = CarbonImmutable::instance($start)->startOfDay();
        $endDate = CarbonImmutable::instance($end)->startOfDay();

        if ($startDate->gt($endDate)) {
            throw new InvalidArgumentException('A data inicial do extrato não pode ser maior que a data final.');
        }

        $base = $this->baseUrl($connection);

        return $this->withTlsFiles($connection, function (array $tlsOptions) use ($connection, $base, $startDate, $endDate): array {
            $token = $this->token($connection, $base, $tlsOptions);
            $rows = [];
            $cursor = $startDate;

            while ($cursor->lte($endDate)) {
                $windowEnd = $cursor->addDays(self::MAX_DAYS_PER_REQUEST - 1);

                if ($windowEnd->gt($endDate)) {
                    $windowEnd = $endDate;
                }

                $response = Http::withOptions($tlsOptions)
                    ->withToken($token)
                    ->acceptJson()
                    ->timeout(30)
                    ->connectTimeout(10)
                    ->get($base.'/v1/statement/', [
                        'start_date' => $cursor->toDateString(),
                        'end_date' => $windowEnd->toDateString(),
                    ]);

                if (! $response->successful()) {
                    throw new RuntimeException("Falha ao consultar extrato no Banco C6 (HTTP {$response->status()}).");
                }

                $json = $response->json();
                $entries = is_array($json) ? ($json['entries'] ?? []) : [];

                foreach ($entries as $raw) {
                    if (is_array($raw)) {
                        $rows[] = $this->normalizeEntry($raw);
                    }
                }

                $cursor = $windowEnd->addDay();
            }

            return $rows;
        });
    }

    protected function token(BankConnection $connection, string $base, array $tlsOptions): string
    {
        $response = Http::withOptions($tlsOptions)
            ->acceptJson()
            ->asForm()
            ->timeout(30)
            ->connectTimeout(10)
            ->post($base.'/v1/auth/', [
                'grant_type' => 'client_credentials',
                'client_id' => (string) $connection->credential('client_id'),
                'client_secret' => (string) $connection->credential('client_secret'),
            ]);

        if (! $response->successful()) {
            throw new RuntimeException("Falha ao autenticar no Banco C6 (HTTP {$response->status()}).");
        }

        $token = $response->json('access_token');

        if (! is_string($token) || $token === '') {
            throw new RuntimeException('O Banco C6 não retornou um token de acesso válido.');
        }

        return $token;
    }

    protected function baseUrl(BankConnection $connection): string
    {
        return $connection->environment === BankEnvironment::Sandbox
            ? 'https://baas-api-sandbox.c6bank.info'
            : 'https://baas-api.c6bank.info';
    }

    /**
     * @param  array<string, mixed>  $raw
     * @return array{external_id: string, transaction_date: string, amount_cents: int, balance_cents: null, description: string, counterparty_name: null, counterparty_document: null, category: ?string, raw_payload: array<string, mixed>}
     */
    protected function normalizeEntry(array $raw): array
    {
        $operation = strtoupper(trim((string) ($raw['operation_type'] ?? $raw['operationType'] ?? '')));
        $isDebit = in_array($operation, ['OUTGOING', 'D', 'DEBIT', 'DEBITO', 'DÉBITO'], true);
        $amountCents = abs($this->toCents($raw['amount'] ?? 0));

        $reference = trim((string) ($raw['reference'] ?? ''));
        $externalId = $reference !== '' ? $reference : 'c6:'.hash('sha256', json_encode($raw, JSON_UNESCAPED_UNICODE));

        $dateSource = (string) ($raw['entry_date'] ?? $raw['entryDate'] ?? $raw['created_at'] ?? $raw['createdAt'] ?? '');

        $title = trim((string) ($raw['title'] ?? ''));
        $description = trim((string) ($raw['description'] ?? ''));
        $parts = [];

        if ($title !== '') {
            $parts[] = $title;
        }

        if ($description !== '' && $description !== $title) {
            $parts[] = $description;
        }

        $fullDescription = trim(implode(' — ', $parts));
        $transactionType = trim((string) ($raw['transaction_type'] ?? $raw['transactionType'] ?? ''));

        return [
            'external_id' => mb_substr($externalId, 0, 191),
            'transaction_date' => $this->parseDate($dateSource),
            'amount_cents' => $isDebit ? -$amountCents : $amountCents,
            'balance_cents' => null,
            'description' => mb_substr($fullDescription !== '' ? $fullDescription : 'Lançamento bancário', 0, 255),
            'counterparty_name' => null,
            'counterparty_document' => null,
            'category' => $transactionType !== '' ? mb_substr($transactionType, 0, 40) : null,
            'raw_payload' => $raw,
        ];
    }

    protected function toCents(mixed $value): int
    {
        if (is_int($value) || is_float($value) || is_string($value) || $value === null) {
            return Money::toCents($value);
        }

        return 0;
    }

    protected function parseDate(string $value): string
    {
        $candidate = substr(trim($value), 0, 10);

        try {
            return CarbonImmutable::parse($candidate)->toDateString();
        } catch (Throwable) {
            return CarbonImmutable::today()->toDateString();
        }
    }

    protected function assertCredentials(BankConnection $connection): void
    {
        foreach (['client_id', 'client_secret', 'certificate', 'private_key'] as $key) {
            if (blank($connection->credential($key))) {
                throw new InvalidArgumentException("Credencial ausente para a conexão bancária: {$key}.");
            }
        }
    }

    /**
     * @template T
     *
     * @param  callable(array{cert: string, ssl_key: string}): T  $callback
     * @return T
     */
    protected function withTlsFiles(BankConnection $connection, callable $callback): mixed
    {
        $certPath = tempnam(sys_get_temp_dir(), 'c6_cert_');
        $keyPath = tempnam(sys_get_temp_dir(), 'c6_key_');

        if ($certPath === false || $keyPath === false) {
            throw new RuntimeException('Não foi possível preparar os arquivos temporários de certificado.');
        }

        file_put_contents($certPath, (string) $connection->credential('certificate'));
        file_put_contents($keyPath, (string) $connection->credential('private_key'));
        chmod($certPath, 0600);
        chmod($keyPath, 0600);

        try {
            return $callback(['cert' => $certPath, 'ssl_key' => $keyPath]);
        } finally {
            @unlink($certPath);
            @unlink($keyPath);
        }
    }
}
