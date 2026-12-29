<?php

namespace App\Modules\Financeiro\Services\BankIntegration;

use App\Modules\Financeiro\Enums\BankConnectionStatus;
use App\Modules\Financeiro\Enums\BankIntegrationProvider;
use App\Modules\Financeiro\Enums\BankStatementImportStatus;
use App\Modules\Financeiro\Models\BankConnection;
use App\Modules\Financeiro\Models\BankStatementImport;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use InvalidArgumentException;
use Throwable;

class BankSyncService
{
    public function __construct(
        protected InterBankClient $interClient,
        protected BankStatementImportService $importer,
    ) {}

    public function sync(BankConnection $connection, ?CarbonInterface $start = null, ?CarbonInterface $end = null): BankStatementImport
    {
        if ($connection->provider !== BankIntegrationProvider::InterApi) {
            throw new InvalidArgumentException('A sincronização automática está disponível apenas para conexões Banco Inter — API Banking.');
        }

        $account = $connection->financialAccount;

        if ($account === null) {
            throw new InvalidArgumentException('Vincule uma conta financeira à conexão antes de sincronizar.');
        }

        $endDate = $end === null ? CarbonImmutable::today() : CarbonImmutable::instance($end);
        $startDate = $start === null
            ? CarbonImmutable::instance($connection->last_synced_at ?? CarbonImmutable::today()->subDays(30))->startOfDay()
            : CarbonImmutable::instance($start);

        if ($startDate->gt($endDate)) {
            [$startDate, $endDate] = [$endDate, $startDate];
        }

        try {
            $balance = $this->interClient->fetchBalance($connection);
            $transactions = $this->interClient->fetchStatement($connection, $startDate, $endDate);

            $import = $transactions === []
                ? BankStatementImport::create([
                    'company_id' => $connection->company_id,
                    'financial_account_id' => $account->getKey(),
                    'bank_connection_id' => $connection->getKey(),
                    'provider' => BankIntegrationProvider::InterApi->value,
                    'period_start' => $startDate->toDateString(),
                    'period_end' => $endDate->toDateString(),
                    'imported_count' => 0,
                    'duplicate_count' => 0,
                    'status' => BankStatementImportStatus::Completed->value,
                    'created_by' => auth()->id(),
                ])
                : $this->importer->importTransactions(
                    $account,
                    BankIntegrationProvider::InterApi,
                    $transactions,
                    [
                        'filename' => null,
                        'period_start' => $startDate->toDateString(),
                        'period_end' => $endDate->toDateString(),
                    ],
                    $connection,
                    auth()->user(),
                );

            $connection->update([
                'status' => BankConnectionStatus::Active->value,
                'last_synced_at' => now(),
                'last_balance_cents' => $balance['available_cents'] ?? null,
                'last_error' => null,
            ]);

            return $import;
        } catch (Throwable $exception) {
            $message = mb_substr($exception->getMessage(), 0, 1000);

            $connection->update([
                'status' => BankConnectionStatus::Error->value,
                'last_error' => $message,
            ]);

            BankStatementImport::create([
                'company_id' => $connection->company_id,
                'financial_account_id' => $account->getKey(),
                'bank_connection_id' => $connection->getKey(),
                'provider' => BankIntegrationProvider::InterApi->value,
                'period_start' => $startDate->toDateString(),
                'period_end' => $endDate->toDateString(),
                'imported_count' => 0,
                'duplicate_count' => 0,
                'status' => BankStatementImportStatus::Failed->value,
                'error' => $message,
                'created_by' => auth()->id(),
            ]);

            throw $exception;
        }
    }
}
