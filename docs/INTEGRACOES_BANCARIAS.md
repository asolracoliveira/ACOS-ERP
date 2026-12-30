# ACOS-ERP — Estudo de Integrações Bancárias e Conciliação

Data: 30/12/2026
Status: estudo atualizado em 30/12/2026 — **Open Finance descartado**; **Fase 1 implementada** (base genérica + OFX/CSV + Inter API saldo/extrato + conciliação); **C6 Bank API com estrutura implementada** (D-106/D-107/D-108; aguardando conta/credenciais/homologação C6 para validação real); **Banco Cora em seguida** (depois do C6, quando o cliente optar pelo Cora Pro); **PayPal pesquisado, documentado e incluído no catálogo de adquirentes** (D-113; instituição de pagamento credenciadora com APIs REST oficiais, conector nativo ainda não implementado).

## 1. Objetivo
Definir a arquitetura base para:
- sincronizar saldo e extrato bancário das contas financeiras;
- conciliar transações bancárias com baixas de contas a pagar/receber e recebíveis;
- suportar clientes com contas em Itaú, Bradesco, Santander, Banco do Brasil, Caixa Econômica Federal, Sicoob, Sicredi, Inter, Nubank, Cora, C6 Bank e instituições de pagamento e adquirentes como Mercado Pago, PagBank, InfinitePay, Stone, Ton e PayPal;
- priorizar **importação OFX/CSV** (manual, universal e de visualização clara no sistema) e **APIs diretas** (Inter primeiro; Cora quando o cliente pagar o Cora Pro; demais sob demanda); **Open Finance/agregadores foi descartado**.

## 2. Métodos de integração avaliados

| Método | Cobertura | Automação | Custo/complexidade | Melhor uso |
|---|---|---|---|---|
| **OFX/CSV** (importação de extrato) | Universal (qualquer banco/adquirente que exporte) | Manual (upload) | Baixo | Base imediata, fallback e Nubank/Ton |
| **API própria do banco** (Inter, Cora, C6, BB, Bradesco, Santander, Itaú, Sicoob, Sicredi) | Só o banco respectivo | Total | Alto (onboarding, certificado A1/token, homologação, manutenção) | Onde a instituição é estratégica ou não há Open Finance; Inter é o primeiro |
| **Open Finance via agregador** (ex.: Pluggy, TecnoSpeed, Belvo) — **DESCARTADO em 29/12/2026** | Muitas instituições com uma integração; consentimento do cliente no app | Total (saldo/extrato/cartões) | Mensalidade do agregador (Pluggy Dados: ref. a partir de R$ 2.500/mês, até 500 conexões ativas) | **Não será utilizado** — decisão registrada em D-093; mantido apenas como referência de estudo |
| **APIs de adquirentes/PSPs** (Mercado Pago, PagBank, Stone, PayPal) | Vendas, taxas, recebíveis, chargebacks, saldo da conta digital | Total/webhooks | Médio (credenciais por lojista, layouts específicos) | Conciliação detalhada de vendas/recebíveis (além do extrato bancário) |

## 3. Matriz por instituição

