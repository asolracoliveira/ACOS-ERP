<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Core\Enums\CompanyRole;
use App\Modules\Core\Models\Company;
use App\Modules\Core\Models\Customer;
use App\Modules\Core\Models\Supplier;
use App\Modules\Financeiro\Enums\BankConnectionStatus;
use App\Modules\Financeiro\Enums\BankEnvironment;
use App\Modules\Financeiro\Enums\BankInstitution;
use App\Modules\Financeiro\Enums\BankIntegrationProvider;
use App\Modules\Financeiro\Enums\BankTransactionStatus;
use App\Modules\Financeiro\Enums\FinancialAccountType;
use App\Modules\Financeiro\Enums\FinancialEntryDirection;
use App\Modules\Financeiro\Filament\Resources\BankConnectionResource;
use App\Modules\Financeiro\Filament\Resources\BankConnectionResource\Pages\CreateBankConnection;
use App\Modules\Financeiro\Filament\Resources\BankConnectionResource\Pages\EditBankConnection;
use App\Modules\Financeiro\Filament\Resources\BankConnectionResource\Pages\ListBankConnections;
use App\Modules\Financeiro\Filament\Resources\BankTransactionResource\Pages\ListBankTransactions;
use App\Modules\Financeiro\Models\Bank;
use App\Modules\Financeiro\Models\BankConnection;
use App\Modules\Financeiro\Models\BankStatementImport;
use App\Modules\Financeiro\Models\BankTransaction;
use App\Modules\Financeiro\Models\ChartOfAccount;
use App\Modules\Financeiro\Models\FinancialAccount;
use App\Modules\Financeiro\Models\PaymentMethod;
use App\Modules\Financeiro\Policies\BankConnectionPolicy;
use App\Modules\Financeiro\Policies\BankTransactionPolicy;
use App\Modules\Financeiro\Policies\FinancialAccountPolicy;
use App\Modules\Financeiro\Services\BankIntegration\BankReconciliationService;
use App\Modules\Financeiro\Services\BankIntegration\BankStatementImportService;
use App\Modules\Financeiro\Services\BankIntegration\BankSyncService;
use App\Modules\Financeiro\Services\FinancialEntryService;
use App\Modules\Financeiro\Services\FinancialSettlementService;
use Carbon\CarbonImmutable;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;

class BankIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_inter_sync_fetches_balance_and_statement_and_deduplicates(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $this->actingAs($user);

        $account = $this->financialAccount($company, 'Inter PJ');
        $connection = $this->interConnection($account);

        Http::fake([
            'https://cdpj.partners.bancointer.com.br/oauth/v2/token' => Http::response([
                'access_token' => 'fake-token',
                'expires_in' => 3600,
                'token_type' => 'Bearer',
            ]),
            'https://cdpj.partners.bancointer.com.br/banking/v2/saldo' => Http::response([
                'disponivel' => 1234.56,
                'bloqueadoCheque' => 10.00,
                'bloqueadoJudicialmente' => 0,
                'bloqueadoAdministrativo' => 0,
                'limite' => 5000,
            ]),
            'https://cdpj.partners.bancointer.com.br/banking/v2/extrato/completo*' => Http::response([
                'totalPaginas' => 1,
                'totalElementos' => 2,
                'transacoes' => [
                    [
                        'idTransacao' => 'tx-credit-1',
                        'dataTransacao' => '2026-12-28',
                        'tipoTransacao' => 'PIX',
                        'tipoOperacao' => 'C',
                        'valor' => '150.00',
                        'titulo' => 'Pix recebido',
                        'descricao' => 'Cliente Exemplo',
                        'detalhes' => [
                            'nomePagador' => 'Cliente Exemplo',
                            'cpfCnpjPagador' => '12.345.678/0001-99',
                        ],
                    ],
                    [
                        'idTransacao' => 'tx-debit-1',
                        'dataTransacao' => '2026-12-27',
                        'tipoTransacao' => 'PAG',
                        'tipoOperacao' => 'D',
                        'valor' => '50.00',
                        'titulo' => 'Pagamento efetuado',
                        'descricao' => 'Boleto energia',
                        'detalhes' => [
                            'nomeRecebedor' => 'Energia SA',
                            'cpfCnpjRecebedor' => '98.765.432/0001-11',
                        ],
                    ],
                ],
            ]),
        ]);

        $service = app(BankSyncService::class);
        $import = $service->sync($connection, CarbonImmutable::parse('2026-12-01'), CarbonImmutable::parse('2026-12-29'));

        $this->assertSame(2, $import->imported_count);
        $this->assertSame(0, $import->duplicate_count);
        $this->assertSame('completed', $import->status->value);

        $connection->refresh();
        $this->assertSame(BankConnectionStatus::Active, $connection->status);
        $this->assertSame(123456, $connection->last_balance_cents);
        $this->assertNotNull($connection->last_synced_at);
        $this->assertNull($connection->last_error);
        $this->assertArrayNotHasKey('credentials', $connection->toArray());
        $this->assertNotSame('client-secret', $connection->getRawOriginal('credentials'));
        $this->assertSame('client-secret', $connection->credential('client_secret'));

        $credit = BankTransaction::query()->where('external_id', 'tx-credit-1')->firstOrFail();
        $this->assertSame(15000, $credit->amount_cents);
        $this->assertSame('2026-12-28', $credit->transaction_date->toDateString());
        $this->assertSame('Cliente Exemplo', $credit->counterparty_name);
        $this->assertSame('12345678000199', $credit->counterparty_document);
        $this->assertSame('PIX', $credit->category);
        $this->assertStringContainsString('Pix recebido', $credit->description);
        $this->assertSame(BankTransactionStatus::Pending, $credit->status);
        $this->assertSame($account->id, $credit->financial_account_id);

        $debit = BankTransaction::query()->where('external_id', 'tx-debit-1')->firstOrFail();
        $this->assertSame(-5000, $debit->amount_cents);
        $this->assertSame('Energia SA', $debit->counterparty_name);
        $this->assertSame('98765432000111', $debit->counterparty_document);
        $this->assertSame('PAG', $debit->category);

        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://cdpj.partners.bancointer.com.br/oauth/v2/token'
            && $request['grant_type'] === 'client_credentials'
            && $request['client_id'] === 'client-id'
            && $request['scope'] === 'extrato.read');
        Http::assertSent(fn (Request $request): bool => str_starts_with($request->url(), 'https://cdpj.partners.bancointer.com.br/banking/v2/extrato/completo')
            && $request->hasHeader('Authorization', 'Bearer fake-token'));

        // Segunda sincronização não duplica lançamentos.
        $secondImport = $service->sync($connection->fresh(), CarbonImmutable::parse('2026-12-01'), CarbonImmutable::parse('2026-12-29'));
        $this->assertSame(0, $secondImport->imported_count);
        $this->assertSame(2, $secondImport->duplicate_count);
        $this->assertSame(2, BankTransaction::query()->where('financial_account_id', $account->id)->count());

    }

    public function test_inter_sync_records_failure_when_authentication_fails(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $this->actingAs($user);

        $account = $this->financialAccount($company, 'Inter PJ');
        $connection = $this->interConnection($account);

        Http::fake([
            'https://cdpj.partners.bancointer.com.br/oauth/v2/token' => Http::response([], 500),
        ]);

        try {
            app(BankSyncService::class)->sync($connection, CarbonImmutable::parse('2026-12-01'), CarbonImmutable::parse('2026-12-29'));
            $this->fail('Era esperada falha de autenticação.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('Falha ao autenticar', $exception->getMessage());
        }

        $connection->refresh();
        $this->assertSame(BankConnectionStatus::Error, $connection->status);
        $this->assertStringContainsString('Falha ao autenticar', (string) $connection->last_error);
        $this->assertSame(1, BankStatementImport::query()->where('status', 'failed')->count());
    }

    public function test_ofx_and_csv_imports_parse_and_deduplicate_transactions(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $this->actingAs($user);
        $account = $this->financialAccount($company, 'Caixa Loja');
        $service = app(BankStatementImportService::class);

        $ofx = <<<'OFX'
OFXHEADER:100
<OFX><BANKMSGSRSV1><STMTTRNRS><STMTRS><BANKTRANLIST>
<STMTTRN>
<TRNTYPE>CREDIT
<DTPOSTED>20261228120000
<TRNAMT>100.50
<FITID>OFX-1
<NAME>Pix recebido
<MEMO>Cliente A
</STMTTRN>
<STMTTRN>
<TRNTYPE>DEBIT
<DTPOSTED>20261227
<TRNAMT>-25.00
<FITID>OFX-2
<NAME>Pagamento
</STMTTRN>
</BANKTRANLIST></STMTRS></STMTTRNRS></BANKMSGSRSV1></OFX>
OFX;

        $ofxImport = $service->importOfx($account, $ofx, 'extrato.ofx', $user);
        $this->assertSame(2, $ofxImport->imported_count);
        $this->assertSame(0, $ofxImport->duplicate_count);
        $this->assertSame('ofx', $ofxImport->provider->value);

        $ofxCredit = BankTransaction::query()->where('external_id', 'OFX-1')->firstOrFail();
        $this->assertSame(10050, $ofxCredit->amount_cents);
        $this->assertSame('2026-12-28', $ofxCredit->transaction_date->toDateString());
        $this->assertSame('Pix recebido — Cliente A', $ofxCredit->description);
        $this->assertSame('CREDIT', $ofxCredit->category);

        $ofxDebit = BankTransaction::query()->where('external_id', 'OFX-2')->firstOrFail();
        $this->assertSame(-2500, $ofxDebit->amount_cents);
        $this->assertSame('Pagamento', $ofxDebit->description);

        $reimport = $service->importOfx($account, $ofx, 'extrato.ofx', $user);
        $this->assertSame(0, $reimport->imported_count);
        $this->assertSame(2, $reimport->duplicate_count);
        $this->assertSame(2, BankTransaction::query()->where('provider', 'ofx')->count());

        $csv = "Data;Descrição;Valor;Tipo;ID\n28/12/2026;Recebimento cliente;200,00;C;CSV-1\n27/12/2026;Pagamento fornecedor;-75,50;D;CSV-2\n";
        $csvImport = $service->importCsv($account, $csv, 'extrato.csv', $user);
        $this->assertSame(2, $csvImport->imported_count);
        $this->assertSame(0, $csvImport->duplicate_count);
        $this->assertSame('csv', $csvImport->provider->value);

        $csvCredit = BankTransaction::query()->where('external_id', 'CSV-1')->firstOrFail();
        $this->assertSame(20000, $csvCredit->amount_cents);
        $this->assertSame('2026-12-28', $csvCredit->transaction_date->toDateString());
        $this->assertSame('Recebimento cliente', $csvCredit->description);

        $csvDebit = BankTransaction::query()->where('external_id', 'CSV-2')->firstOrFail();
        $this->assertSame(-7550, $csvDebit->amount_cents);

        $csvReimport = $service->importCsv($account, $csv, 'extrato.csv', $user);
        $this->assertSame(0, $csvReimport->imported_count);
        $this->assertSame(2, $csvReimport->duplicate_count);
    }

    public function test_reconciliation_matches_settlements_and_prevents_duplicates(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $this->actingAs($user);

        $account = $this->financialAccount($company, 'Inter PJ');
        $charts = ChartOfAccount::query()->where('company_id', $company->id)->get()->keyBy('code');
        $customer = Customer::create(['company_id' => $company->id, 'name' => 'Cliente']);
        $supplier = Supplier::create(['company_id' => $company->id, 'name' => 'Fornecedor']);
        $method = PaymentMethod::query()->where('company_id', $company->id)->where('name', 'PIX')->firstOrFail();

        $entryService = app(FinancialEntryService::class);
        $settlementService = app(FinancialSettlementService::class);

        $receivable = $entryService->create($company, [
            'type' => FinancialEntryDirection::Receivable->value,
            'chart_of_account_id' => $charts['4.01.01.001']->id,
            'customer_id' => $customer->id,
            'description' => 'Serviço cliente',
            'issue_date' => '2026-12-20',
            'due_date' => '2026-12-28',
            'original_amount_cents' => 15000,
        ], $user)->first();

        $receivableSettlement = $settlementService->settle($receivable, [
            'amount_cents' => 15000,
            'settlement_date' => '2026-12-28',
            'payment_method_id' => $method->id,
            'financial_account_id' => $account->id,
        ], $user);

        $payable = $entryService->create($company, [
            'type' => FinancialEntryDirection::Payable->value,
            'chart_of_account_id' => $charts['6.05.01.001']->id,
            'supplier_id' => $supplier->id,
            'description' => 'Conta fornecedor',
            'issue_date' => '2026-12-20',
            'due_date' => '2026-12-28',
            'original_amount_cents' => 5000,
        ], $user)->first();

        $payableSettlement = $settlementService->settle($payable, [
            'amount_cents' => 5000,
            'settlement_date' => '2026-12-28',
            'payment_method_id' => $method->id,
            'financial_account_id' => $account->id,
        ], $user);

        $credit = $this->bankTransaction($account, 'credit-1', 15000, '2026-12-28');
        $debit = $this->bankTransaction($account, 'debit-1', -5000, '2026-12-28');

        $reconciliation = app(BankReconciliationService::class);

        $creditSuggestions = $reconciliation->suggestions($credit);
        $this->assertCount(1, $creditSuggestions);
        $this->assertSame($receivableSettlement->id, $creditSuggestions->first()->id);

        $debitSuggestions = $reconciliation->suggestions($debit);
        $this->assertCount(1, $debitSuggestions);
        $this->assertSame($payableSettlement->id, $debitSuggestions->first()->id);

        $reconciledCredit = $reconciliation->reconcile($credit, $receivableSettlement);
        $this->assertSame(BankTransactionStatus::Reconciled, $reconciledCredit->status);
        $this->assertSame($receivableSettlement->id, $reconciledCredit->matched_financial_settlement_id);
        $this->assertSame($receivable->id, $reconciledCredit->matched_financial_entry_id);
        $this->assertNotNull($reconciledCredit->reconciled_at);

        // A mesma baixa não pode ser usada por outro lançamento.
        $duplicate = $this->bankTransaction($account, 'credit-2', 15000, '2026-12-28');
        $this->assertCount(0, $reconciliation->suggestions($duplicate));
        $this->assertNull($reconciliation->autoMatch($duplicate));

        $this->assertNotNull($reconciliation->autoMatch($debit));
        $this->assertSame(BankTransactionStatus::Reconciled, $debit->fresh()->status);

        // Ignorar e reabrir.
        $reconciliation->ignore($duplicate);
        $this->assertSame(BankTransactionStatus::Ignored, $duplicate->fresh()->status);
        $reconciliation->reopen($duplicate);
        $this->assertSame(BankTransactionStatus::Pending, $duplicate->fresh()->status);

        // Valor divergente é rejeitado.
        $wrongValue = $this->bankTransaction($account, 'credit-3', 14999, '2026-12-28');
        $wrongSettlement = $settlementService->settle($entryService->create($company, [
            'type' => FinancialEntryDirection::Receivable->value,
            'chart_of_account_id' => $charts['4.01.01.001']->id,
            'customer_id' => $customer->id,
            'description' => 'Outro serviço',
            'issue_date' => '2026-12-20',
            'due_date' => '2026-12-28',
            'original_amount_cents' => 14999,
        ], $user)->first(), [
            'amount_cents' => 14000,
            'settlement_date' => '2026-12-28',
            'payment_method_id' => $method->id,
            'financial_account_id' => $account->id,
        ], $user);

        $this->assertValidationError(
            fn () => $reconciliation->reconcile($wrongValue, $wrongSettlement),
            'financial_settlement_id',
        );
        $this->assertSame(BankTransactionStatus::Pending, $wrongValue->fresh()->status);
    }

    public function test_bank_connections_and_reconciliation_pages_follow_standard_layout(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $account = $this->financialAccount($company, 'Inter PJ');
        $connection = $this->interConnection($account);
        $this->bankTransaction($account, 'layout-1', 9900, '2026-12-28');

        $response = $this->actingAs($admin)->get("/admin/{$company->id}/bank-connections");
        $html = $response->getContent();

        $response
            ->assertOk()
            ->assertSeeText('Financeiro')
            ->assertSeeText('Conexões bancárias')
            ->assertSeeText('Nova conexão bancária')
            ->assertSeeText('Filtrar')
            ->assertSeeText('Alternar colunas')
            ->assertSeeText($connection->name)
            ->assertSee('Buscar por Nome, Instituição ou Conta', false)
            ->assertSee('acos-columns-panel', false)
            ->assertSeeText('Saldo no banco');

        $this->assertMatchesRegularExpression('/data-summary="total">\s*1\s*</', $html);
        $this->assertMatchesRegularExpression('/data-summary="active">\s*0\s*</', $html);

        $this->actingAs($admin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Filament::setTenant($company);

        $createHtml = $this->actingAs($admin)
            ->get("/admin/{$company->id}/bank-connections/create")
            ->assertOk()
            ->assertSeeText('Financeiro')
            ->assertSeeText('Conexão bancária nova')
            ->assertSeeText('Nova conexão bancária')
            ->assertSeeText('Dados da conexão bancária')
            ->assertSeeText('Client ID')
            ->assertSeeText('Client Secret')
            ->assertSeeText('Certificado (.crt/.pem)')
            ->assertSeeText('Chave privada (.key)')
            ->assertSeeText('Salvar e inserir novo')
            ->getContent();
        $this->assertSame(1, preg_match_all('/>\s*Salvar\s*</', $createHtml));

        $ofxBank = Bank::query()->where('institution', BankInstitution::Nubank->value)->firstOrFail();

        Livewire::test(CreateBankConnection::class)
            ->fillForm([
                'name' => 'Importação OFX',
                'bank_id' => $ofxBank->id,
                'provider' => BankIntegrationProvider::Ofx->value,
                'financial_account_id' => $account->id,
                'environment' => BankEnvironment::Production->value,
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertRedirect(BankConnectionResource::getUrl('index'));

        $this->assertDatabaseHas('bank_connections', [
            'company_id' => $company->id,
            'name' => 'Importação OFX',
            'bank_id' => $ofxBank->id,
            'institution' => 'nubank',
            'provider' => 'ofx',
            'financial_account_id' => $account->id,
            'status' => 'pending',
        ]);

        Livewire::test(EditBankConnection::class, ['record' => $connection->getRouteKey()])
            ->fillForm(['name' => 'Inter — ACOS-ERP editada'])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertRedirect(BankConnectionResource::getUrl('index'));

        $connection->refresh();
        $this->assertSame('Inter — ACOS-ERP editada', $connection->name);
        $this->assertSame('client-secret', $connection->credential('client_secret'));

        $transactionsResponse = $this->actingAs($admin)->get("/admin/{$company->id}/bank-transactions");
        $transactionsHtml = $transactionsResponse->getContent();

        $transactionsResponse
            ->assertOk()
            ->assertSeeText('Conciliação bancária')
            ->assertSeeText('Importar extrato')
            ->assertSeeText('Filtrar')
            ->assertSeeText('Alternar colunas')
            ->assertSee('Buscar por Descrição, Contraparte ou Documento', false)
            ->assertSeeText('Conta financeira')
            ->assertSeeText('Pendentes')
            ->assertSeeText('Conciliados');

        $this->assertMatchesRegularExpression('/data-summary="total">\s*1\s*</', $transactionsHtml);
        $this->assertMatchesRegularExpression('/data-summary="pending">\s*1\s*</', $transactionsHtml);
        $this->assertMatchesRegularExpression('/data-summary="reconciled">\s*0\s*</', $transactionsHtml);

        Livewire::test(ListBankTransactions::class)
            ->assertSeeText('Lançamento de teste')
            ->set('statusFilter', BankTransactionStatus::Reconciled->value)
            ->assertDontSeeText('Lançamento de teste')
            ->call('resetCadastroFilters')
            ->set('typeFilter', 'credit')
            ->assertSeeText('Lançamento de teste');
    }

    public function test_connection_actions_sync_inter_and_import_ofx_statement(): void
    {
        Storage::fake('local');

        $company = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $this->actingAs($admin);
        $account = $this->financialAccount($company, 'Inter PJ');
        $inter = $this->interConnection($account);
        $ofxConnection = BankConnection::create([
            'company_id' => $company->id,
            'financial_account_id' => $account->id,
            'bank_id' => Bank::query()->where('institution', BankInstitution::Nubank->value)->value('id'),
            'name' => 'Extrato Nubank',
            'institution' => BankInstitution::Nubank->value,
            'provider' => BankIntegrationProvider::Ofx->value,
            'status' => BankConnectionStatus::Pending->value,
        ]);

        Http::fake([
            'https://cdpj.partners.bancointer.com.br/oauth/v2/token' => Http::response(['access_token' => 'fake-token']),
            'https://cdpj.partners.bancointer.com.br/banking/v2/saldo' => Http::response(['disponivel' => 250.00]),
            'https://cdpj.partners.bancointer.com.br/banking/v2/extrato/completo*' => Http::response([
                'totalPaginas' => 1,
                'totalElementos' => 1,
                'transacoes' => [[
                    'idTransacao' => 'action-sync-1',
                    'dataTransacao' => '2026-12-29',
                    'tipoTransacao' => 'PIX',
                    'tipoOperacao' => 'C',
                    'valor' => '250.00',
                    'titulo' => 'Pix recebido',
                    'descricao' => 'Via ação da tabela',
                    'detalhes' => [],
                ]],
            ]),
        ]);

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Filament::setTenant($company);

        Livewire::test(ListBankConnections::class)
            ->callTableAction('sync', $inter)
            ->assertHasNoTableActionErrors()
            ->assertNotified('Sincronização concluída');

        $this->assertSame(1, BankTransaction::query()->where('external_id', 'action-sync-1')->count());
        $this->assertSame(BankConnectionStatus::Active, $inter->fresh()->status);

        $ofx = <<<'OFX'
OFXHEADER:100
<OFX><BANKMSGSRSV1><STMTTRNRS><STMTRS><BANKTRANLIST>
<STMTTRN>
<TRNTYPE>CREDIT
<DTPOSTED>20261229
<TRNAMT>75.25
<FITID>ACTION-OFX-1
<NAME>Pix recebido via OFX
</STMTTRN>
</BANKTRANLIST></STMTRS></STMTTRNRS></BANKMSGSRSV1></OFX>
OFX;

        Livewire::test(ListBankConnections::class)
            ->callTableAction('import', $ofxConnection, data: [
                'file' => [UploadedFile::fake()->createWithContent('extrato.ofx', $ofx)],
            ])
            ->assertHasNoTableActionErrors()
            ->assertNotified('Extrato importado');

        $imported = BankTransaction::query()->where('external_id', 'ACTION-OFX-1')->firstOrFail();
        $this->assertSame(7525, $imported->amount_cents);
        $this->assertSame($ofxConnection->id, $imported->bank_connection_id);
        $this->assertSame(BankConnectionStatus::Active, $ofxConnection->fresh()->status);
    }

    public function test_bank_resources_are_scoped_by_company_and_policies_enforce_roles(): void
    {
        $company = Company::factory()->create();
        $otherCompany = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $financeiro = User::factory()->withCompany($company, CompanyRole::Financeiro)->create();
        $leitura = User::factory()->withCompany($company, CompanyRole::Leitura)->create();
        $tecnico = User::factory()->withCompany($company, CompanyRole::Tecnico)->create();

        $account = $this->financialAccount($company, 'Inter PJ');
        $connection = $this->interConnection($account);
        $localTransaction = $this->bankTransaction($account, 'local-1', 20000, '2026-12-28');

        $foreignAccount = $this->financialAccount($otherCompany, 'Inter Outra');
        $foreignConnection = $this->interConnection($foreignAccount);
        $foreignConnection->update(['name' => 'Inter — Outra Empresa']);
        $this->bankTransaction($foreignAccount, 'foreign-1', 10000, '2026-12-28');

        $this->actingAs($financeiro)->get("/admin/{$company->id}/bank-connections")
            ->assertOk()
            ->assertSeeText($connection->name)
            ->assertDontSeeText($foreignConnection->name);
        $this->actingAs($financeiro)->get("/admin/{$company->id}/bank-connections/create")->assertOk();
        $this->actingAs($financeiro)->get("/admin/{$company->id}/bank-transactions")
            ->assertOk()
            ->assertSeeText('R$ 200,00')
            ->assertDontSeeText('R$ 100,00');

        $this->actingAs($leitura)->get("/admin/{$company->id}/bank-connections")->assertOk();
        $this->actingAs($leitura)->get("/admin/{$company->id}/bank-connections/create")->assertForbidden();
        $this->actingAs($leitura)->get("/admin/{$company->id}/bank-transactions")->assertOk();
        $this->actingAs($tecnico)->get("/admin/{$company->id}/bank-connections")->assertForbidden();
        $this->actingAs($tecnico)->get("/admin/{$company->id}/bank-transactions")->assertForbidden();

        $connectionPolicy = new BankConnectionPolicy;
        $this->assertTrue($connectionPolicy->update($financeiro, $connection));
        $this->assertFalse($connectionPolicy->update($leitura, $connection));
        $this->assertFalse($connectionPolicy->update($admin, $foreignConnection));

        $transactionPolicy = new BankTransactionPolicy;
        $this->assertTrue($transactionPolicy->update($financeiro, $localTransaction));
        $this->assertFalse($transactionPolicy->update($leitura, $localTransaction));

        $accountPolicy = new FinancialAccountPolicy;
        $this->assertFalse($accountPolicy->forceDelete($admin, $account));
        $this->assertTrue($accountPolicy->forceDelete($admin, $this->financialAccount($company, 'Caixa livre')));
    }

    public function test_c6_sync_fetches_balance_statement_splits_windows_and_deduplicates(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $this->actingAs($user);
        $account = $this->financialAccount($company, 'C6 PJ');
        $connection = $this->c6Connection($account);

        $failAuth = false;

        Http::fake(function (Request $request) use (&$failAuth) {
            if ($request->url() === 'https://baas-api.c6bank.info/v1/auth/') {
                return $failAuth
                    ? Http::response([], 500)
                    : Http::response(['access_token' => 'c6-token', 'expires_in' => 600, 'token_type' => 'Bearer']);
            }

            if ($request->url() === 'https://baas-api.c6bank.info/v1/statement/balance') {
                return Http::response(['available' => 987.65, 'locked' => 10.00, 'future' => 0, 'charges' => 0]);
            }

            if (str_starts_with($request->url(), 'https://baas-api.c6bank.info/v1/statement/')) {
                parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

                if (($query['start_date'] ?? '') === '2026-01-01') {
                    return Http::response(['entries' => [
                        [
                            'reference' => 'C6-REF-1',
                            'entry_date' => '2026-01-05',
                            'created_at' => '2026-01-05T10:00:00',
                            'amount' => '1500.00',
                            'title' => 'Pix Recebido',
                            'description' => 'Cliente X',
                            'operation_type' => 'INCOMING',
                            'transaction_type' => 'CREDIT_QRCODE_PIX_PAYMENT_RECEIVED',
                            'end_to_end_id' => 'E1',
                        ],
                        [
                            'reference' => 'C6-REF-2',
                            'entry_date' => '2026-01-06',
                            'created_at' => '2026-01-06T11:00:00',
                            'amount' => '25.50',
                            'title' => 'Compra',
                            'description' => 'Loja Y',
                            'operation_type' => 'OUTGOING',
                            'transaction_type' => 'DEBIT_CARD',
                        ],
                    ]]);
                }

                return Http::response(['entries' => [[
                    'reference' => 'C6-REF-3',
                    'entry_date' => '2026-02-10',
                    'created_at' => '2026-02-10T09:00:00',
                    'amount' => '99.90',
                    'title' => 'Pix Recebido',
                    'description' => 'Cliente Z',
                    'operation_type' => 'INCOMING',
                    'transaction_type' => 'PIX_RECEIVED',
                ]]]);
            }

            return Http::response([], 404);
        });

        $service = app(BankSyncService::class);
        $import = $service->sync($connection, CarbonImmutable::parse('2026-01-01'), CarbonImmutable::parse('2026-03-01'));

        $this->assertSame(3, $import->imported_count);
        $this->assertSame(0, $import->duplicate_count);
        $this->assertSame('c6_api', $import->provider->value);
        $this->assertSame('2026-01-01', $import->period_start->toDateString());
        $this->assertSame('2026-03-01', $import->period_end->toDateString());

        $connection->refresh();
        $this->assertSame(BankConnectionStatus::Active, $connection->status);
        $this->assertSame(98765, $connection->last_balance_cents);
        $this->assertNull($connection->last_error);

        $credit = BankTransaction::query()->where('external_id', 'C6-REF-1')->firstOrFail();
        $this->assertSame(150000, $credit->amount_cents);
        $this->assertSame('2026-01-05', $credit->transaction_date->toDateString());
        $this->assertSame('Pix Recebido — Cliente X', $credit->description);
        $this->assertSame('CREDIT_QRCODE_PIX_PAYMENT_RECEIVED', $credit->category);
        $this->assertNull($credit->counterparty_name);
        $this->assertSame('c6_api', $credit->provider->value);
        $this->assertSame(BankTransactionStatus::Pending, $credit->status);
        $this->assertSame('E1', $credit->raw_payload['end_to_end_id']);

        $debit = BankTransaction::query()->where('external_id', 'C6-REF-2')->firstOrFail();
        $this->assertSame(-2550, $debit->amount_cents);
        $this->assertSame('Compra — Loja Y', $debit->description);

        $third = BankTransaction::query()->where('external_id', 'C6-REF-3')->firstOrFail();
        $this->assertSame(9990, $third->amount_cents);
        $this->assertSame('2026-02-10', $third->transaction_date->toDateString());

        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://baas-api.c6bank.info/v1/auth/'
            && $request->isForm()
            && $request['grant_type'] === 'client_credentials'
            && $request['client_id'] === 'c6-id'
            && $request['client_secret'] === 'c6-secret'
            && ! array_key_exists('scope', $request->data()));
        Http::assertSent(fn (Request $request): bool => str_starts_with($request->url(), 'https://baas-api.c6bank.info/v1/statement/?')
            && str_contains($request->url(), 'start_date=2026-01-01')
            && str_contains($request->url(), 'end_date=2026-01-30')
            && $request->hasHeader('Authorization', 'Bearer c6-token'));
        Http::assertSent(fn (Request $request): bool => str_starts_with($request->url(), 'https://baas-api.c6bank.info/v1/statement/?')
            && str_contains($request->url(), 'start_date=2026-01-31')
            && str_contains($request->url(), 'end_date=2026-03-01'));
        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://baas-api.c6bank.info/v1/statement/balance'
            && $request->hasHeader('Authorization', 'Bearer c6-token'));

        $second = $service->sync($connection->fresh(), CarbonImmutable::parse('2026-01-01'), CarbonImmutable::parse('2026-03-01'));
        $this->assertSame(0, $second->imported_count);
        $this->assertSame(3, $second->duplicate_count);
        $this->assertSame(3, BankTransaction::query()->where('provider', 'c6_api')->count());

        $failAuth = true;

        try {
            $service->sync($connection->fresh(), CarbonImmutable::parse('2026-01-01'), CarbonImmutable::parse('2026-03-01'));
            $this->fail('Era esperada falha de autenticação no C6.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('Falha ao autenticar no Banco C6', $exception->getMessage());
        }

        $connection->refresh();
        $this->assertSame(BankConnectionStatus::Error, $connection->status);
        $this->assertStringContainsString('Falha ao autenticar no Banco C6', (string) $connection->last_error);
        $this->assertSame(1, BankStatementImport::query()->where('provider', 'c6_api')->where('status', 'failed')->count());
    }

    public function test_c6_connection_form_stores_credentials_and_offers_sync_action(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $this->actingAs($admin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Filament::setTenant($company);

        $account = $this->financialAccount($company, 'C6 PJ');
        $c6Bank = Bank::query()->where('institution', BankInstitution::C6->value)->firstOrFail();

        $this->assertArrayHasKey(BankIntegrationProvider::C6Api->value, BankIntegrationProvider::availableOptions());

        $this->get("/admin/{$company->id}/bank-connections/create")->assertOk();

        Livewire::test(CreateBankConnection::class)
            ->fillForm([
                'name' => 'C6 — API',
                'bank_id' => $c6Bank->id,
                'provider' => BankIntegrationProvider::C6Api->value,
                'financial_account_id' => $account->id,
                'environment' => BankEnvironment::Sandbox->value,
                'client_id' => 'c6-client',
                'client_secret' => 'c6-secret',
                'certificate_pem' => "-----BEGIN CERTIFICATE-----\nFAKE\n-----END CERTIFICATE-----\n",
                'private_key_pem' => "-----BEGIN PRIVATE KEY-----\nFAKE\n-----END PRIVATE KEY-----\n",
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertRedirect(BankConnectionResource::getUrl('index'));

        $connection = BankConnection::query()->where('name', 'C6 — API')->firstOrFail();
        $this->assertSame(BankIntegrationProvider::C6Api, $connection->provider);
        $this->assertSame(BankEnvironment::Sandbox, $connection->environment);
        $this->assertSame($c6Bank->id, $connection->bank_id);
        $this->assertSame('c6', $connection->institution?->value);
        $this->assertSame('c6-secret', $connection->credential('client_secret'));
        $this->assertStringNotContainsString('c6-secret', (string) $connection->getRawOriginal('credentials'));
        $this->assertArrayNotHasKey('credentials', $connection->toArray());

        Livewire::test(ListBankConnections::class)
            ->assertTableActionVisible('sync', $connection)
            ->assertTableActionHidden('import', $connection);
    }

    private function c6Connection(FinancialAccount $account): BankConnection
    {
        return BankConnection::create([
            'company_id' => $account->company_id,
            'financial_account_id' => $account->id,
            'bank_id' => Bank::query()->where('institution', BankInstitution::C6->value)->value('id'),
            'name' => 'C6 — API',
            'institution' => BankInstitution::C6->value,
            'provider' => BankIntegrationProvider::C6Api->value,
            'environment' => BankEnvironment::Production->value,
            'status' => BankConnectionStatus::Pending->value,
            'credentials' => [
                'client_id' => 'c6-id',
                'client_secret' => 'c6-secret',
                'certificate' => "-----BEGIN CERTIFICATE-----\nFAKE\n-----END CERTIFICATE-----\n",
                'private_key' => "-----BEGIN PRIVATE KEY-----\nFAKE\n-----END PRIVATE KEY-----\n",
            ],
        ]);
    }

    private function financialAccount(Company $company, string $name): FinancialAccount
    {
        return $company->financialAccounts()->create([
            'name' => $name,
            'type' => FinancialAccountType::Bank->value,
            'is_active' => true,
        ]);
    }

    private function interConnection(FinancialAccount $account): BankConnection
    {
        return BankConnection::create([
            'company_id' => $account->company_id,
            'financial_account_id' => $account->id,
            'bank_id' => Bank::query()->where('institution', BankInstitution::Inter->value)->value('id'),
            'name' => 'Inter — ACOS-ERP',
            'institution' => BankInstitution::Inter->value,
            'provider' => BankIntegrationProvider::InterApi->value,
            'environment' => BankEnvironment::Production->value,
            'status' => BankConnectionStatus::Pending->value,
            'credentials' => [
                'client_id' => 'client-id',
                'client_secret' => 'client-secret',
                'certificate' => "-----BEGIN CERTIFICATE-----\nFAKE\n-----END CERTIFICATE-----\n",
                'private_key' => "-----BEGIN PRIVATE KEY-----\nFAKE\n-----END PRIVATE KEY-----\n",
            ],
        ]);
    }

    private function bankTransaction(FinancialAccount $account, string $externalId, int $amountCents, string $date): BankTransaction
    {
        return BankTransaction::create([
            'company_id' => $account->company_id,
            'financial_account_id' => $account->id,
            'provider' => BankIntegrationProvider::Ofx->value,
            'external_id' => $externalId,
            'transaction_date' => $date,
            'amount_cents' => $amountCents,
            'description' => 'Lançamento de teste',
            'counterparty_name' => $amountCents >= 0 ? 'Cliente Teste' : 'Fornecedor Teste',
            'status' => BankTransactionStatus::Pending->value,
        ]);
    }

    private function assertValidationError(callable $callback, string $key): void
    {
        try {
            $callback();
            $this->fail("Expected ValidationException for field [{$key}].");
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey($key, $exception->errors());
        }
    }
}
