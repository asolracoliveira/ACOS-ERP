# ACOS-ERP — Estudo de Integrações Bancárias e Conciliação

Data: 29/12/2026
Status: estudo registrado; implementação planejada em fases (início pelo Banco Inter).

## 1. Objetivo
Definir a arquitetura base para:
- sincronizar saldo e extrato bancário das contas financeiras;
- conciliar transações bancárias com baixas de contas a pagar/receber e recebíveis;
- suportar, no futuro, clientes com contas em Itaú, Bradesco, Santander, Banco do Brasil, Caixa Econômica Federal, Sicoob, Sicredi, Inter, Nubank, Cora e instituições de pagamento como Mercado Pago, PagBank, InfinitePay, Stone e Ton;
- evitar manutenção de 15 integrações proprietárias: combinar importação universal (OFX/CSV), Open Finance via agregador e APIs diretas apenas onde agregam valor.

## 2. Métodos de integração avaliados

| Método | Cobertura | Automação | Custo/complexidade | Melhor uso |
|---|---|---|---|---|
| **OFX/CSV** (importação de extrato) | Universal (qualquer banco/adquirente que exporte) | Manual (upload) | Baixo | Base imediata, fallback e Nubank/Ton |
| **API própria do banco** (Inter, Cora, BB, Bradesco, Santander, Itaú, Sicoob, Sicredi) | Só o banco respectivo | Total | Alto (onboarding, certificado A1/token, homologação, manutenção) | Onde a instituição é estratégica ou não há Open Finance; Inter é o primeiro |
| **Open Finance via agregador** (ex.: Pluggy, TecnoSpeed, Belvo) | Muitas instituições com uma integração; consentimento do cliente no app | Total (saldo/extrato/cartões) | Mensalidade do agregador (Pluggy Dados: ref. a partir de R$ 2.500/mês, até 500 conexões ativas) | Escalar para a carteira de clientes com um conector só |
| **APIs de adquirentes/PSPs** (Mercado Pago, PagBank, Stone) | Vendas, taxas, recebíveis, chargebacks, saldo da conta digital | Total/webhooks | Médio (credenciais por lojista, layouts específicos) | Conciliação detalhada de vendas/recebíveis (além do extrato bancário) |

## 3. Matriz por instituição

| Instituição | API direta | Open Finance (Pluggy, cobertura boletim maio/2026) | Extrato/arquivo | Observações |
|---|---|---|---|---|
| **Banco Inter** | Sim — `developers.inter.co` (API Banking v2 + PIX/Cobrança) | Sim (Pessoal/Empresarial) | CNAB próprio | OAuth2 `client_credentials` + mTLS, sandbox, saldo/extrato/PIX/boleto/pagamentos/webhooks. **Primeiro conector.** |
| **Banco Cora** | Sim — Integração Direta | Não listado como conector Open Finance | — | OAuth2+mTLS, saldo/extrato/boletos/QR Pix/pagamentos/transferências; exige plano Cora Pro (R$ 44,90/mês), que a ACOtech não possui ativo agora; deixar para depois |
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
2. **Conexão bancária** (`bank_connections`): empresa, instituição, provedor, ambiente (`stage`/`production`), credenciais/certificado/chave **criptografados**, consentimento/status, último sync/erro, webhook secret; pode cobrir várias contas financeiras.
3. **Contas financeiras**: vínculo opcional `financial_account_id` ↔ conta externa (`external_account_id`) e provedor; já existe `chart_of_account_id` para o plano de contas.
4. **Lotes de importação** (`bank_statement_imports`): arquivo ou sincronização, provedor, conta, período, totais importados/duplicados/erros, autor.
5. **Lançamentos bancários normalizados** (`bank_transactions`): id externo único (FITID/id do provedor), data, valor, direção (crédito/débito), saldo, descrição, contraparte/documento, categoria, payload bruto, status de conciliação (`pending`, `matched`, `ignored`, `manual`), vínculo com `financial_settlement`/`financial_entry`/documento de venda; unicidade por empresa+conta+id externo para idempotência.
6. **Motor de conciliação**: regras automáticas (valor exato + proximidade de data + contraparte/documento/descrição), fila de sugestões para confirmação manual, aprendizado de regras e relatório de divergências.
7. **Agendamento/Webhooks**: jobs de sincronização, retentativas com backoff, logs de auditoria e callbacks assinados.

### 4.2 Estratégia de conectores
- **Fase 1 (agora):** núcleo base + importação OFX/CSV + **Inter API** (saldo e extrato somente leitura) com OAuth2+mTLS, credenciais criptografadas e ambiente sandbox/produção.
- **Fase 2:** contratação/ativação do **Open Finance via agregador** (Pluggy ou equivalente) quando o volume de clientes justificar o custo mensal; um conector cobre a maioria dos bancos e carteiras (Itaú, Bradesco, Santander, BB, Caixa, Sicoob, Sicredi, Nubank, Mercado Pago, PagBank, InfinitePay, Stone).
- **Fase 3:** conectores de **conciliação de vendas** para adquirentes sob demanda: Mercado Pago (relatórios/webhooks), PagBank (EDI JSON/webhooks), Stone (Conciliação XML); Ton/InfinitePay via OFX/CSV ou Open Finance.
- **Fase 4:** APIs bancárias diretas adicionais (BB, Bradesco, Santander, Itaú, Sicoob, Sicredi) somente para clientes que exijam iniciação de pagamentos/PIX/cobrança ou não cobertos pelo agregador; Cora direta quando o plano Cora Pro for contratado.

## 5. Viabilidade e recomendação
- **Não é viável no curto prazo construir e homologar 15 conectores proprietários.** Cada banco tem certificado, portal, contrato e manutenção própria.
- **Mais viável:** base genérica + OFX/CSV (cobertura imediata, custo zero) + Inter direto (demanda real da ACOtech) + Open Finance por agregador para escala multi-cliente; APIs de adquirentes apenas onde a conciliação de vendas exigir detalhe além do extrato.
- **Custo de referência:** Pluggy Dados a partir de R$ 2.500/mês (até 500 conexões ativas; confirmar proposta comercial). Alternativas: TecnoSpeed PlugBank, Belvo e provedores white-label por CNPJ — avaliar cobertura, contrato e custo quando houver volume.
- **Segurança:** credenciais, certificados e chaves privadas nunca no Git; armazenamento criptografado/secret manager; princípio do menor privilégio; logs sem dados sensíveis; consentimentos com trilha de auditoria (LGPD/Open Finance).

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