| Instituição | API direta | Open Finance (referência — **descartado**) | Extrato/arquivo | Observações |
|---|---|---|---|---|
| **Banco Inter** | Sim — `developers.inter.co` (API Banking v2 + PIX/Cobrança) | Sim (Pessoal/Empresarial) | CNAB próprio | OAuth2 `client_credentials` + mTLS, sandbox, saldo/extrato/PIX/boleto/pagamentos/webhooks. **Primeiro conector.** |
| **Banco Cora** | Sim — Integração Direta | Não listado como conector Open Finance | — | OAuth2+mTLS, saldo/extrato/boletos/QR Pix/pagamentos/transferências; exige plano Cora Pro (R$ 44,90/mês). **Permanece no plano, atrás do C6**: usar depois do C6, quando o cliente optar por contratar/pagar o Cora Pro; ACOtech não tem plano ativo no momento |
| **C6 Bank** | **Sim — `developers.c6bank.com.br` (C6 Empresas PJ)** | Sim (Empresarial) — referência | OFX/CSV | OAuth2 `client_credentials` + **mTLS**, sandbox e produção; **Saldo & Extrato** (`/v1/statement`), **PIX**, **PIX Automático**, **Boleto** (`/v1/bank_slips`), **Bolepix** (`/v2/bank_slips`), **Checkout C6 Pay**, **Transações e Recebíveis C6 Pay** (conciliação), **Agendamento/DDA** e **Webhooks**; APIs gratuitas para ERPs, com homologação no portal e credenciais geradas no Web Banking (conta PJ, usuário Master). **Confirmado em 29/12/2026 (D-106) e eleito prioridade para a próxima integração (D-107)** — forte base de contas PJ/varejo |
| **Itaú** | Sim (portal/login) | Sim (Empresarial, contas/transações/cartões) | OFX/CSV | Direto só se necessário para pagamentos/PIX/cobrança |
| **Bradesco** | Sim (`developers.bradesco.com.br`, Consulta de Extratos) | Sim (Empresarial) | OFX/CSV/CNAB | Idem |
| **Santander** | Sim (OAuth2 + mTLS) | Sim (Empresarial) | OFX/CSV | Idem |
| **Banco do Brasil** | Sim (`API de Extratos` oficial) | Sim (Empresarial) | OFX/CSV | Idem |
| **Caixa Econômica Federal** | Portal público pouco acessível | Sim (Empresarial) | OFX/CSV | Open Finance é o caminho mais viável |
| **Sicoob** | Sim (portal do desenvolvedor: saldo/extrato/transferências/cobrança) | Sim (Empresarial) | OFX/CSV | Open Finance recomendado para escala |
| **Sicredi** | Sim (APIs de conta/PIX/cobrança) | Sim (Empresarial) | OFX/CSV | Open Finance recomendado para escala |
| **Nubank PJ** | Não há API bancária pública documentada | Sim (Empresarial) | OFX/CSV/PDF pelo app | Open Finance ou importação OFX/CSV |
| **Mercado Pago** | Sim (API de pagamentos, relatórios/extrato e webhooks) | Sim (Empresarial) | Relatórios/CSV | API direta útil para conciliação de vendas/taxas |
| **PagBank** | Sim (pagamentos, webhooks, Extrato EDI em JSON) | Sim (Empresarial) | Extrato EDI/CSV | API direta útil para conciliação de vendas |
| **Stone** | Sim (API de Conciliação — arquivo XML diário/Pix, consentimento do lojista, sem sandbox) + pagamentos | Sim (Empresarial — Stone Pagamentos) | XML de conciliação | API de Conciliação para vendas/taxas; Open Finance para extrato |
| **InfinitePay** | Sim, mas somente InfiniteTap/Checkout Integrado (aceitação) | Sim (Empresarial — contas/transações/cartões) | App/OFX/CSV | Sem API pública de extrato encontrada; Open Finance cobre extrato |
| **Ton** | Não encontrada API pública de extrato/conciliação; grupo Stone | Não aparece na cobertura Pluggy | Exportação pelo app (validar) | Tratar via OFX/CSV/arquivo; validar com suporte Ton/Stone |
| **PayPal** | **Sim — REST APIs oficiais** (`developer.paypal.com`; OAuth2 `client_credentials`) | Não é banco; instituição de pagamento (não consta como banco no Open Finance) | Relatórios/CSV (Activity Download, BRR, Settlement, TDR; dashboard/SFTP) | **Instituição de pagamento**, não banco: autorizada pelo BCB (CNPJ 10.878.448/0001-66) como emissora de moeda eletrônica e **credenciadora (adquirente)** desde jun/2025; oferece Pix a PMEs em 2026. APIs: Orders v2, Payments, Webhooks, Transaction Search v1 (`/v1/reporting/transactions`), balances e relatórios de conciliação. Incluído no catálogo de adquirentes em 30/12/2026 (marca 13); conector nativo ainda não implementado |

## 4. Arquitetura recomendada (base pronta para novos conectores)

Princípio: **um núcleo genérico de conciliação + conectores plugáveis**. Nenhuma regra fica presa ao banco.

