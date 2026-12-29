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

class InterBankClient
{
    public function fetchBalance(BankConnection $connection): array
    {
        $this->assertCredentials($connection);
        $base = $this->baseUrl($connection);

        return $this->withTlsFiles($connection, function (array $tlsOptions) use ($connection, $base): array {
            $token = $this->token($connection, $base, $tlsOptions);

            $response = Http::withOptions($tlsOptions)
                ->withToken($token)
                ->acceptJson()
                ->get($base.'/banking/v2/saldo');

            if (! $response->successful()) {
                throw new RuntimeException("Falha ao consultar saldo no Banco Inter (HTTP {$response->status()}).");
            }

            $data = $response->json();

            return [
                'available_cents' => Money::toCents($data['disponivel'] ?? 0),
                'blocked_cheque_cents' => Money::toCents($data['bloqueadoCheque'] ?? 0),
                'blocked_judicial_cents' => Money::toCents($data['bloqueadoJudicialmente'] ?? 0),
                'blocked_administrative_cents' => Money::toCents($data['bloqueadoAdministrativo'] ?? 0),
                'limit_cents' => Money::toCents($data['limite'] ?? 0),
            ];
        });
    }

    /**
     * @return list<array{external_id: string, transaction_date: string, amount_cents: int, balance_cents: null, description: string, counterparty_name: ?string, counterparty_document: ?string, category: ?string, raw_payload: array<string, mixed>}>
     */
    public function fetchStatement(BankConnection $connection, CarbonInterface $start, CarbonInterface $end): array
    {
        $this->assertCredentials($connection);

        $startDate = CarbonImmutable::instance($start)->startOfDay();
        $endDate = CarbonImmutable::instance($end)->startOfDay();

        if ($startDate->gt($endDate)) {
            throw new InvalidArgumentException('A data inicial do extrato não pode ser maior que a data final.');
        }

        if ($startDate->diffInDays($endDate) + 1 > 90) {
            throw new InvalidArgumentException('O Banco Inter permite consultar no máximo 90 dias de extrato por vez.');
        }

        $base = $this->baseUrl($connection);

        return $this->withTlsFiles($connection, function (array $tlsOptions) use ($connection, $base, $startDate, $endDate): array {
            $token = $this->token($connection, $base, $tlsOptions);
            $rows = [];
            $page = 0;
            $totalPages = 1;

            do {
                $response = Http::withOptions($tlsOptions)
                    ->withToken($token)
                    ->acceptJson()
                    ->get($base.'/banking/v2/extrato/completo', [
                        'dataInicio' => $startDate->toDateString(),
                        'dataFim' => $endDate->toDateString(),
                        'pagina' => $page,
                        'tamanhoPagina' => 100,
                    ]);

                if (! $response->successful()) {
                    throw new RuntimeException("Falha ao consultar extrato no Banco Inter (HTTP {$response->status()}).");
                }

                $json = $response->json();
                $items = is_array($json) ? ($json['transacoes'] ?? []) : [];
                $totalPages = (int) ($json['totalPaginas'] ?? 1);

                foreach ($items as $raw) {
                    if (is_array($raw)) {
                        $rows[] = $this->normalizeTransaction($raw);
                    }
                }

                $page++;
            } while ($page < $totalPages && $page < 100);

            return $rows;
        });
    }

    protected function token(BankConnection $connection, string $base, array $tlsOptions): string
    {
        $response = Http::withOptions($tlsOptions)
            ->acceptJson()
            ->asForm()
            ->post($base.'/oauth/v2/token', [
                'grant_type' => 'client_credentials',
                'client_id' => (string) $connection->credential('client_id'),
                'client_secret' => (string) $connection->credential('client_secret'),
                'scope' => 'extrato.read',
            ]);

        if (! $response->successful()) {
            throw new RuntimeException("Falha ao autenticar no Banco Inter (HTTP {$response->status()}).");
        }

        $token = $response->json('access_token');

        if (! is_string($token) || $token === '') {
            throw new RuntimeException('O Banco Inter não retornou um token de acesso válido.');
        }

        return $token;
    }

    protected function baseUrl(BankConnection $connection): string
    {
        return $connection->environment === BankEnvironment::Sandbox
            ? 'https://cdpj-sandbox.partners.uatinter.co'
            : 'https://cdpj.partners.bancointer.com.br';
    }

    /**
     * @param  array<string, mixed>  $raw
     * @return array{external_id: string, transaction_date: string, amount_cents: int, balance_cents: null, description: string, counterparty_name: ?string, counterparty_document: ?string, category: ?string, raw_payload: array<string, mixed>}
     */
    protected function normalizeTransaction(array $raw): array
    {
        $isDebit = strtoupper((string) ($raw['tipoOperacao'] ?? 'C')) === 'D';
        $amountCents = abs(Money::toCents((string) ($raw['valor'] ?? '0')));
        $details = is_array($raw['detalhes'] ?? null) ? $raw['detalhes'] : [];

        $title = trim((string) ($raw['titulo'] ?? ''));
        $description = trim((string) ($raw['descricao'] ?? ''));
        $fullDescription = trim(implode(' — ', array_values(array_filter([$title, $description], fn (string $value): bool => $value !== ''))));
        $dateSource = (string) ($raw['dataTransacao'] ?? $raw['dataEfetivacao'] ?? $raw['dataInclusao'] ?? '');

        $counterpartyName = $this->firstFilled($isDebit
            ? [$details['nomeRecebedor'] ?? null, $details['nomeEmpresaRecebedor'] ?? null, $details['nomePagador'] ?? null, $details['nomeEmpresaPagador'] ?? null]
            : [$details['nomePagador'] ?? null, $details['nomeEmpresaPagador'] ?? null, $details['nomeRecebedor'] ?? null, $details['nomeEmpresaRecebedor'] ?? null]);

        $counterpartyDocument = $this->firstFilled($isDebit
            ? [$details['cpfCnpjRecebedor'] ?? null, $details['cpfCnpjPagador'] ?? null]
            : [$details['cpfCnpjPagador'] ?? null, $details['cpfCnpjRecebedor'] ?? null]);

        $externalId = trim((string) ($raw['idTransacao'] ?? ''));

        if ($externalId === '') {
            $externalId = 'inter:'.hash('sha256', json_encode($raw, JSON_UNESCAPED_UNICODE));
        }

        return [
            'external_id' => mb_substr($externalId, 0, 191),
            'transaction_date' => $this->parseDate($dateSource),
            'amount_cents' => $isDebit ? -$amountCents : $amountCents,
            'balance_cents' => null,
            'description' => mb_substr($fullDescription !== '' ? $fullDescription : 'Lançamento bancário', 0, 255),
            'counterparty_name' => $counterpartyName !== null ? mb_substr($counterpartyName, 0, 255) : null,
            'counterparty_document' => $counterpartyDocument !== null ? mb_substr(preg_replace('/\D+/', '', $counterpartyDocument) ?? '', 0, 30) : null,
            'category' => filled($raw['tipoTransacao'] ?? null) ? mb_substr((string) $raw['tipoTransacao'], 0, 40) : null,
            'raw_payload' => $raw,
        ];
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

    /**
     * @param  list<mixed>  $values
     */
    protected function firstFilled(array $values): ?string
    {
        foreach ($values as $value) {
            if (is_string($value) && trim($value) !== '') {
                return trim($value);
            }
        }

        return null;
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
        $certPath = tempnam(sys_get_temp_dir(), 'inter_cert_');
        $keyPath = tempnam(sys_get_temp_dir(), 'inter_key_');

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
