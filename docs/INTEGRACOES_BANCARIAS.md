# ACOS-ERP — Estudo de Integrações Bancárias e Conciliação

Data: 29/12/2026
Status: estudo atualizado em 29/12/2026 — **Open Finance descartado**; **Fase 1 implementada** (base genérica + OFX/CSV + Inter API saldo/extrato + conciliação); **Banco Cora** (quando o cliente optar por contratar o Cora Pro).

## 1. Objetivo
Definir a arquitetura base para:
- sincronizar saldo e extrato bancário das contas financeiras;
- conciliar transações bancárias com baixas de contas a pagar/receber e recebíveis;
- suportar clientes com contas em Itaú, Bradesco, Santander, Banco do Brasil, Caixa Econômica Federal, Sicoob, Sicredi, Inter, Nubank, Cora e instituições de pagamento como Mercado Pago, PagBank, InfinitePay, Stone e Ton;
- priorizar **importação OFX/CSV** (manual, universal e de visualização clara no sistema) e **APIs diretas** (Inter primeiro; Cora quando o cliente pagar o Cora Pro; demais sob demanda); **Open Finance/agregadores foi descartado**.

## 2. Métodos de integração avaliados

| Método | Cobertura | Automação | Custo/complexidade | Melhor uso |
|---|---|---|---|---|
| **OFX/CSV** (importação de extrato) | Universal (qualquer banco/adquirente que exporte) | Manual (upload) | Baixo | Base imediata, fallback e Nubank/Ton |
| **API própria do banco** (Inter, Cora, BB, Bradesco, Santander, Itaú, Sicoob, Sicredi) | Só o banco respectivo | Total | Alto (onboarding, certificado A1/token, homologação, manutenção) | Onde a instituição é estratégica ou não há Open Finance; Inter é o primeiro |
| **Open Finance via agregador** (ex.: Pluggy, TecnoSpeed, Belvo) — **DESCARTADO em 29/12/2026** | Muitas instituições com uma integração; consentimento do cliente no app | Total (saldo/extrato/cartões) | Mensalidade do agregador (Pluggy Dados: ref. a partir de R$ 2.500/mês, até 500 conexões ativas) | **Não será utilizado** — decisão registrada em D-093; mantido apenas como referência de estudo |
| **APIs de adquirentes/PSPs** (Mercado Pago, PagBank, Stone) | Vendas, taxas, recebíveis, chargebacks, saldo da conta digital | Total/webhooks | Médio (credenciais por lojista, layouts específicos) | Conciliação detalhada de vendas/recebíveis (além do extrato bancário) |

## 3. Matriz por instituição

| Instituição | API direta | Open Finance (referência — **descartado**) | Extrato/arquivo | Observações |
|---|---|---|---|---|
| **Banco Inter** | Sim — `developers.inter.co` (API Banking v2 + PIX/Cobrança) | Sim (Pessoal/Empresarial) | CNAB próprio | OAuth2 `client_credentials` + mTLS, sandbox, saldo/extrato/PIX/boleto/pagamentos/webhooks. **Primeiro conector.** |
| **Banco Cora** | Sim — Integração Direta | Não listado como conector Open Finance | — | OAuth2+mTLS, saldo/extrato/boletos/QR Pix/pagamentos/transferências; exige plano Cora Pro (R$ 44,90/mês). **Permanece no plano**: usar quando o cliente optar por contratar/pagar o Cora Pro; ACOtech não tem plano ativo no momento |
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
- **Fase 2:** **Cora API direta** quando o cliente optar por contratar/pagar o Cora Pro (saldo/extrato/boletos/QR Pix/pagamentos/transferências).
- **Fase 3:** APIs de **conciliação de vendas** sob demanda: Mercado Pago (relatórios/webhooks), PagBank (EDI JSON/webhooks), Stone (Conciliação XML); Ton/InfinitePay via OFX/CSV (e validação com o cliente).
- **Fase 4:** APIs bancárias diretas adicionais (BB, Bradesco, Santander, Itaú, Sicoob, Sicredi) somente sob demanda de clientes específicos (saldo/extrato/pagamentos/PIX/cobrança), sempre mantendo OFX/CSV como caminho universal para Nubank, Caixa e qualquer instituição não integrada por API.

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

## 7. Status da implementação — Fase 1 entregue (29/12/2026)

Implementado no módulo Financeiro (commit `63ce1c4`, migration `2026_12_29_000033`) com **111 testes/3759 asserções** e Pint limpo.

### 7.1 O que foi entregue
- **Catálogo de bancos:** tabela global `banks` com **73 bancos ativos** (após varredura oficial do BCB e curadoria para o público-alvo — comércio varejista; as 369 instituições fora do foco foram excluídas permanentemente), com código COMPE, ISPB, nome, razão social, logo, instituição de integração e Ativo/Inativo; 54 logos em `public/images/banks`; Contas financeiras e Conexões bancárias selecionam somente bancos ativos com logo.
- **Domínio:** enums `BankInstitution` (16 instituições), `BankIntegrationProvider` (`inter_api`, `ofx`, `csv` disponíveis; `cora_api`, `mercado_pago_reports`, `pagbank_edi`, `stone_conciliation` previstos), `BankEnvironment`, `BankConnectionStatus`, `BankTransactionStatus` e `BankStatementImportStatus`.
- **Tabelas:** `bank_connections` (conexão por empresa/conta financeira, instituição, provedor, ambiente, status, credenciais criptografadas, último saldo/sync/erro, soft delete), `bank_statement_imports` (lote de importação ou sincronização com período, importados/duplicados, status, erro e autor) e `bank_transactions` (lançamentos normalizados com ID externo único por empresa+conta+provedor, valor assinado em centavos e vínculo opcional com baixa/lançamento financeiro).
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
1. **Cora API direta** quando o cliente contratar o Cora Pro (R$ 44,90/mês), reutilizando conexões/importação/conciliação.
2. **Inter PIX/boletos/pagamentos** somente com nova integração contendo os escopos adicionais.
3. **APIs de conciliação de vendas** sob demanda (Mercado Pago, PagBank, Stone).
4. **Agendamento** de sincronização (job diário) e regras de conciliação automática mais amplas (contraparte/documento/data) conforme volume.