### 4.1 Camadas
1. **Registro de instituições e provedores** (`bank_institutions` / configuração): código interno, nome, tipo (`bank`, `acquirer`), código COMPE/ISPB opcional, provedores suportados (`ofx`, `open_finance`, `inter_api`, `cora_api`, `stone_conciliation`, `pagbank_edi`, `mercadopago_reports`), capacidades (`balance`, `statement`, `sales_reconciliation`, `pix`, `boleto`, `payments`, `webhooks`).
2. **Conexão bancária** (`bank_connections`): empresa, conta financeira vinculada, instituição, provedor, ambiente (`production`/`sandbox`), credenciais/certificado/chave **criptografados**, status, último saldo/sync/erro; soft delete (uma conexão vinculada a uma conta financeira; a mesma conta pode ter várias conexões).
3. **Contas financeiras**: vínculo opcional `financial_account_id` ↔ conta externa (`external_account_id`) e provedor; já existe `chart_of_account_id` para o plano de contas.
4. **Lotes de importação** (`bank_statement_imports`): arquivo ou sincronização, provedor, conta, período, totais importados/duplicados/erros, autor.
5. **Lançamentos bancários normalizados** (`bank_transactions`): id externo único (FITID/id do provedor), data, valor assinado em centavos (crédito positivo/débito negativo), saldo, descrição, contraparte/documento, categoria, payload bruto, status de conciliação (`pending`, `reconciled`, `ignored`), vínculo com `financial_settlement`/`financial_entry`; unicidade por empresa+conta+provedor+id externo para idempotência.
6. **Motor de conciliação**: regras automáticas (valor exato + proximidade de data + contraparte/documento/descrição), fila de sugestões para confirmação manual, aprendizado de regras e relatório de divergências.
7. **Agendamento/Webhooks**: jobs de sincronização, retentativas com backoff, logs de auditoria e callbacks assinados.

### 4.2 Estratégia de conectores
- **Fase 1 (entregue em 29/12/2026):** núcleo base + **importação OFX/CSV** + **Inter API** (saldo e extrato somente leitura) com OAuth2+mTLS, credenciais criptografadas e ambiente sandbox/produção, além de telas de conexões e conciliação bancária (ver seção 7).
- **Fase 2 (próxima integração — prioridade):** **C6 Bank API** — API oficial confirmada (D-106); conta PJ com base forte no varejo; começar por saldo/extrato somente leitura e evoluir para Boleto/Bolepix, PIX e conciliação C6 Pay; requer homologação no portal C6 Developers e credenciais no Web Banking C6 Empresas (provedor previsto `c6_api` já adicionado ao enum).
- **Fase 3 (depois do C6):** **Cora API direta** quando o cliente optar por contratar/pagar o Cora Pro (saldo/extrato/boletos/QR Pix/pagamentos/transferências).
- **Fase 4:** APIs de **conciliação de vendas** sob demanda: Mercado Pago (relatórios/webhooks), PagBank (EDI JSON/webhooks), Stone (Conciliação XML), **PayPal** (REST APIs — Transaction Search v1/balances/relatórios BRR/Settlement/Activity Download); Ton/InfinitePay via OFX/CSV (e validação com o cliente).
- **Fase 5:** APIs bancárias diretas adicionais (BB, Bradesco, Santander, Itaú, Sicoob, Sicredi) somente sob demanda de clientes específicos (saldo/extrato/pagamentos/PIX/cobrança), sempre mantendo OFX/CSV como caminho universal para Nubank, Caixa e qualquer instituição não integrada por API.

## 5. Viabilidade e recomendação
- **Open Finance/agregadores foi descartado** (decisão de 29/12/2026): não haverá contratação de Pluggy/TecnoSpeed/Belvo nesta fase; o estudo de cobertura permanece apenas como referência.
- **Mais viável:** base genérica + **OFX/CSV** (cobertura imediata, custo zero, importação manual com visão gerencial mais clara que no app do banco) + **Inter API direta** (demanda real da ACOtech) + **Cora API direta** quando o cliente pagar o Cora Pro + APIs de adquirentes/conciliación apenas sob demanda.
- **Não construir e homologar 15 conectores proprietários de uma vez.** Cada banco tem certificado, portal, contrato e manutenção própria; priorizar por demanda real dos clientes.
- **Segurança:** credenciais, certificados e chaves privadas nunca no Git; armazenamento criptografado/secret manager; princípio do menor privilégio; logs sem dados sensíveis; consentimentos com trilha de auditoria (LGPD).

## 6. Fontes consultadas
- Inter Empresas — portal do desenvolvedor: https://developers.inter.co/
- Cora API — documentação oficial: https://developers.cora.com.br/docs/instrucoes-iniciais e https://developers.cora.com.br/docs/client-credentials-int-direta
- Pluggy — cobertura Open Finance: https://docs.pluggy.ai/pt/docs/open-finance/institutions-coverage e https://pluggy.ai/precos
- Open Finance Brasil — participantes: https://openfinancebrasil.org.br/quem-participa/
- Banco do Brasil — API de Extratos: https://bb.com.br/site/developers/api-extratos/
- Bradesco — Developers: https://developers.bradesco.com.br/
- Sicoob — portal do desenvolvedor: https://sicoob.com.br/web/sicoob/servicos-empresa
- Stone — Conciliação: https://devcenter.stone.com.br/conciliacao
- PagBank — APIs/Conciliação/EDI: https://developer.pagbank.com.br/
- Mercado Pago — Relatórios API: https://www.mercadopago.com.br/developers/pt/docs/reports
- InfinitePay — desenvolvedores: https://www.infinitepay.io/desenvolvedores
- C6 Bank — Portal do Desenvolvedor: https://developers.c6bank.com.br/
- C6 Bank — APIs de integração: https://www.c6bank.com.br/apis-integracao/
- C6 Bank — Blog API C6 Bank: https://www.c6bank.com.br/blog/api-c6-bank
- C6 Bank — Integração GestãoClick (parceiro/homologação): https://www.c6bank.com.br/blog/integracao-gestaoclick-c6-bank
- PayPal — Documentação para desenvolvedores (REST APIs): https://developer.paypal.com/api/rest/
- PayPal — Transaction Search v1: https://developer.paypal.com/api/transaction-search/v1/
- PayPal — Reports overview: https://developer.paypal.com/reports/overview
- PayPal — Activity Download report: https://developer.paypal.com/reports/activity-download
- PayPal — Settlement report: https://developer.paypal.com/reports/settlement
- PayPal — Webhooks/eventos: https://developer.paypal.com/api/rest/webhooks/event-names
- PayPal Brasil — Contrato de Credenciamento: https://www.paypal.com/br/legalhub/paypal/acquiring-agreement?locale.x=pt_BR
- PayPal do Brasil Instituição de Pagamento — Demonstrações financeiras 1º semestre/2026: https://www.paypalobjects.com/marketing/web25/br/informacoes-financeiras/2026/1h26.pdf

## 7. Status da implementação — Fase 1 entregue (29/12/2026)

Implementado no módulo Financeiro (commit `63ce1c4`, migration `2026_12_29_000033`) com **111 testes/3759 asserções** e Pint limpo.

### 7.1 O que foi entregue
- **Catálogo de bancos:** tabela global `banks` com **73 bancos ativos** (após varredura oficial do BCB e curadoria para o público-alvo — comércio varejista; as 369 instituições fora do foco foram excluídas permanentemente), com código COMPE, ISPB, nome, razão social, logo, instituição de integração e Ativo/Inativo; 54 logos em `public/images/banks`; Contas financeiras e Conexões bancárias selecionam somente bancos ativos com logo.
- **Domínio:** enums `BankInstitution` (16 instituições), `BankIntegrationProvider` (`inter_api`, `c6_api`, `ofx`, `csv` disponíveis; `cora_api`, `mercado_pago_reports`, `pagbank_edi`, `stone_conciliation` previstos), `BankEnvironment`, `BankConnectionStatus`, `BankTransactionStatus` e `BankStatementImportStatus`.
- **Tabelas:** `bank_connections` (conexão por empresa/conta financeira, instituição, provedor, ambiente, status, credenciais criptografadas, último saldo/sync/erro, soft delete), `bank_statement_imports` (lote de importação ou sincronização com período, importados/duplicados, status, erro e autor) e `bank_transactions` (lançamentos normalizados com ID externo único por empresa+conta+provedor, valor assinado em centavos e vínculo opcional com baixa/lançamento financeiro).
- **Conector Banco C6 (`C6BankClient`):** OAuth2 `client_credentials` + mTLS em `POST /v1/auth/` (sem `scope`; token de ~10 min), base `https://baas-api.c6bank.info` (produção) / `https://baas-api-sandbox.c6bank.info` (sandbox); saldo em `GET /v1/statement/balance` (`available`, `locked`, `future`, `charges`); extrato em `GET /v1/statement/?start_date;&end_date` fatiado em janelas de até 30 dias; `reference` como ID externo, `operation_type` (`INCOMING`/`OUTGOING`) para crédito/débito e `amount` positivo convertido em centavos assinados, `entry_date`/`created_at`, descrição `title — description`, categoria `transaction_type`; sem contraparte/documento. Credenciais criptografadas e arquivos temporários 0600 como no Inter. **Estrutura pronta (D-108), sem credenciais/homologação C6 ainda — não validado contra o banco.**
- **Conector Banco Inter (`InterBankClient`):** OAuth2 `client_credentials` com escopo `extrato.read` + mTLS (certificado/chave gravados em arquivos temporários 0600 e apagados após a chamada); `GET /banking/v2/saldo` e `GET /banking/v2/extrato/completo` paginado (página inicial 0; janela máxima de 90 dias); `tipoOperacao` C/D define crédito/débito, `idTransacao` é o ID externo e contraparte/documento vêm de `detalhes`. Credenciais criptografadas no banco (`encrypted:array`, ocultas) e arquivos originais no servidor em `storage/app/private/bank-integrations/inter/` (fora do Git).
- **Sincronização (`BankSyncService`):** consulta saldo + extrato (padrão: desde o último sync ou últimos 30 dias), registra o lote de importação, atualiza saldo/última sincronização e marca a conexão como Ativa ou Com erro (registrando lote com falha).
- **Importação manual (`BankStatementImportService`):** OFX (`STMTTRN`/`FITID`/`DTPOSTED`/`TRNAMT`/`NAME`/`MEMO`) e CSV flexível (`;` ou `,`; colunas Data/Descrição/Valor/Tipo/ID reconhecidas por sinônimos; datas `d/m/Y`/ISO; valores pt-BR/decimais). Deduplicação idempotente pela chave empresa+conta+provedor+ID externo.
- **Conciliação (`BankReconciliationService`):** sugestões de baixas (`FinancialSettlement`) por empresa+conta financeira+valor+direção (crédito → contas a receber; débito → contas a pagar), conciliação com bloqueio de baixa já usada/valor divergente/direção errada, ignorar/reabrir e auto-match.
- **Telas no padrão visual:** “Conexões bancárias” (cards Total/Ativas/Com erro, busca, filtros Provedor/Status/Registros, Alternar colunas, ações Sincronizar e Importar extrato, formulário em cartão único com credenciais Inter em branco preservando as atuais na edição) e “Conciliação bancária” (cards Total/Pendentes/Conciliados, filtros Conta financeira/Status/Tipo, busca e ações Conciliar/Ignorar/Reabrir).

### 7.2 Validação real (Inter produção — 29/12/2026)
- Credenciais da ACOtech carregadas somente no servidor a partir de `storage/app/private/bank-integrations/inter/` (`certificado.crt`, `chave.key`, `credentials.env`), sem expor segredos no Git, logs ou telas.
- Token HTTP 200 (`expires_in=3600`), saldo HTTP 200 (**R$ 494,60**) e extrato completo HTTP 200 com **5 transações em 7 dias** (PIX recebidos/enviados e compra no débito), persistidas sem duplicação em nova sincronização.
- **Escopo atual: somente leitura de saldo e extrato (`extrato.read`).** O Inter não permite editar escopos de uma integração depois de criada; **PIX, boletos e pagamentos exigirão uma nova integração** e evolução do conector.
- **Sandbox do Inter** temporariamente indisponível para manutenção; validações feitas em produção somente leitura. Limites: token de 60 min, 5 chamadas/min e extrato de até 90 dias por consulta.

### 7.3 Próximos passos
1. **C6 Bank API (prioridade da próxima integração)** — confirmada em D-106, eleita em D-107 e com **estrutura implementada em D-108** (`C6BankClient`, provedor `c6_api` disponível, credenciais na tela e sincronização de saldo/extrato em janelas de 30 dias): falta a ACOtech ter conta C6 Empresas (PJ), cadastro/homologação no C6 Developers e credenciais no Web Banking C6 Empresas para validação real; depois evoluir para Boleto/Bolepix, PIX e conciliação C6 Pay.
2. **Cora API direta (depois do C6)** quando o cliente contratar o Cora Pro (R$ 44,90/mês), reutilizando conexões/importação/conciliação.
3. **Inter PIX/boletos/pagamentos** somente com nova integração contendo os escopos adicionais.
4. **APIs de conciliação de vendas** sob demanda (Mercado Pago, PagBank, Stone, PayPal).
5. **PayPal (adquirente):** avaliar conector nativo de conciliação via REST APIs (Transaction Search v1/balances) e relatórios (BRR/Settlement/Activity Download) quando houver demanda e conta comercial PayPal Brasil com credenciais REST; sem mTLS.
6. **Agendamento** de sincronização (job diário) e regras de conciliação automática mais amplas (contraparte/documento/data) conforme volume.

### 7.4 C6 Bank — API confirmada (29/12/2026, D-106)
- **Sim, o C6 Bank tem API oficial para conta PJ (C6 Empresas):** portal `developers.c6bank.com.br` com **Autenticação** (OAuth2 `client_credentials` + **mTLS obrigatório**, `POST /v1/auth`), **Saldo & Extrato** (`/v1/statement`), **PIX** e **PIX Automático**, **Boleto Bancário** (`/v1/bank_slips`), **Bolepix** (`/v2/bank_slips`), **Checkout C6 Pay** (`/v1/checkouts`), **Transações e Recebíveis C6 Pay** (conciliação de vendas/adquirência), **Agendamento de Pagamentos/DDA** e **Notificações/Webhooks** (`/v1/webhooks`); há também TEF PayGo.
- **Ambientes:** sandbox `https://baas-api-sandbox.c6bank.info` (janela seg–sex, 7h–23h segundo integradores) e produção `https://baas-api.c6bank.info`; exige conta **C6 Empresas (PJ)** homologada (integradores relatam que MEI não é aceito — confirmar no credenciamento).
- **Credenciais e homologação:** cadastro no portal C6 Developers → credenciais de teste/sandbox → envio de evidências/validação técnica → assinatura do termo de responsabilidade → liberação de produção. Para ERPs, as credenciais são geradas no Web Banking em **Integrações via API** pelo usuário Master: **Client ID, Client Secret e certificado/chave** (certificado de download único), com permissões de Boleto, PIX e Extrato; a integração é divulgada como gratuita para ERPs.
- **Encaixe no ACOS-ERP (implementado em 29/12/2026 — D-108):** `C6BankClient` + `BankSyncService` com provedor `c6_api` disponível no formulário de conexões (campos de credenciais e ambiente para Inter e C6), credenciais criptografadas, saldo (`/v1/statement/balance`) e extrato (`/v1/statement/`) fatiado em janelas de 30 dias, `reference` como ID externo e `operation_type` para direção. Estrutura testada com `Http::fake` (117 testes/3983 asserções). **Ainda sem validação real:** requer conta C6 Empresas (PJ), cadastro/homologação no C6 Developers e credenciais no Web Banking; depois Boleto/Bolepix, PIX e conciliação C6 Pay.
- **Fontes:** https://developers.c6bank.com.br/ · https://www.c6bank.com.br/apis-integracao/ · https://www.c6bank.com.br/blog/api-c6-bank · https://www.c6bank.com.br/blog/integracao-gestaoclick-c6-bank

### 7.5 PayPal — pesquisa, enquadramento e APIs (30/12/2026, D-113)
- **O que é:** o **PayPal do Brasil Instituição de Pagamento Ltda.** (CNPJ 10.878.448/0001-66) é **instituição de pagamento**, **não banco**, autorizada pelo Banco Central e em atividade desde 2019 como emissora de moeda eletrônica; desde **junho de 2025** também está autorizada a atuar como **credenciadora (adquirente)** — assume o risco e liquida diretamente transações com bandeiras e bancos. Em 2026 passou a oferecer **Pix** para pequenas e médias empresas no PayPal Complete Payments (PCP), além de cartões, checkout online, links e QR Code. Por isso entrou no **Catálogo de adquirentes** do ACOS-ERP (marca `13`, logo `public/images/acquirers/paypal.svg`) e **não** no catálogo de Bancos.
- **Tem API? Sim, tem APIs oficiais e robustas:** PayPal REST APIs com **OAuth2 `client_credentials`** (Client ID + Client Secret, sem mTLS), ambientes **sandbox** (`https://api-m.sandbox.paypal.com`) e **produção** (`https://api-m.paypal.com`), token em `POST /v1/oauth2/token`.
  - **Pagamentos:** Orders v2 (`/v2/checkout/orders`), Payments v2 (autorização/captura/reembolso), Checkout, Invoicing, Subscriptions.
  - **Conciliação/extrato:** **Transaction Search v1** — `GET /v1/reporting/transactions` (janela máxima de **31 dias** por consulta, últimos **3 anos**, atraso de até 3 horas; escopo `https://uri.paypal.com/services/reporting/search/read`; retorna bruto, taxa PayPal, líquido, status, tipo de instrumento, IDs de transação/ordem); `GET /v1/reporting/balances` (saldos por moeda) e resumos diários/líquidos.
  - **Webhooks:** eventos de pagamentos, pedidos, disputas, assinaturas e marketplaces.
  - **Relatórios:** **Balance Reconciliation Report (BRR)**, **Settlement Report (STL)**, **Disbursement Reconciliation Report (DRR)**, **Activity Download (ADR/TDR — CSV/TAB/PDF)** e relatórios de disputas; on-demand pelo dashboard ou por assinatura via **SFTP** (`/ppreports/outgoing`), sendo que alguns exigem solicitação ao gerente de conta/aprovação.
- **Encaixe no ACOS-ERP:** incluído como marca no **Catálogo de adquirentes** (migration `000049`, `acquirer_brands` = 13 marcas). Como o conector nativo ainda não foi implementado, cada empresa já pode ativar o PayPal em **Financeiro › Adquirentes** (nome exibido, apelido CSV, taxas/parcelas/quem paga e bandeiras aceitas) e alimentar a conciliação via **CSV** (Activity Download/Transaction Detail) ou **vendas** do sistema. Um conector nativo futuro (`paypal_api`) pode usar Transaction Search v1/balances para saldo e lançamentos (com taxa real) e reaproveitar a conciliação de cartões; sem necessidade de certificado mTLS, apenas credenciais REST da conta comercial PayPal Brasil.
- **Limitações/observações:** não é banco (não substitui conta bancária/OFX bancário); a conta comercial e as credenciais REST precisam ser habilitadas no PayPal Developer; relatórios SFTP dependem de aprovação/assinatura; o Transaction Search traz dados de transações PayPal (incluindo cartão e Pix), mas o layout pode variar por tipo de conta/produto — validar com conta real antes de mapear um conector.
- **Fontes:** além das listadas na seção 6 — https://developer.paypal.com/reports/overview · https://developer.paypal.com/api/transaction-search/v1 · https://developer.paypal.com/api/rest/integration · https://www.paypal.com/br/legalhub/paypal/acquiring-agreement?locale.x=pt_BR · https://www.paypalobjects.com/marketing/web25/br/informacoes-financeiras/2026/1h26.pdf · reportagens de jun/2025 (Finsiders) e abr/2026 (O Globo) sobre credenciamento e Pix.
