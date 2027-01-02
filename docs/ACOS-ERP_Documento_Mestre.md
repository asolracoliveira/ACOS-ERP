# ACOS-ERP — Documento Mestre do Projeto

| Campo | Conteúdo |
|---|---|
| Nome | **ACOS-ERP** (definitivo) |
| Organização | ACOtech |
| Tipo | ERP próprio, inicialmente de uso interno e com evolução para produto comercial |
| Status | **Controle de unidades em modal flutuante sobre o formulário do Produto, aberto pelo botão “Gerenciar unidades” ao lado do toggle — v3.31** |
| Versão | 3.31 |
| Data | 27/12/2026 |
| Fontes consolidadas | `Projeto_Atlas_Registro_da_Conversa.md`, `PROJETO_ATLAS_POSTGRESQL_PRODUCAO_PROMPT_COPILOT.md`, diagnóstico da Fase 0, pesquisa de interface (seção 14.12) e replanejamento do ecossistema (`ACOS_Ecossistema_Visao_e_Arquitetura.md`) |
| Próxima etapa | **Definir próxima frente**: CRUD administrativo empresas/usuários/papéis, Fiscal (estudo `sped-nfe`) ou deploy/Release 0 |

> Este é o documento único de referência do projeto. Ele consolida, padroniza e substitui operacionalmente os dois documentos de origem, que permanecem apenas como histórico. Nenhuma implementação deve começar antes da conclusão da Fase 0 e da aprovação explícita das decisões pendentes.

---

## 1. Sumário executivo

O **ACOS-ERP** será um ERP modular, multiempresa, preparado para multifilial e para evolução de longo prazo, começando como sistema interno da ACOtech e podendo atender pequenas e médias empresas no futuro.

A primeira entrega terá foco em:

1. fundação Laravel segura e publicável;
2. autenticação, usuários, empresas e permissões;
3. cadastros essenciais;
4. financeiro centralizado;
5. chamados técnicos;
6. ordens de serviço;
7. relatórios simples, dashboard e auditoria.

A produção fará parte do trabalho desde a primeira entrega segura: primeiro uma **Release 0** com infraestrutura, autenticação e health check; depois os módulos serão liberados de forma incremental, testável e reversível.

A direção técnica consolidada é:

- **Backend:** Laravel 13;
- **Banco:** PostgreSQL;
- **Interface:** Filament 5 + Livewire 4 + Alpine.js + Tailwind CSS + Vite (painel administrativo; atualizar do Filament 3.3 existente);
- **Build:** Vite;
- **Testes:** Pest ou PHPUnit, conforme padrão do instalador;
- **Arquitetura:** monólito modular, sem microsserviços prematuros;
- **Autenticação web inicial:** sessão nativa do Laravel, sem JWT artesanal;
- **Idioma:** português do Brasil; moeda BRL; timezone `America/Sao_Paulo`; locale `pt_BR`;
- **Versionamento:** Git desde o primeiro commit, em repositório privado.

### 1.1 Ecossistema ACOS e foco atual (v2.0)

O ACOS-ERP integra o **ecossistema ACOS** ao lado do **ACOSped**:

- **ACOS-ERP (este documento):** ERP modular de retaguarda, multiempresa/multifilial, voltado a gestão empresarial — inclui empresas/usuários/papéis, cadastros (clientes, fornecedores, produtos), estoque, financeiro, OS/chamados (módulo opcional), fiscal de retaguarda e relatórios. Não faz salão, PDV, KDS, cardápio digital ou delivery operacional.
- **ACOSped:** sistema operacional de food/restaurantes, multiempresa e enxuto — cardápio, mesas, PDV, cozinha, pedidos, delivery, caixa, entregas, equipe e emissão de cupom fiscal ao consumidor. Fica em projeto separado; a padronização futura para Filament 5 + tema ACOS está documentada em `ACOSped_Padronizacao_Futura.md`.
- **Base comum:** identidade visual ACOS (originalmente criada no ACOSped), convenções de engenharia e futura integração por API/eventos, **sem banco compartilhado**.

**Foco atual do desenvolvimento (26/12/2026):** ACOS-ERP, nas frentes:

1. frente visual ACOS (tema Filament 5 baseado no layout do ACOSped);
2. cadastro de **clientes**, **fornecedores** e **produtos**;
3. **financeiro** (plano de contas, contas a pagar/receber, baixas, relatórios).

O CRUD de empresas/usuários/papéis aprovado anteriormente permanece no backlog de fundação. A migração de UI do ACOSped e a integração entre os sistemas ficam para fases futuras.

**Execução em 27/12/2026:** tema visual ACOS aplicado no painel Filament 5 (`0b43990`); cadastros de **clientes** e **fornecedores** implementados no Core (`d686b39`) e **produtos** já existente no Estoque; **núcleo do Financeiro** entregue (`3502be3`): plano de contas, contas financeiras, meios de pagamento, lançamentos e baixas; **relatórios financeiros e resumo no dashboard** entregues (`b942a1f`); **Chamados e Ordem de Serviço** entregues (`a5a7bdf`): numeração por empresa, conversão de chamado em OS, itens com recálculo de totais, transições de status e geração confirmada de conta a receber; **anexos e impressão da OS** entregues (`5cf54cf`): anexos privados por empresa (download autenticado) e visualização de impressão A4 com botão Imprimir/Salvar PDF; **Design System da UI** entregue (`a68522f`): direção App Shell + Minimalismo Suíço com tokens zinc/amber, Instrument Sans auto-hospedada, dashboard “Visão geral” com ações rápidas por permissão e indicadores de operação, tabelas mais compactas com colunas secundárias ocultáveis e estados vazios contextuais, relatórios financeiros reestilizados e login ajustado para contraste; **vendedores e transportadoras** entregues (`14ef9d1`): novos cadastros no Core com normalização de documento/e-mail, isolamento por empresa, auditoria, Policies e telas Filament no grupo Cadastros; o seletor de empresa da sidebar passa a aparecer somente para usuários com mais de uma empresa ativa e o subtítulo do dashboard deixa de exibir o nome da empresa; **funcionários** entregues (`2218b91`): cadastro no Core com CPF, cargo, setor, admissão/demissão, endereço, normalização de documento/e-mail, auditoria, Policies e telas Filament em Cadastros. **Formulários no estilo ACOSped** entregues (`dc82786`): cadastros de clientes, fornecedores, vendedores, transportadoras e funcionários com cartão único em grade densa de 12 colunas, campos completos do ACOSped (código automático/manual, PF/PJ, RG, nascimento, gênero, contribuinte, inscrições estadual/municipal, celular/WhatsApp, cargo/salário etc.), CEP preenchido via ViaCEP, UF e município via IBGE e ações alinhadas à direita. **Lista de cadastros no padrão ACOSped** entregue (`705677c`): botões “Novo cliente/fornecedor/vendedor/transportadora/funcionário”, colunas Código, Tipo (PF/PJ), Cliente (nome fantasia para PJ), CPF/CNPJ e Telefone formatados, Município-UF e ações em ícones nas listas; dois clientes de teste (PF e PJ) cadastrados no banco local de desenvolvimento. **Resumo, busca ampliada e ações em massa em Clientes** entregues (`19a7924`): cards Total/Ativos/Inativos no cabeçalho da listagem, card de busca larga com placeholder detalhado e botão Novo cliente, e ações em massa Ativar/Inativar no menu “Abrir ações”, com autorização por papel e atualização dos contadores. **Reposicionamento do filtro** entregue (`724c1af`): a busca foi reduzida para abrir espaço e o botão “Filtrar” foi movido para a mesma linha, antes de “Novo cliente”; o filtro próprio controla Tipo (PF/PJ), Status (Ativos/Inativos) e Registros (lixeira), com painel dropdown, contador de filtros ativos e limpeza. **Botão “Alternar colunas”** entregue (`2da0868`): botão entre Filtrar e Novo cliente com painel de checkboxes para todas as colunas de dados, alternância real das colunas via estado do Filament e restauração do padrão; gatilho nativo da tabela removido. **Colunas reordenáveis** entregues (`8e2adb9`): o painel ganhou alça de arrastar (SortableJS do Filament via `x-sortable`), botões ↑/↓ acessíveis, aplicação imediata da nova ordem via `applyTableColumnManager(..., wasReordered: true)` com persistência na sessão, `reorderableColumns()` na tabela e “Restaurar padrão” devolvendo ordem e visibilidade. **Ordem padrão do sistema** definida (`bcad347`): `CadastroTable::partyColumns()` passa a entregar Cliente antes de Tipo (Código, Cliente, Tipo, CPF/CNPJ, Telefone, Município-UF, E-mail, Ativo, Criado em), valendo para Clientes, Fornecedores, Vendedores e Transportadoras; “Restaurar padrão” volta a essa ordem. **Ajuste de cabeçalho** (`26dcf0c`): removida a descrição “Consulte e gerencie os clientes da empresa.” abaixo do título “Clientes”, mantendo eyebrow e cards de resumo. **Título unificado** (`be270eb`): o cabeçalho passa a exibir “Cadastro > Clientes” em uma linha única, no mesmo tamanho do título “Clientes” anterior, removendo o eyebrow “Cadastro”. **Breadcrumb + título** (`f14a078`): o cabeçalho de Clientes adota o padrão de breadcrumb do sistema (nav `.fi-breadcrumbs` com “Cadastro › Clientes”, texto pequeno cinza e chevron) e exibe o título grande “Clientes” logo abaixo, alinhado aos cards de resumo. **Tabela sem cabeçalho interno** (`1fb2c77`): removidos o título “Lista de Clientes” e a descrição “Clique em “Editar” para abrir os dados completos.” da tabela; o card passa a iniciar direto no cabeçalho das colunas. **Novos filtros** (`afca985`): o painel “Filtrar” passa a ter seletores de **Município-UF** (distintos de cidade/UF dos clientes da empresa, rótulo “Cidade-UF”) e **Bairro** (`address_district` distintos), combinados com Tipo, Status e Registros via `getTableQuery()`, contando no badge e limpos por “Limpar filtros”. **Impressão da ficha do cliente** (`4ae4c19`): ação “Imprimir / PDF” antes de Editar na lista (e no cabeçalho da edição) abre em nova aba a rota autenticada `/customers/{customer}/print`, com layout A4 “Ficha de Cadastro” contendo identificação, contato, endereço e observações; botão “Imprimir / Salvar PDF” do navegador e código do cliente exibido somente com dígitos. **Código numérico interno do cliente** (`b56ff9c`): o cliente passa a gerar códigos somente numéricos com 4 dígitos zero-padded (`0001`, `0002`…), o formulário aceita apenas números com 4+ dígitos (`regex /^\d{4,}$/`), o mutator normaliza códigos manuais (ex.: `ESPECIAL-9` → `0009`, `123` → `0123`) e a migration `2026_12_27_000017` converteu os códigos existentes (`CLI-0001`/`CLI-0002` → `0001`/`0002`) sem alterar os demais cadastros. **Ficha enxuta** (`8db999b`): removidos da ficha os badges de Tipo/Situação/Contribuinte e o título de seção “Identificação”, pois os mesmos dados já constam nos campos de identificação logo abaixo. **Cards integrados aos filtros** (`f9eb4cd`): os cards Total/Ativos/Inativos passam a contar o conjunto filtrado atual — Tipo, Município-UF, Bairro, busca e Registros —, mantendo o filtro de Status fora do cálculo para que a quebra Total/Ativos/Inativos continue significativa; ex.: ao selecionar PF os cards mostram a quantidade de PF em total, ativos e inativos. **“Salvar” nos cadastros** (`9beefd3`): nas páginas de criação de Clientes, Fornecedores, Vendedores, Transportadoras e Funcionários, o breadcrumb e o botão primário passam a exibir “Salvar” em vez de “Criar” (título “Criar …” e botão “Salvar e criar outro” preservados). **Ação renomeada** (`70fbdac`): o botão secundário “Salvar e criar outro” passa a se chamar **“Salvar e inserir novo”** em todas as páginas de criação de cadastros. **Cabeçalho da criação de cliente** (`9f0995b`): a página de novo cliente passa a exibir breadcrumb “Cadastro › Cliente novo” (com “Cadastro” ligado à lista) e título “Novo cliente”, mantendo o botão “Salvar” e “Salvar e inserir novo”. **Cabeçalhos replicados e menu reordenado** (`9598a0d`): Fornecedores, Vendedores, Transportadoras e Funcionários passam a ter o mesmo padrão de criação — breadcrumb “Cadastro › Fornecedor novo / Vendedor novo / Transportadora nova / Funcionário novo” e títulos “Novo Fornecedor”, “Novo Vendedor”, “Nova Transportadora” e “Novo Funcionário”, com o helper “Vazio = automático.” do Código removido; no menu Cadastros, Funcionários passa para a 4ª posição e Transportadoras para a 5ª. **Tabela compacta e alinhada** (`d3667e9`): removido o padding interno de 16×12px dos `.fi-ta-text-item` (que inflava as linhas para ~81px e deslocava os valores 12px à direita dos títulos) e reduzido o padding vertical de células/cabeçalhos para 10px; as linhas passam a ~43px e os títulos ficam alinhados com os valores abaixo. **Listas dos demais cadastros** (`7362d9b`): Fornecedores, Vendedores, Transportadoras e Funcionários passam a usar o layout completo da lista de Clientes — cabeçalho com breadcrumb/título, cards Total/Ativos/Inativos integrados aos filtros, busca ampliada, botão Filtrar com filtros adaptados, Alternar colunas com reordenação, botão de novo cadastro, linhas compactas e ações em massa Ativar/Inativar via `CadastroBulkActions`. **Módulo Vendas** entregue (`30fa136`): grupo Vendas com **Pedidos de venda** (rascunho com cliente, vendedor, forma de pagamento, condições/prazos, parcelas, 1º vencimento, intervalo, prazo de entrega, desconto, informações da negociação e itens de produto/serviço com totais recalculados) e **Vendas**; ao **Confirmar pedido**, o `SaleService` valida os dados da negociação e gera uma Venda numerada por empresa copiando todas as informações e itens, deixando o pedido confirmado e imutável; venda somente leitura com tela de visualização completa. **Padronização de Pedidos de venda** (`66350e7`): status ampliado para Orçamento, Pedido, Aberto, Faturado, Em Andamento, Finalizado, Cancelado, Aguardando Peças e Aprovado (migration `000023` converteu `draft`→`orcamento`, `confirmed`→`pedido`, `cancelled`→`cancelado`); lista adota o layout padrão sem cards (busca, Filtrar com Status/Forma de pagamento/Registros, Alternar colunas com reordenação, Novo pedido de venda); formulário vira cartão único denso de 12 colunas com Status e Desconto/negociação juntos; criação com breadcrumb “Vendas › Pedido de venda novo”, título “Novo Pedido de Venda” e ações Cancelar / Salvar e inserir novo / Salvar; confirmação cria a venda e define status Pedido.

---

## 2. Decisões consolidadas

| ID | Tema | Direção consolidada | Observação |
|---|---|---|---|
| D-001 | Nome | **ACOS-ERP** (definitivo) | Não propagar o nome antigo para código, banco, UI ou repositório |
| D-002 | Produto | ERP próprio da ACOtech, com evolução para pequenas e médias empresas | Produto de longo prazo, não apenas script interno |
| D-003 | Banco | PostgreSQL | Substitui definitivamente a ideia anterior de MariaDB |
| D-004 | Framework | Laravel 13 | Preservar regras de negócio e segurança, usando recursos nativos |
| D-005 | Arquitetura | Monólito modular com fronteiras claras | Avaliar extração futura somente quando houver necessidade real |
| D-006 | Multiempresa | Obrigatória desde o início; pivot `company_user` com papel por empresa (Q-25) | Todas as tabelas de domínio devem ter `company_id` |
| D-007 | Multifilial | Requisito de arquitetura de longo prazo | Entrada da entidade `branches` na v1 ainda depende da decisão Q-03 |
| D-008 | Autenticação web | Sessão Laravel + CSRF + cookies seguros | Sem JWT artesanal; Sanctum apenas para API futura |
| D-009 | Interface | **Filament 5 + Livewire 4 + Tailwind + Vite** (Q-24 resolvida em 24/12/2026) | Interface em pt-BR; atualizar do Filament 3.3.57 existente |
| D-010 | Produção | Produção desde a primeira entrega segura | Release 0 antes dos módulos de negócio |
| D-011 | Prioridade funcional | **Foco atual (v2.0): cadastros de clientes, fornecedores e produtos + financeiro**; OS/chamados ficam como módulo opcional posterior | Replanejamento de 26/12/2026 |
| D-012 | Estoque | Módulo já implementado mantido como base (Q-30); expansão completa (estoque/inventário/compras) fora do foco inicial | Produto será catálogo na primeira versão do Financeiro/OS; Estoque existente permanece funcional e testado |
| D-013 | PDV híbrido / operação food | Pertence ao **ACOSped**; no ACOS-ERP apenas integração futura por API/eventos | Não implementar PDV/cardápio/KDS no ERP |
| D-014 | IDs e dinheiro | **UUID como chave primária em todas as tabelas** (Q-27); **valores monetários em centavos** (`bigInteger`, sufixo `_cents`, nunca float — Q-26) | UUID também em `grupo_uuid` de parcelamentos/recorrências e identificadores de sincronização/externos |
| D-015 | Segurança | Security by Design e Security by Default | Segurança é propriedade de todos os módulos, não um módulo isolado |
| D-016 | Documentação | Evoluir junto ao código e registrar decisões em ADR | Este documento é a base; decisões novas devem ser registradas e versionadas |
| D-017 | Ambiente | Host Linux (Fedora Aurora); desenvolvimento e execução via **Docker Compose do projeto** com PHP 8.4 (Q-29) | Premissa anterior de Distrobox `dev-box` descartada; `psql`, PHP e Node do host não são usados no projeto |
| D-018 | Hospedagem | Preferência por VPS Linux com Nginx, PHP-FPM, PostgreSQL e Redis | Hospedagem compartilhada só se atender todos os requisitos |
| D-019 | Produção | Deploy, backup, restauração, health check e rollback documentados e testados | Não publicar funcionalidade incompleta sem proteção |
| D-020 | Dados e tempo | PostgreSQL 15 mantido na Fase 1 (Q-31); timestamps em UTC (`timestamptz`), exibição em `America/Sao_Paulo`; `date` para vencimentos/competências | Planejar upgrade do PostgreSQL para 17/18 antes da produção |
| D-021 | Git | Repositório privado `https://github.com/asolracoliveira/ACOS-ERP`, branch `main`; deploy key SSH no servidor `192.168.0.164`; baseline commit `9515a9a` | `.env`, `vendor/` e `node_modules/` fora do versionamento |
| D-022 | Papéis e autorização | Papel por empresa via enum `CompanyRole` em `company_user` (`admin`, `gestor`, `financeiro`, `tecnico`, `leitura`), Policies por módulo e autorização sempre no backend | `spatie/laravel-permission` + Filament Shield **não adotados nesta fase** (5 papéis fixos; reavaliar quando houver permissões granulares por usuário) |
| D-023 | Auditoria inicial | Tabela `audit_logs` append-only (UUID, empresa, usuário, ação, entidade, `changes` jsonb, IP, user agent); trait `Auditable` nos models do Estoque; eventos de login/login_failed/logout | Dados sensíveis (senhas, tokens, segredos) filtrados; sem coluna de updated_at |
| D-024 | Autenticação | Login/logout nativos do Filament 5 (sessão Laravel, `session()->regenerate()` no login, invalidação no logout), rate limit de 5 tentativas/min por IP no login, registro público desativado, sem JWT | Primeiro admin via `DatabaseSeeder` usando `ACOS_ADMIN_EMAIL`/`ACOS_ADMIN_PASSWORD` (`config/admin.php`); se a senha não existir, gera aleatória e exibe uma vez no console |
| D-025 | Release 0 (preparação) | Runbook em `docs/RELEASE_0.md`; `.env.production.example`; health check `/up` testado; scripts `scripts/backup.sh` e `scripts/restore-db.sh`; seeder de produção exige `ACOS_COMPANY_*` e `ACOS_ADMIN_*`; implantação real bloqueada até definir domínio/hospedagem | Backup local não substitui cópia externa; teste de restauração em banco separado validado em desenvolvimento; pendências de hardening (usuário Postgres separado, HTTPS/proxy) registradas no runbook |
| D-026 | Ecossistema | **ACOS-ERP** (ERP modular de retaguarda) e **ACOSped** (operação food enxuta + cupom fiscal ao consumidor) são produtos separados, com bancos separados e identidade ACOS comum | Integração futura por API versionada/eventos; sem banco compartilhado; detalhes em `ACOS_Ecossistema_Visao_e_Arquitetura.md` |
| D-027 | Design compartilhado | Portar o visual do ACOSped para o **tema Filament 5 do ACOS-ERP** agora; a migração do ACOSped para Filament 5 + tema ACOS fica documentada para o futuro (`ACOSped_Padronizacao_Futura.md`) | Opção A confirmada pelo dono; o Alpine permanece como comportamento local dentro do Filament |
| D-028 | Fronteira fiscal | **ACOSped** emite cupom fiscal ao consumidor; **ACOS-ERP** cuidará de retaguarda fiscal/relatórios e receberá documentos emitidos | Detalhes (NFC-e/CF-e/SAT, NF-e de venda, quem é mestre da configuração) ficam para fase futura; módulo `Fiscal` do ERP congelado até decisão |
| D-029 | Prioridade ativa | ACOS-ERP: tema visual ACOS → cadastros (clientes, fornecedores, produtos) → financeiro; ACOSped e integração entram depois | CRUD de empresas/usuários/papéis permanece no backlog de fundação |
| D-030 | Fiscal (estudo futuro) | Referência para estudo/implementação futura no ERP: `nfephp-org/sped-nfe` (https://github.com/nfephp-org/sped-nfe); o repositório antigo `nfephp-org/nfephp` está descontinuado pelo próprio projeto | Não implementar fiscal agora; módulo `Fiscal` congelado até definição de escopo (NFC-e/CF-e/NF-e) |
| D-031 | Cadastros base | Clientes (`customers`) e fornecedores (`suppliers`) no Core: UUID, `company_id`, tipo de pessoa PF/PJ, documento/CPF-CNPJ normalizado, e-mail normalizado, endereço, contato, ativo e soft delete; auditoria e Policies (`admin`/`gestor` gerenciam; todos os papéis consultam; exclusão forçada só `admin`) | Produtos seguem no módulo Estoque já implementado; rotas Filament `/admin/{tenant}/customers` e `/suppliers`; testes de normalização, isolamento, papéis e auditoria |
| D-032 | Financeiro (núcleo) | Tabelas `chart_of_accounts` (hierárquica, receita/despesa), `financial_accounts` (banco/caixa), `payment_methods`, `financial_entries` e `financial_settlements`; valores em centavos (`bigInteger`), UUID, `company_id`, soft delete/auditoria; status `open`, `partially_settled`, `settled`, `cancelled`; evento `one_time`, `recurring` (repete valor), `installment` (divide valor com arredondamento nos primeiros centavos); vencimentos mensais com `addMonthsNoOverflow`; baixa parcial/total em transação com bloqueio e limite de saldo; lançamento com baixa não pode ser excluído nem cancelado; cancelamento preserva histórico | Acesso financeiro: `admin`, `gestor`, `financeiro` gerenciam; `admin`, `gestor`, `financeiro`, `leitura` consultam; `tecnico` sem acesso; exclusão forçada só `admin`. Serviço de lançamento usa `service_order_id` UUID nullable sem FK até o módulo OS existir |
| D-033 | Relatórios e dashboard financeiro | Página `Relatórios financeiros` (`/admin/{tenant}/financial-reports`) com filtros de período (datas), tipo e status; indicadores de a receber/pagar em aberto, vencidas, saldo previsto, recebido/pago e resultado; fluxo previsto mensal; receitas/despesas por plano de contas; detalhamento limitado a 500 linhas. Widget `Resumo financeiro` no dashboard. `FinancialReportService` centraliza as consultas | Visível para `admin`, `gestor`, `financeiro` e `leitura`; `tecnico` bloqueado; tabelas seguem o tema ACOS; datas inválidas/invertidas são tratadas com fallback/ordenação automática |
| D-034 | Ordem de Serviço e Chamados | Tabelas `tickets`, `service_orders` e `service_order_items`; numeração sequencial **contínua por empresa** (Q-07 ainda permite reinício anual; ajuste localizado no serviço); chamado convertido em OS aberta; itens produto/serviço com descrição snapshots e recálculo de totais/desconto; transições de status controladas; ao concluir/entregar com valor > 0, ação confirmada gera **conta a receber** via `FinancialEntryService` vinculada por `service_order_id` e marca situação financeira como faturada; histórico via `audit_logs` (`Auditable`) | Acesso: todos os papéis consultam; `admin`, `gestor` e `tecnico` gerenciam chamados/OS/itens; faturar permitido a `admin`, `gestor` e `financeiro`. Itens ficam bloqueados após conclusão/entrega/cancelamento. Anexos e impressão/PDF entregues na D-035 |
| D-035 | Anexos e impressão da OS | Tabela polimórfica `attachments` (empresa, registro, nome original, caminho privado, MIME, tamanho, autor); arquivos armazenados no disco privado `local` em `attachments/{company_id}/service-orders/{id}` (Q-10 resolvida), limite de 10 MB e extensões permitidas (PDF, imagens, XML, TXT/CSV, Office); download autenticado por rota `/attachments/{id}/download` com Policy por empresa; exclusão remove o arquivo físico. Impressão em rota autenticada `/service-orders/{id}/print` (Policy `view`), layout A4 com dados da empresa/cliente/equipamento/técnico/datas, defeito, diagnóstico, solução, itens, totais, observações e linhas de assinatura (Q-08/Q-09 atendidas), botão **Imprimir / Salvar PDF** do navegador. Ação **Imprimir / PDF** nas telas de lista e edição da OS | Consulta/download pela Policy `AttachmentPolicy` (qualquer papel da empresa; isolamento por empresa); anexar/excluir por `admin`, `gestor` e `tecnico`; exclusão forçada só `admin`. Anexos disponíveis na edição da OS via Relation Manager. Sem geração de PDF no servidor e sem anexos em chamados nesta entrega |
| D-036 | Design System da UI (UI UX Pro Max) | Direção **App Shell + Minimalismo Suíço** (variância 3/10, movimento 2/10, densidade 8/10), preservando a marca zinc + amber (D-031) e Instrument Sans agora **auto-hospedada** em `public/fonts/instrument-sans` (licença OFL, sem fonts.bunny.net); tokens semânticos, foco visível e `prefers-reduced-motion` em `resources/css/filament/admin/theme.css`; sidebar 17rem com grupo ordenado Atendimento → Cadastros → Estoque → Financeiro; rótulos em caixa de frase (`UsesSentenceCaseLabels`); página **Visão geral** com saudação, `QuickActionsWidget` (atalhos filtrados por permissão), `OperationsOverviewWidget` e `FinancialOverviewWidget` (sem widgets genéricos do Filament); favicon ACOS; estados vazios contextuais nos 12 Resources; tabelas com colunas secundárias ocultas por padrão e ações de linha compactas (ícones + `ActionGroup`); relatórios financeiros refatorados com classes `.acos-*` e gráfico com `aria-label`; login ajustado para contraste AA | Documentado em `design-system/acos-erp/MASTER.md` (fonte da verdade da UI). Modo escuro permanece desativado. Cobertura: `UiTest` (5 testes; dashboard por papel, contagens, caixa de frase, assets locais) + 57 testes/452 asserções no total. Sem testes visuais automatizados nem modo escuro nesta entrega |
| D-037 | Seletor de empresa condicional | O menu de empresa (`tenantMenu`) da sidebar só é exibido quando o usuário autenticado possui **mais de uma empresa ativa**; com uma única empresa, a sidebar mostra apenas a marca ACOS-ERP e o nome da empresa não aparece no subtítulo do dashboard. A estrutura multiempresa e a troca de empresa continuam funcionando automaticamente quando o usuário tem 2+ empresas | Remove a exibição da empresa de desenvolvimento (“Empresa Demo”) da navegação sem quebrar o multiempresa. O seed local ainda cria uma empresa técnica de desenvolvimento para permitir o primeiro acesso; em produção a empresa vem de `ACOS_COMPANY_*` |
| D-038 | Cadastros de vendedores e transportadoras | Novas tabelas `sellers` e `carriers` no Core espelhando o cadastro de clientes/fornecedores (pessoa física/jurídica, nome/razão social, nome fantasia, CPF/CNPJ normalizado, e-mail em minúsculas, telefone, endereço, observações, ativo, soft delete, auditoria e isolamento por empresa via `BelongsToCompany`); Models `Seller`/`Carrier` com `HasPartyAttributes`, Policies `SellerPolicy`/`CarrierPolicy` (`ManagesCompanyRecord`) e Resources Filament `/admin/{empresa}/sellers` e `/carriers` no grupo Cadastros com estados vazios contextuais. Ícone de Fornecedores alterado para prédio, liberando o caminhão para Transportadoras | Consulta por todos os papéis da empresa; `admin` e `gestor` criam/editam/excluem; exclusão forçada só `admin`. Escrita e leitura sempre isoladas por empresa. Sem vínculo com vendas/compras ou fretes nesta entrega |
| D-039 | Cadastro de funcionários | Nova tabela `employees` no Core (nome, CPF normalizado, e-mail minúsculo, telefone, cargo, setor/departamento, data de admissão e demissão, endereço, observações, ativo, soft delete, auditoria e isolamento por empresa); Model `Employee` com `HasPartyAttributes` e casts de data; Policy `EmployeePolicy` (`ManagesCompanyRecord`); Resource Filament `/admin/{empresa}/employees` no grupo Cadastros com validação de CPF (11 dígitos), unicidade por empresa, regra de demissão ≥ admissão e estado vazio contextual. Ícone de navegação: maleta (`briefcase`) | Consulta por todos os papéis da empresa; `admin` e `gestor` criam/editam/excluem; exclusão forçada só `admin`. Sem vínculo com usuário do sistema/folha de pagamento nesta entrega. Cobertura: `FuncionariosTest` (4 testes) e suíte total com 66 testes/532 asserções |
| D-040 | Formulários de cadastro no estilo ACOSped | Formulários Filament dos cinco cadastros refeitos no padrão visual/funcional do ACOSped: cartão único “Identificação de …” em grade densa de 12 colunas, rótulos 11px, inputs compactos, ações à direita e subheading; campos adicionados às tabelas de clientes, fornecedores, vendedores, transportadoras e funcionários (`code` automático sequencial por empresa com prefixos CLI/FOR/VEN/TRA/FUN ou manual único, `rg`, `birth_date`, `gender`, `opened_at`, `state_registration`, `municipal_registration`, `taxpayer`, `mobile`, `whatsapp`; fornecedores com `supply_type`; vendedores com `commission_percent`/`coupon`; funcionários com `salary_cents`); Enums `Gender`, `TaxpayerStatus`, `SupplyType`; `LocationService` integra ViaCEP (CEP ao sair do campo) e IBGE (Select pesquisável de município por UF) com cache; UF limpa município; `HasAutoCode` gera código ao salvar | Dados continuam isolados por empresa, com auditoria e Policies existentes (admin/gestor gerenciam; todos consultam). Validação de CPF/CNPJ e CPF mantida; demissão ≥ admissão. Integrações externas (ViaCEP/IBGE) são opcionais e tolerantes a falha (preenchimento manual permanece). Cobertura: `CadastroFormsTest` (4 testes) e suíte com 70 testes/621 asserções |
| D-041 | Lista de cadastros no padrão ACOSped | Nova classe `CadastroTable` compartilhada pelas listas: colunas **Código, Tipo (PF/PJ em badge), Cliente (nome fantasia para PJ), CPF/CNPJ formatado, Telefone formatado (celular/WhatsApp/fixo), Município-UF** e ações em ícones (editar âmbar, excluir rose, restaurar/excluir definitivamente quando aplicável); e-mail, ativo e criado em ficam ocultos por padrão no gerenciador de colunas. Botões de criação das listas renomeados para **Novo cliente / Novo fornecedor / Novo vendedor / Nova transportadora / Novo funcionário**. Formatadores `HasPartyAttributes::formatDocument`/`formatPhone`; funcionários exibem Código, Funcionário, CPF, Cargo, Telefone, Município-UF, Admissão | Permissões, filtros (ativo/lixeira), busca por nome/fantasia/documento/telefone e ações em massa preservados. Dois clientes de teste (`Cliente Teste PF`, `Cliente Teste PJ Ltda`) foram cadastrados apenas no banco local de desenvolvimento para validação visual (não versionados). Cobertura: `CadastroFormsTest` (5 testes) e suíte com 71 testes/648 asserções |
| D-042 | Lista de Clientes com resumo, busca ampliada e ativação em massa | Cabeçalho próprio em `resources/views/filament/resources/customers/pages/list-customers-header.blade.php` (`ListCustomers::getHeader()`): cards **Total**, **Ativos** e **Inativos** calculados por empresa (sem influência dos filtros), busca ampliada em card próprio com placeholder “Buscar cliente por Nome, Nome fantasia, Razão social, Telefone, CPF ou CNPJ” e botão “Novo cliente”. Busca nativa da tabela substituída por input vinculado a `tableSearch` (`searchable(false)`); tabela com título “Lista de Clientes” e descrição de edição. Novas `BulkAction` **Ativar** e **Inativar** no menu “Abrir ações” (`toolbarActions`), visíveis para `admin`/`gestor`, com `authorizeIndividualRecords('update')`, atualização em massa de `is_active`, notificação e desseleção | Permissões e isolamento por empresa preservados; `leitura`/`tecnico` não veem as ações. Contadores atualizam após a ação em massa. Cobertura: `CadastroFormsTest` (6 testes; Livewire para busca, ativação/inativação e visibilidade por papel) e suíte com 72 testes/682 asserções |
| D-043 | Filtro de Clientes antes de “Novo cliente” | A busca de Clientes continua em card próprio, mas com largura flexível para acomodar o novo botão **Filtrar** imediatamente antes de **Novo cliente**. O filtro é um dropdown próprio (`acos-filter`) com Tipo (Todos/PF/PJ), Status (Todos/Ativos/Inativos) e Registros (Não excluídos/Incluir excluídos/Somente excluídos), contador de filtros ativos, limpeza e aplicação via `getTableQuery()` na `ListCustomers`; os filtros nativos da tabela foram removidos para não duplicar. Gerenciador de colunas permanece no card da tabela. Alterações de filtro resetam a página e desmarcam registros | Filtros não alteram os cards de resumo (Total/Ativos/Inativos seguem a empresa inteira). A busca continua por nome/fantasia, documento e telefone. Cobertura: `CadastroFormsTest` (7 testes; posição do filtro no HTML + Livewire para Tipo/Status/Lixeira/limpar) e suíte com 73 testes/707 asserções |
| D-044 | Botão “Alternar colunas” funcional em Clientes | Novo botão **Alternar colunas** no card de busca (ordem: busca → Filtrar → Alternar colunas → Novo cliente) com painel de checkboxes para as colunas de dados (Código, Tipo, Cliente, CPF/CNPJ, Telefone, Município-UF, E-mail, Ativo, Criado em) e “Restaurar padrão”. Cada checkbox chama `toggleCustomerColumn($name)` em `ListCustomers`, alterna `tableColumns.isToggled` e aplica via `applyTableColumnManager()` (persistência em sessão); reset via `resetTableColumnManager()`. Todas as colunas de dados de pessoas passaram a ser `toggleable()` em `CadastroTable::partyColumns`; colunas ocultas por padrão permanecem E-mail, Ativo e Criado em. Gerenciador nativo da tabela desativado (`columnManager(false)`), eliminando a barra vazia | Permissões, filtros, busca, ações em massa, contadores e ordenação preservados. A configuração de colunas é persistida por sessão do usuário. Cobertura: `CadastroFormsTest` (8 testes; posição do botão e alternância/reset via Livewire das colunas E-mail e Código) e suíte com 74 testes/725 asserções |
| D-045 | Ordenação de colunas por arrastar em Clientes | O painel “Alternar colunas” passa a listar todas as colunas de dados com alça de arrastar (`x-sortable` do Filament/SortableJS), checkbox de visibilidade (`toggleCustomerColumn`) e botões ↑/↓ (`moveCustomerColumn`). O front envia os nomes em `reorderCustomerColumns()`, que reordena `$tableColumns` e chama `applyTableColumnManager($this->tableColumns, wasReordered: true)`; a tabela usa `->reorderableColumns()` e mantém seleção e Ações fixas. “Restaurar padrão” (`resetCustomerColumns`) restaura ordem e visibilidade originais | Ordem e visibilidade ficam persistidas na sessão do usuário (não entre dispositivos). Sem migração, sem mudança em Models/Policies/filtros/busca/ações em massa. Impacto isolado na lista de Clientes. Cobertura: `CadastroFormsTest` (9 testes; ordem padrão, reordenação, setas, toggle preservando ordem, reset, persistência em nova instância Livewire) e suíte com 75 testes/739 asserções |
| D-046 | Ordem padrão dos cadastros de pessoas | A ordem demonstrada com Cliente antes de Tipo passa a ser o padrão do sistema em `CadastroTable::partyColumns()`: Código, Cliente, Tipo (PF/PJ), CPF/CNPJ, Telefone, Município-UF, E-mail, Ativo e Criado em (as três últimas ocultas por padrão). A alteração vale para Clientes, Fornecedores, Vendedores e Transportadoras, que compartilham a fábrica de colunas. O botão “Restaurar padrão” e o estado inicial de novas sessões usam essa ordem | Ordem/visibilidade seguem ajustáveis por arrastar, setas e checkboxes e persistidas na sessão do usuário. Nenhuma migração ou mudança em Models/Policies/filtros. Cobertura: `CadastroFormsTest` atualizado (9 testes; ordem padrão, arrastar, setas, toggle, reset e persistência) e suíte com 75 testes/739 asserções |
| D-047 | Cabeçalho da listagem de Clientes sem descrição | Removida a linha “Consulte e gerencie os clientes da empresa.” abaixo do título “Clientes” no cabeçalho da listagem; permanecem eyebrow “Cadastro”, título e cards Total/Ativos/Inativos. O CSS `.acos-page-description` foi mantido por ser usado em relatórios financeiros | Sem impacto funcional ou em filtros/busca/colunas. Cobertura: `CadastroFormsTest` com asserção `assertDontSeeText` para a descrição removida; suíte com 75 testes/740 asserções |
| D-048 | Título único “Cadastro > Clientes” | O cabeçalho da lista de Clientes substitui eyebrow “Cadastro” + título “Clientes” por um único `h1` “Cadastro > Clientes” com a classe `.acos-page-title`, mantendo o mesmo tamanho do título anterior; o separador `>` é `aria-hidden` e os cards de resumo permanecem à direita | Sem impacto funcional. Cobertura: `CadastroFormsTest` com `assertSeeText('Cadastro > Clientes')`; suíte com 75 testes/741 asserções |
| D-049 | Breadcrumb “Cadastro › Clientes” com título “Clientes” abaixo | O cabeçalho da lista de Clientes passa a usar o padrão de breadcrumb do sistema (`.fi-breadcrumbs`, 12px, cinza, chevron) com “Cadastro” como pai e “Clientes” como página atual, seguido do título grande “Clientes” (`.acos-page-title`) abaixo, sem eyebrow | Sem impacto funcional. Cobertura: `CadastroFormsTest` ajustado para o breadcrumb e o título; suíte com 75 testes/744 asserções |
| D-050 | Remoção do cabeçalho interno da tabela de Clientes | Removidos `->heading('Lista de Clientes')` e `->description('Clique em “Editar” para abrir os dados completos.')` da tabela em `CustomerResource`; o card da tabela inicia diretamente no cabeçalho das colunas, mantendo busca, filtros, botões, ações em massa e paginação | Sem impacto funcional. Cobertura: `CadastroFormsTest` com `assertDontSeeText` para o título e a descrição removidos; suíte com 75 testes/745 asserções |
| D-051 | Filtros de Município-UF e Bairro em Clientes | O painel “Filtrar” ganha os campos **Município-UF** (`cityFilter`, opções distintas de `address_city`/`address_state` da empresa, com valor `Cidade|UF` e rótulo `Cidade-UF`) e **Bairro** (`districtFilter`, valores distintos de `address_district`), ambos populados a partir dos cadastros de clientes (incluindo excluídos) via `ListCustomers::getHeader()`. Filtram por igualdade em `getTableQuery()`, combinam por AND com Tipo/Status/Registros, entram no contador de filtros ativos, resetam paginação/seleção e são limpos por `resetCustomerFilters()` | Sem migração nem mudança em Models. Bairro não vira coluna da tabela; é usado apenas como filtro. Opções refletem os dados cadastrais existentes. Painel com rolagem máxima para caber em telas menores. Cobertura: `CadastroFormsTest` ampliado (opções de cidade/bairro no HTML + filtragem combinada via Livewire + reset); suíte com 75 testes/759 asserções |
| D-052 | Impressão da Ficha de Cadastro do cliente (PDF) | Nova rota autenticada `/customers/{customer}/print` (`customers.print`, Policy `view` do cliente) servida por `CustomerPrintController` e view A4 `clientes/print` com marca/empresa, título “Ficha de Cadastro”, badges de tipo/situação/contribuinte e seções Identificação, Contato, Endereço e Observações. Ação **Imprimir / PDF** (ícone `heroicon-o-printer`, abre em nova aba, oculta para excluídos) aparece antes de Editar nas ações da lista e no cabeçalho de `EditCustomer`; o botão “Imprimir / Salvar PDF” aciona `window.print()` como na OS. Na ficha, o código do cliente é somente numérico (apenas dígitos de `code`, ex.: `CLI-0001` → `0001`; código manual `ESPECIAL-42` → `42`) | O código interno do cadastro permanece `CLI-0001` (prefixo por empresa), alterando apenas a apresentação na ficha. Sem migração. Acesso restrito por Policy: qualquer papel da empresa visualiza, usuários de outra empresa recebem 403 e visitantes vão para o login. Cobertura: `ClienteImpressaoTest` (3 testes: dados completos + código numérico + autorização, código manual numérico, ação antes de Editar/URL/ícone/nova aba) e suíte com 78 testes/804 asserções |
| D-053 | Código interno do cliente somente numérico | O cliente passa a usar código numérico de 4 dígitos no padrão `0001` (`Customer::AUTO_CODE_PREFIX = ''`): `HasAutoCode` com prefixo vazio busca o maior código somente-dígitos da empresa e gera `sprintf('%04d', max+1)`; mutator em `Customer::code` remove não-dígitos e normaliza para 4 dígitos (ex.: `ESPECIAL-9` → `0009`, `123` → `0123`); o campo Código no formulário do cliente (`CadastroForm::partySection(..., numericCode: true)`) valida `regex:/^\d{4,}$/` com mensagem própria, mantendo unicidade por empresa. Migration `2026_12_27_000017_make_customer_codes_numeric` converteu códigos existentes (dígitos preservados, colisões realocadas) e foi aplicada no banco local (`CLI-0001`/`CLI-0002` → `0001`/`0002`) | Fornecedores, vendedores, transportadoras e funcionários mantêm prefixos `FOR/VEN/TRA/FUN-0001`. A ficha impressa continua exibindo o código numérico. Migration irreversível (down vazio) por não preservar o formato antigo. Cobertura: `CadastroFormsTest` atualizado + novo teste de padrão numérico/normalização; `ClienteImpressaoTest` ajustado; suíte com 79 testes/808 asserções |
| D-054 | Remoção de badges e título “Identificação” na ficha do cliente | A ficha A4 deixa de exibir a faixa de badges (Tipo, Situação, Contribuinte) e o título de seção “Identificação” com sua linha divisória; o grid de identificação inicia diretamente sob o cabeçalho da ficha, mantendo as seções Contato, Endereço e Observações. CSS dos badges removido da view | Sem impacto funcional ou em dados. Cobertura: `ClienteImpressaoTest` com `assertDontSeeText` para badges e “Identificação”; suíte com 79 testes/812 asserções |
| D-055 | Cards de resumo integrados aos filtros da lista de Clientes | Os cards Total/Ativos/Inativos deixam de contar a empresa inteira e passam a refletir o conjunto filtrado: `ListCustomers::getHeader()` monta `$summaryQuery` com a empresa, aplica `applyCustomerFilters($summaryQuery, includeStatus: false)` (Tipo, Município-UF, Bairro e Registros) e `applySearchToTableQuery()` (busca atual da tabela), e calcula total/ativos/inativos sobre esse recorte. O filtro Status não entra no resumo porque os próprios cards representam a quebra por status; ao selecionar Tipo=PF ou PJ os cards exibem as quantidades daquele tipo em total, ativos e inativos | Filtros continuam resetando página e seleção; “Limpar filtros” não limpa a busca (que tem botão próprio). Sem migração. Cobertura: `CadastroFormsTest` com novo teste cobrindo cards por Tipo, Município-UF, Bairro, Status (sem alterar cards), busca e reset; suíte com 80 testes/844 asserções |
| D-056 | Documento de funcionalidades do sistema para produção | Solicitação registrada em 27/12/2026: ao finalizar o sistema e colocá-lo em produção, produzir um documento das funcionalidades do ACOS-ERP (seção 10.3), em linguagem explicativa como os resumos entregues a cada bloco, cobrindo menus, telas, botões, filtros, ações, permissões e fluxos por módulo, com capturas de tela, atualizado até a versão implantada em produção | Pendência de documentação para o encerramento; não altera código nem escopo funcional agora. Deve acompanhar a release de produção |
| D-057 | “Salvar” no breadcrumb e botão primário das páginas de criação de cadastros | `HasCadastroFormLayout` sobrescreve `getBreadcrumb()` (retorna “Salvar” quando a página é `CreateRecord`) e `getCreateFormAction()` (rótulo “Salvar”) para Clientes, Fornecedores, Vendedores, Transportadoras e Funcionários. O título “Criar Cliente/Fornecedor/…” e a ação “Salvar e criar outro” permanecem; páginas de edição continuam com breadcrumb “Editar” e botão “Salvar alterações” | Mudança apenas de rótulos/UX; nenhuma regra de negócio alterada. Cobertura: `CadastroFormsTest` verificando duas ocorrências de “Salvar” (breadcrumb + botão) na página de criação; suíte com 80 testes/848 asserções |
| D-058 | Renomear “Salvar e criar outro” para “Salvar e inserir novo” | `HasCadastroFormLayout` sobrescreve `getCreateAnotherFormAction()` com o rótulo **“Salvar e inserir novo”**, aplicado às páginas de criação de Clientes, Fornecedores, Vendedores, Transportadoras e Funcionários | Apenas rótulo/UX; comportamento de salvar e permanecer na tela de criação permanece igual. Cobertura: `CadastroFormsTest` atualizado (80 testes/848 asserções) |
| D-059 | Breadcrumb e título da página de criação de cliente | `CreateCustomer` sobrescreve `getBreadcrumbs()` (retorna `[CustomerResource::getUrl('index') => 'Cadastro', 'Cliente novo']`) e `getTitle()` (“Novo cliente”), substituindo “Clientes › Salvar” e “Criar Cliente”. Botões “Cancelar”, “Salvar e inserir novo” e “Salvar” permanecem; os demais cadastros continuam com breadcrumb “Salvar” e título “Criar …” | Apenas apresentação/UX. Cobertura: `CadastroFormsTest` atualizado (breadcrumb, título e contagem de “Salvar”); suíte com 80 testes/850 asserções |
| D-060 | Capitalização do título “Novo Cliente” | O título da página de criação de cliente passa de “Novo cliente” para **“Novo Cliente”**, com a primeira letra de Cliente em maiúscula; breadcrumb “Cadastro › Cliente novo” permanece | Apenas texto/UX. Cobertura: `CadastroFormsTest` atualizado; suíte com 80 testes/851 asserções |
| D-061 | Remover subheading das páginas de criação de cadastros | `HasCadastroFormLayout::getSubheading()` passa a retornar `null` em páginas `CreateRecord`, removendo “Preencha os dados e cadastre. Você pode editar depois.” de Clientes, Fornecedores, Vendedores, Transportadoras e Funcionários. A página de edição mantém “Atualize os dados cadastrais e salve as alterações.” | Apenas apresentação/UX. Cobertura: `CadastroFormsTest` com `assertDontSeeText`; suíte com 80 testes/852 asserções |
| D-062 | Remover texto de ajuda do Código do cliente e documentar a regra no documento final | O campo Código do cliente deixa de exibir o helper “Somente números (ex.: 0001). Vazio = automático.” para deixar o formulário mais limpo; a regra (somente números, 4+ dígitos, padrão `0001`, vazio = automático) passa a constar obrigatoriamente no documento de funcionalidades para produção, na seção 10.3, junto com a explicação dos filtros, cards integrados, Registros, alternância/reordenação de colunas, ficha em PDF e rótulos das telas de cliente. Os demais cadastros mantêm o helper “Vazio = automático.” | Apenas apresentação/UX e documentação. Cobertura: `CadastroFormsTest` com `assertDontSeeText` para o helper removido; suíte com 80 testes/853 asserções |
| D-063 | Remover textos de ajuda de CEP e Município dos cadastros | `CadastroForm` deixa de exibir “Digite o CEP para preencher o endereço automaticamente.” e “Selecione a UF e digite para buscar o município.” por serem intuitivos; os comportamentos de preenchimento automático (ViaCEP) e busca de município por UF (IBGE) permanecem e foram registrados como conteúdo obrigatório do documento final (seção 10.3) | Apenas apresentação/UX e documentação. Cobertura: `CadastroFormsTest` com `assertDontSeeText` para os dois textos; suíte com 80 testes/855 asserções |
| D-064 | Replicar padrão de criação aos demais cadastros e trocar Funcionários/Transportadoras de posição | As páginas `CreateSupplier`, `CreateSeller`, `CreateCarrier` e `CreateEmployee` sobrescrevem `getTitle()` e `getBreadcrumbs()` no mesmo padrão de Cliente: “Cadastro › Fornecedor novo / Vendedor novo / Transportadora nova / Funcionário novo” com títulos “Novo Fornecedor”, “Novo Vendedor”, “Nova Transportadora” e “Novo Funcionário”. O helper “Vazio = automático.” do campo Código é removido dos demais cadastros (campo fica limpo como em Cliente). No grupo Cadastros, `EmployeeResource` passa a `navigationSort = 4` e `CarrierResource` para `5`, deixando a ordem Clientes, Fornecedores, Vendedores, Funcionários, Transportadoras | Os demais cadastros mantêm códigos com prefixo (`FOR`, `VEN`, `TRA`, `FUN-0001`) e regras próprias. Sem migração. Cobertura: `CadastroFormsTest` com títulos/breadcrumbs e ausência do helper nas 4 telas + teste de ordem de navegação; suíte com 81 testes/872 asserções |
| D-065 | Compactar linhas da tabela de Clientes e alinhar cabeçalhos aos valores | Em `theme.css`, `.fi-ta-cell` passa a `padding: 0.625rem` (10px vertical), `.fi-ta-header-cell` a 10px vertical e `.fi-ta-text-item` dentro das células recebe `padding: 0`. Isso elimina o padding interno herdado do Filament (16px 12px) que deixava cada linha com ~81px e deslocava o conteúdo 12px à direita em relação ao título; resultado: linhas de ~43px, cabeçalhos e valores alinhados à esquerda e ações/ícones centralizados na linha | Vale para todas as tabelas Filament (cadastros e demais listas). Sem migração. Validado visualmente por medição no navegador (linha 81px → 43px; cabeçalho 41px; alinhamento x idêntico) e suíte com 81 testes/872 asserções |
| D-066 | Replicar layout de lista de Clientes nos demais cadastros | Novo trait `HasCadastroListHeader` + view compartilhada `filament.resources.cadastros.pages.list-header` + `CadastroBulkActions::toggle()` aplicados a Fornecedores, Vendedores, Transportadoras e Funcionários. Todos ganham cards integrados aos filtros, busca, Filtrar, Alternar colunas (visibilidade/ordem por arrastar/setas/restaurar), botão de cadastro, tabela compacta e Ativar/Inativar em massa. Filtros adaptados: Fornecedores (Tipo, Status, Fornecimento, Município-UF, Bairro, Registros); Vendedores/Transportadoras (Tipo, Status, Município-UF, Bairro, Registros); Funcionários (Status, Cargo, Setor, Município-UF, Bairro, Registros). Colunas de Funcionários Nome/Cargo/Admissão tornam-se ocultáveis/reordenáveis. Placeholders de busca encurtados para não cortar em Fornecedores/Vendedores/Transportadoras | Remove os filtros nativos da tabela desses 4 recursos (substituídos pelos filtros próprios do header); Customer permanece com sua implementação própria. Sem migração. Cobertura: novo `CadastrosListLayoutTest` (3 testes: layout/filtros/cards nas 4 listas, integração completa em Fornecedores, filtros/colunas/permissões em Funcionários) e suíte com 84 testes/1046 asserções |
| D-067 | Códigos de cadastros, produtos e serviços somente numéricos (padrão obrigatório — lembrete) | Registrado como padrão do sistema e lembrado para produção (seção 10.4): códigos de Clientes, Fornecedores, Vendedores, Funcionários, Transportadoras, Produtos e Serviços não são alfanuméricos, apenas numéricos, sequenciais com zeros à esquerda (ex.: `0001`), automáticos quando vazios, únicos por empresa e normalizados para dígitos na entrada manual. Não usar prefixos de letras (`FOR-`, `VEN-`, `FUN-`, `TRA-`) nem códigos alfanuméricos | Situação atual: somente Clientes já cumpre o padrão; Fornecedores, Vendedores, Funcionários, Transportadoras, Produtos e Serviços precisam ser convertidos (código, formulário, migração de dados existentes, exibição em lista/ficha e testes) antes da produção. Nenhuma alteração de código nesta anotação |
| D-068 | Converter todos os cadastros e Produtos para códigos somente numéricos | `HasAutoCode` passa a gerar apenas códigos numéricos (`0001`…) e normalizar entrada (somente dígitos, 4+ com zeros à esquerda) para Clientes, Fornecedores, Vendedores, Funcionários e Transportadoras; constantes de prefixo (`FOR`, `VEN`, `TRA`, `FUN`) removidas. O campo `sku` de Produtos (que atende produtos e serviços no catálogo atual) recebe a mesma regra no model (`Product::booted` + mutator `sku`) e no formulário (`ProductResource`: opcional/automático, `regex ^\d{4,}$`, unicidade por empresa). Migration `2026_12_27_000018_make_cadastro_product_codes_numeric` converte os códigos/SKU existentes (dígitos preservados com padding, colisões realocadas, ativos primeiro) e foi aplicada no banco local (`FOR-0001/0002` → `0001/0002`, `VEN-0001/0002` → `0001/0002`, `FUN-0001/0002` → `0001/0002`, `ELET-01` → `0001`, `123` → `0123`; fornecedor excluído ficou `0003`). O exportador Toledo continua ignorando SKUs legados não numéricos | Serviços ainda não têm catálogo próprio; ao criá-lo deve usar o mesmo padrão numérico. Testes de Estoque/Toledo/OS/Produtos atualizados para SKUs numéricos (o teste de SKU não numérico do exportador usa inserção direta no banco). Cobertura: `CadastroFormsTest` com teste de códigos numéricos para todos os cadastros e produtos; suíte com 85 testes/1055 asserções |
| D-069 | Novo módulo Vendas: Pedidos de venda e Vendas | Criado o módulo `Vendas` (`modules_statuses.json`, provider, migrations `000019`–`000022`): tabelas `sales_orders`, `sales_order_items`, `sales`, `sale_items`; enums `SalesOrderStatus` (Rascunho/Confirmado/Cancelado) e `SaleItemType` (Produto/Serviço). Pedido de venda registra cliente, vendedor, data, prazo de entrega, forma de pagamento (Financeiro), condições/prazos, parcelas (1–120), 1º vencimento, intervalo entre parcelas (1–365 dias), desconto, informações da negociação e itens (produto opcional, descrição, quantidade, valor unitário, custo opcional, subtotal), com totais de produtos/serviços/total recalculados pelo `SaleService`. Confirmação (`confirmOrder`): exige rascunho, ao menos 1 item, total > 0, forma de pagamento válida da empresa, 1º vencimento e parcelas/intervalo válidos; gera `Sale` com número sequencial por empresa (`#0001`), `sales_order_id`/`sales_order_number`, cópia de todos os campos da negociação e dos itens em `sale_items`, marca o pedido como Confirmado (`confirmed_at`) e emite notificação; pedidos confirmados/cancelados não editam itens nem podem ser reconfirmados; cancelamento só em rascunho. UI Filament no grupo Vendas: `SalesOrderResource` (formulário em seções, Relation Manager “Itens do pedido”, ações Confirmar/Cancelar/Abrir venda/Excluir/Restaurar/Excluir definitivamente e ações no cabeçalho da edição) e `SaleResource` (lista somente leitura + página Visualizar com Dados da venda, Condições da negociação e Itens da venda). Policies: visualização para qualquer papel da empresa; gestão de pedidos (criar/editar/confirmar/cancelar) para Admin/Gestor; venda somente leitura e sem exclusão; isolamento por tenant. Não gera movimentação de estoque nem lançamentos financeiros automáticos nesta entrega | Dados da negociação (prazos, parcelas, forma de pagamento, desconto, observações) ficam persistidos tanto no pedido quanto na venda como snapshot imutável. Cobertura: novo `VendasTest` (3 testes: criação/itens/cálculo/confirmação→venda com cópia completa; validações de confirmação/isolamento entre empresas/cancelamento; telas Filament, ação Confirmar via tabela, políticas por papel e visualização da venda) e suíte com 88 testes/1141 asserções; migrations aplicadas no banco local |
| D-070 | Status ampliado e layout padrão em Pedidos de venda | Novo enum `SalesOrderStatus`: Orçamento (padrão), Pedido, Aberto, Faturado, Em Andamento, Finalizado, Cancelado, Aguardando Peças e Aprovado; migration `2026_12_27_000023` mapeia status antigos. Confirmação (`confirmOrder`) permitida em pedido sem venda e com status confirmável (não Finalizado/Cancelado), cria a Venda e define o pedido como **Pedido**; itens ficam bloqueados após gerar venda; status editável até Finalizado/Cancelado. Lista de Pedidos de venda sem cards, com header próprio (busca, Filtrar Status/Forma de pagamento/Registros, Alternar colunas com reordenação, Novo pedido de venda) e tabela compacta com todas as colunas ocultáveis. Formulário unificado em um único cartão denso de 12 colunas (Status no topo; Desconto e Informações da negociação juntos); criação com breadcrumb “Vendas › Pedido de venda novo”, título “Novo Pedido de Venda”, botões Cancelar / Salvar e inserir novo / Salvar alinhados à direita e sem subheading | Lista de Vendas permanece como estava (somente leitura). Cobertura: `VendasTest` atualizado (status, layout sem cards, textos/botões, confirmação/validações); suíte com 88 testes/1157 asserções |
| D-071 | Capitalização dos rótulos de cartões em Meios de pagamento | `PaymentMethodType::label()` passa a exibir **Cartão de Crédito** e **Cartão de Débito** (primeira letra de Crédito/Débito em maiúscula), refletindo no formulário e na lista de Meios de pagamento | Apenas texto/UX; valores armazenados (`credit_card`, `debit_card`) inalterados. Cobertura: `FinanceiroTest` com verificação dos rótulos; suíte com 89 testes/1159 asserções |
| D-072 | Capitalização de “Transferência Bancária” | `PaymentMethodType::BankTransfer->label()` passa a exibir **Transferência Bancária**; rótulos de meios de pagamento ficam: Dinheiro, PIX, Cartão de Crédito, Cartão de Débito, Transferência Bancária, Boleto e Outro | Apenas texto/UX; valor armazenado `bank_transfer` inalterado. Cobertura: `FinanceiroTest` com verificação do rótulo; suíte com 89 testes/1159 asserções |
| D-073 | Permitir reutilizar nome de meio de pagamento após exclusão lógica | Causa do erro ao cadastrar PIX: existia um registro PIX excluído logicamente (`deleted_at`) e a constraint única `(company_id, name)` considerava também os excluídos. Migration `2026_12_27_000024` remove a constraint antiga e cria índice único parcial `payment_methods_company_id_name_active_unique ON payment_methods (company_id, name) WHERE deleted_at IS NULL` (compatível com PostgreSQL e SQLite); a validação `unique` do formulário passa a aplicar `whereNull('deleted_at')`. No banco local o PIX excluído foi restaurado/ativado e o nome “Carão de Crédito ” foi corrigido para “Cartão de Crédito” | Nomes continuam únicos entre meios de pagamento ativos; excluídos ficam no histórico/lixeira e podem ser restaurados. Cobertura: `FinanceiroTest` com teste de reutilização de nome após exclusão lógica; suíte com 90 testes/1163 asserções |
| D-074 | Meios de pagamento no layout padrão e tipo “Crediário” | O tipo `PaymentMethodType::Other` passa a exibir o rótulo **Crediário** (valor `other` preservado). A lista de Meios de pagamento passa a usar o layout padrão: header próprio “Financeiro › Meios de pagamento” com cards Total/Ativos/Inativos integrados aos filtros, busca, Filtrar (Tipo/Status/Registros), Alternar colunas com reordenação por arrastar/setas e restaurar padrão, Novo meio de pagamento, tabela compacta com todas as colunas ocultáveis, ações em ícones e Ativar/Inativar em massa; removidos barra nativa e filtros nativos. Formulário em cartão único 12 colunas; criação com breadcrumb “Financeiro › Meio de pagamento novo”, título “Novo Meio de Pagamento”, ações Cancelar / Salvar e inserir novo / Salvar e sem subheading; edição com ações à direita | Layout compartilhado com Cadastro via view comum (variável de breadcrumb pai “Financeiro”). Sem migração de dados. Cobertura: `FinanceiroTest` com teste do layout/cards/filtros/colunas/bulk e do rótulo Crediário; suíte com 91 testes/1200 asserções |
| D-075 | Reordenar meios de pagamento por arraste | Migration `2026_12_27_000026` adiciona `payment_methods.position` (unsigned int, índice company_id+position), preenchendo a ordem existente por nome; `PaymentMethod` atribui automaticamente a próxima posição por empresa ao criar. A tabela usa `defaultSort('position')` e `reorderable('position')` nativo do Filament (SortableJS), com gatilho nativo oculto; o header padrão ganhou botão **Reordenar**, que alterna para **Concluir ordem** via `toggleTableReordering()`, exibindo alças de arraste, instrução “Arraste e solte os registros na ordem.” e persistindo a nova ordem a cada soltura. Reordenação autorizada para Admin/Gestor/Financeiro. Selects de forma de pagamento em Vendas (formulário e filtro) e Financeiro (baixa de lançamentos) passam a ordenar por `position` e depois `name` | Ordem é por empresa; filtros/busca não impedem a reordenação (subconjunto mantém posições relativas). Cobertura: `FinanceiroTest` com teste de reordenação via `reorderTable`, posições persistidas, nova posição automática e permissão; suíte com 92 testes/1207 asserções |
| D-076 | Restaurar ações em massa em Meios de pagamento | O CSS que ocultava a barra nativa `.fi-ta-header-toolbar` na lista de Meios de pagamento (para esconder o gatilho nativo de reordenação) também ocultava o menu de ações em massa. A regra foi refinada: a barra fica oculta quando não há seleção, aparece apenas quando há registros selecionados (contendo “Abrir ações”) e o botão nativo de reordenar é oculto individualmente, mantendo o botão próprio “Reordenar/Concluir ordem” no header | Ações em massa disponíveis: Ativar, Inativar, Excluir selecionado, Restaurar selecionado e Forçar exclusão selecionado (conforme permissão). Cobertura: teste existente de bulk em `FinanceiroTest` + verificação visual no navegador; suíte com 92 testes/1207 asserções |
| D-077 | Barra de ações em massa sempre alinhada à esquerda (padrão global) | A barra de ações em massa das listas com header próprio passa a ser alinhada à esquerda via CSS global `.fi-page:has(.acos-list-header) .fi-ta-header-toolbar { justify-content: flex-start; }` (mesmo padding/borda do tema); no Meios de pagamento foi removido o alinhamento à direita e mantida apenas a ocultação do botão nativo de reordenar. Verificadas as telas Clientes, Fornecedores, Funcionários, Pedidos de venda e Meios de pagamento: em todas o botão “Abrir ações” fica na mesma posição à esquerda (x=325, card x=304) | Padrão registrado no MASTER §5.16 para novas listas: ações em massa nunca à direita. Cobertura: verificação visual nas telas + suíte com 92 testes/1207 asserções |
| D-078 | Remover “Alternar colunas” de Meios de pagamento e ordenar selects pela posição configurada | A lista de Meios de pagamento exibe apenas a reordenação de linhas por arraste (**Reordenar/Concluir ordem**); o botão/painel “Alternar colunas” foi removido apenas nessa lista (view compartilhada ganhou flag `showColumnManager`, `PaymentMethodResource` removeu `reorderableColumns()` e `ListPaymentMethods` deixou de expor métodos/estado de colunas). Novo helper `PaymentMethod::orderedOptions($company, $onlyActive)` ordena por `position` e depois `name` e é usado nos selects de forma/meio de pagamento: Pedido de venda (formulário), filtro de Pedidos de venda, filtro de Vendas e baixa de Lançamentos financeiros; `FinancialEntryResource` também corrigido para ordenar por posição | Demais listas mantêm “Alternar colunas” com arraste normalmente. Cobertura: `FinanceiroTest` atualizado (sem Alternar colunas/Restaurar padrão; novo teste de `orderedOptions` respeitando posição, ativos e inativos) e suíte com 93 testes/1210 asserções |
| D-079 | Meios de pagamento padrão protegidos e personalizados ilimitados | Coluna `payment_methods.is_system` (migration `2026_12_27_000027`) marca os 7 meios padrão e os garante para empresas existentes; `FinanceiroServiceProvider` cria automaticamente os 7 padrões em toda nova empresa via `PaymentMethod::ensureSystemDefaults()` (inserção via DB para não ser afetada pelo tenant do Filament). Padrões só podem ser ativados/inativados: nome e tipo ficam desabilitados no formulário e protegidos por evento `updating` no model; exclusão e força-exclusão bloqueadas por eventos `deleting`/`forceDeleting`, política (`PaymentMethodPolicy::delete/forceDelete`), ação de linha oculta e ações em massa com autorização individual. Meios personalizados (`is_system = false`) continuam ilimitados, editáveis e excluíveis; novos tipos **Vale Refeição** e **Vale Alimentação** adicionados a `PaymentMethodType` | Ordem por arraste e selects continuam usando `position`; padrões inativados somem dos selects ativos mas permanecem na lista (filtro Status). Cobertura: `FinanceiroTest` atualizado (layouts contando padrões, reorder/orderedOptions) + novo teste de padrões protegidos e personalizados ilimitados; suíte com 94 testes/1238 asserções |
| D-080 | Meios de pagamento padrão editáveis, renomeáveis e excluíveis (mudança de plano) | Revertida a proteção da D-079: removidos eventos de bloqueio em `PaymentMethod` (updating/deleting/forceDeleting), removidas sobrescritas de `PaymentMethodPolicy::delete/forceDelete`, reabilitados Nome/Tipo no formulário de edição, exibida ação Excluir para todos e removidas autorizações individuais restritivas nas ações em massa. Os 7 meios padrão continuam sendo pré-cadastrados automaticamente para toda empresa (e backfill por migration), mas podem ser editados, renomeados, inativados, excluídos/força-excluídos e reordenados livremente; meios personalizados ilimitados seguem disponíveis com os tipos extras Vale Refeição e Vale Alimentação | `is_system` permanece apenas como marcador de origem, sem restrição. Cobertura: `FinanceiroTest` atualizado (padrões podem ser renomeados, mudar tipo, excluir e força-excluir; nova empresa continua recebendo os 7 padrões; personalizados ilimitados) e suíte com 94 testes/1236 asserções |
| D-081 | Tipo de meio de pagamento livre com sugestões (remove enum fechado) | Removido o enum `PaymentMethodType` e o cast de `type` em `PaymentMethod`: o campo **Tipo** vira texto livre (máx. 50) com `datalist` sugerindo os tipos padrão (Dinheiro, PIX, Cartão de Crédito, Cartão de Débito, Transferência Bancária, Boleto, Crediário, Vale Refeição, Vale Alimentação) + tipos já cadastrados pela empresa (`PaymentMethod::typeOptions()`), permitindo criar valores como `PIX Máquina` ou `Carteira Digital` sem misturar relatórios. Migration `2026_12_27_000028` converte valores antigos (`pix`, `cash`, `other`, `meal_voucher` etc.) para os rótulos; filtro Tipo da lista usa tipos dinâmicos; busca cobre Nome e Tipo; defaults usam rótulos | Sem impacto em relatórios existentes (não agrupam por tipo ainda). Cobertura: `FinanceiroTest` atualizado (novo teste de tipo personalizado `PIX Máquina`/`Carteira Digital`, filtro e cards; testes ajustados para tipos em texto) e suíte com 94 testes/1240 asserções |
| D-082 | Corrigir retorno à lista após salvar/cancelar meio de pagamento | O fluxo padrão do Filament redirecionava a criação para a edição e o botão Cancelar usava `document.referrer ? history.back() : url`, fazendo o usuário clicar Cancelar duas vezes para voltar à lista. Em `CreatePaymentMethod`, `getRedirectUrl()` passa a retornar a lista (`PaymentMethodResource::getUrl('index')`) após Salvar; em `CreatePaymentMethod` e `EditPaymentMethod`, `getCancelFormAction()` é sobrescrito com link direto para a lista (âncora, sem history.back) | “Salvar e inserir novo” continua mantendo a tela de criação. Cobertura: verificação no navegador (Salvar leva direto a `/payment-methods`; Cancelar na edição é âncora direta para a lista) e suíte com 94 testes/1240 asserções |
| D-083 | Remover sugestões genéricas de vale e usar VR e Sodexo | `PaymentMethod::DEFAULT_TYPES` passa a sugerir **VR** e **Sodexo** no lugar de “Vale Refeição” e “Vale Alimentação”, mantendo texto livre para outros nomes. Migration `2026_12_27_000029` converte registros existentes com tipos genéricos: nome contendo Sodexo → `Sodexo`; demais → `VR` (no banco local, o meio Sodexo ficou com tipo Sodexo e VR permaneceu VR) | Sem impacto funcional; filtro/tipo continuam dinâmicos. Cobertura: `FinanceiroTest` ajustado (sugestões sem Vale Refeição/Alimentação, com VR e Sodexo) e suíte com 94 testes/1236 asserções |
| D-084 | Finalidade dos meios de pagamento (Ambos/Recebimentos/Pagamentos) | Nova coluna `payment_methods.purpose` (migration `2026_12_27_000030`, enum `PaymentMethodPurpose` com `both`/`receivable`/`payable`, padrão `both`) e campo **Finalidade** no formulário e filtro da lista. Meios padrão: **Crediário** = Recebimentos; **Dinheiro, Cartão de Crédito, Cartão de Débito, PIX, Boleto e Transferência Bancária** = Ambos, permitindo pagar fornecedores com cartão de crédito e receber de clientes. Meios personalizados livres (ex.: VR/Sodexo → Recebimentos). Selects e validações por direção: baixa de lançamento a pagar mostra Ambos+Pagamentos; baixa a receber e Pedido de venda mostram Ambos+Recebimentos (`PaymentMethod::orderedOptions($company, direction: ...)`, `isAvailableFor()`); `FinancialSettlementService` e `SaleService` rejeitam meios incompatíveis. `is_system` continua só como origem | Sem duplicar cadastros; alterar a finalidade no formulário muda imediatamente onde o meio aparece. Cobertura: novo teste em `FinanceiroTest` (finalidades padrão, selects por direção, filtro da lista, baixa a pagar com Cartão de Crédito aceita e VR recusada, baixa a receber recusa Folha de Pagamento) e em `VendasTest` (pedido recusa meio só de pagamentos e aceita Cartão de Crédito); suíte com 96 testes/1269 asserções |
| D-085 | Contas a pagar e receber no layout padrão | O menu “Lançamentos financeiros” passa a se chamar **Contas a pagar e receber** (rota `/financial-entries` preservada), com header padrão: cards **Total**, **Em aberto** e **Vencidas** (novo variante de card danger) integrados aos filtros (Tipo, Vencimento, busca e Registros; Status fora do resumo), busca por Descrição/Cliente/Fornecedor/Documento, filtros Tipo/Status/Vencimento (Vencidas, Vencem hoje, Próximos 7 dias, Este mês)/Registros, **Alternar colunas** com arraste/setas e persistência, botão **Nova conta** e tabela compacta com Descrição, Tipo, Cliente/Fornecedor, Vencimento (vermelho se vencida), Valor, Baixado, Saldo, Status e colunas opcionais (Parcela, Condição, Plano de contas, Documento, Criado em); valores em pt-BR (`Money::formatCents`). Ações em ícones: Baixar (modal com valor padrão igual ao saldo em aberto, meios filtrados pela finalidade da direção), Editar, Cancelar, Excluir, Restaurar, Forçar exclusão; ações em massa com autorização individual. Formulário em cartão único “Dados da conta” (12 colunas densas) com título dinâmico “Nova conta a pagar/receber” e “Editar conta a pagar/receber”, breadcrumb “Financeiro › Conta a pagar/receber”, botões Cancelar/Salvar e inserir novo/Salvar, Salvar redireciona para a lista, Cancelar é link direto para a lista; na edição só descrição, documento, datas e observações são editáveis. Corrigido ainda o select de Cliente que ordenava por `customers.position` (coluna inexistente) e causava erro 500 na edição de contas a receber. O card de ações rápidas do dashboard vira “Nova conta” | Valores em centavos preservados; baixas parciais/totais e cancelamento seguem as regras existentes; lançamentos com baixa não podem ser excluídos/cancelados; filtros de Vencimento consideram pendências (Em aberto/Baixa parcial) e “Este mês” inclui qualquer status. Cobertura: novos testes em `FinanceiroTest` (layout, cards, busca, filtros, ações e baixa parcial via tabela, exclusão em massa, formulário de criação via Livewire, edição de conta a pagar e a receber) e `UiTest` atualizado; suíte com 98 testes/1378 asserções; verificação visual no navegador |
| D-086 | Separar Contas a pagar e Contas a receber em dois menus (substitui o menu combinado da D-085) | Removido o recurso/menu combinado “Contas a pagar e receber” (`/financial-entries`) e criados dois recursos Filament no grupo Financeiro com base abstrata compartilhada `Concerns\FinancialAccountResource` e páginas abstratas `CreateFinancialAccountEntry`/`EditFinancialAccountEntry`/`ListFinancialAccountEntries`: **Contas a pagar** (`PayableResource`, `/accounts-payable`, ícone seta para cima, sort 4, `payable`, Fornecedor, plano de despesa, meios Ambos+Pagamentos) e **Contas a receber** (`ReceivableResource`, `/accounts-receivable`, ícone seta para baixo, sort 5, `receivable`, Cliente, plano de receita, meios Ambos+Recebimentos); Relatórios financeiros vai para sort 6. `getEloquentQuery()` filtra pelo tipo do recurso (editar registro do tipo oposto pela rota retorna 404) e os serviços recebem o tipo injetado pela página de criação (não há campo, filtro nem coluna Tipo). Cada lista mantém o layout padrão com cards Total/Em aberto/Vencidas escopados, busca específica (Fornecedor/Cliente), filtros Status/Vencimento/Registros, Alternar colunas, tabela compacta e ações por ícone (Baixar com meios da direção e valor padrão igual ao saldo; Editar; Cancelar; Excluir; Restaurar; Forçar exclusão) e ações em massa com autorização individual. Formulários em cartão único “Dados da conta a pagar”/“Dados da conta a receber” com títulos “Nova/Editar conta a pagar/receber”, breadcrumb próprio, botões Cancelar/Salvar e inserir novo/Salvar, Salvar volta para a lista do menu e Cancelar é link direto; cards de ações rápidas do dashboard passam a “Nova conta a pagar” e “Nova conta a receber” | Nenhum dado migrado (mesma tabela `financial_entries`); regras de baixa, cancelamento, exclusão e políticas permanecem as mesmas; relatórios e dashboard continuam usando `FinancialReportService` por direção. Cobertura: testes de `FinanceiroTest` reescritos para os dois menus (listas escopadas, cards, filtros, busca, baixa parcial com PIX a receber e Cartão de Crédito a pagar, exclusão em massa, bloqueio de rota cruzada 404, criação/edição por formulário em ambos) e `UiTest` atualizado (atalhos por papel e estados vazios dos dois menus); suíte com 100 testes/1474 asserções; verificação visual das duas listas e dos dois formulários no navegador |
| D-087 | Plano de contas completo Modelo B por empresa (todos os regimes, incluindo MEI) | `AccountType` ampliado para 7 tipos (`asset`, `liability`, `equity`, `income`, `deduction`, `cost`, `expense`) com rótulos/cores, `isPayable()`/`isReceivable()` e `allowedAccountTypes()`/`accountTypeLabel()` em `FinancialEntryDirection`. `FinancialEntryService` passou a aceitar contas de Dedução, Custo ou Despesa em contas a pagar e somente Receita em contas a receber, recusando Ativo/Passivo/PL e demais tipos; os selects de Conta do plano de contas nas telas de Contas a pagar/receber filtram pelos mesmos tipos. Criado `DefaultChartOfAccounts` com 330 contas em 4 níveis (sintéticas sem lançamento; analíticas lançáveis) separando grupos 1–6 e todas as necessidades da ACOtech e de clientes: revenda de software de terceiros (receita 4.01.05 / custo 5.02.02), CLT x PJ técnico (5.01.01/5.01.02) e administrativo/comercial (6.01.01/6.01.02), DAS Simples (4.02.08.001) e DAS-MEI (4.02.08.002), tributos e créditos de todos os regimes (ISS/ICMS/PIS/Cofins/IBS/CBS/IRPJ/CSLL), linhas de recorrência e locação cadastradas para uso futuro. `ChartOfAccount::ensureDefaultPlan()` cria o plano em bloco via query builder (sem auditoria), idempotente e por empresa; chamado em `Company::created` e pela migration `2026_12_28_000031` para empresas existentes sem contas ativas (ACOtech recebeu as 330 contas; as 2 contas antigas soft-deleted foram preservadas) | Modelo B: Ativo/Passivo/PL cadastrados como referência, mas fora da operação de contas a pagar/receber; sem partidas dobradas, ECD/ECF ou SPED Fiscal nesta entrega. Cobertura: novos testes em `FinanceiroTest` (estrutura completa, tipos, contas sintéticas/analíticas, revenda de software, DAS-MEI, idempotência, isolamento por empresa e validação direção × tipo de conta) + verificação visual das opções nos formulários; suíte com 102 testes/3493 asserções |
| D-088 | Plano de contas no layout padrão do sistema, sem cards | A lista de Plano de contas (`ChartOfAccountResource`/`ListChartOfAccounts`) passou a usar o header padrão compartilhado com a nova flag `showSummaryCards = false` (sem cards Total/Ativos/Inativos), breadcrumb “Financeiro › Plano de contas”, título grande, busca “Buscar por Código ou Nome”, botão Filtrar (Tipo com os 7 tipos, Aceita lançamentos Sim/Não, Status Ativas/Inativas e Registros com lixeira), Alternar colunas com arraste/setas, persistência na sessão e Restaurar padrão, botão “Nova conta contábil” e tabela compacta (Código, Nome, Tipo em badge, Conta pai, Aceita lançamentos, Ativa e Criado em oculto opcional), com ações em ícones (Editar, Excluir, Restaurar, Forçar exclusão) e ações em massa. Removidos barra nativa de título/criação, busca/filtros nativos e checkboxes sem padrão visual. Formulário também padronizado em cartão único “Dados da conta contábil” (12 colunas densas: Código, Nome, Tipo, Conta pai, Aceita lançamentos, Ativa), criação com breadcrumb “Financeiro › Conta contábil nova”, título “Nova conta contábil”, botões Cancelar / Salvar e inserir novo / Salvar e redirecionamento para a lista; edição com título “Editar conta contábil”, subheading e Cancelar direto para a lista | Nenhuma mudança de dados ou regras de negócio; o header compartilhado das demais listas mantém os cards por padrão (`showSummaryCards` ausente/true). Cobertura: novo teste em `FinanceiroTest` (layout sem cards, busca, filtros, coluna/colunas, criação/edição) + verificação visual no navegador; suíte com 103 testes/3540 asserções |
| D-089 | Contas financeiras no layout padrão com saldo atual e vínculo contábil | Lista e formulário de Contas financeiras padronizados: header com breadcrumb “Financeiro › Contas financeiras”, cards Total/Ativas/Inativas integrados aos filtros (Tipo, busca e Registros; Status fora do resumo), busca “Buscar por Nome, Banco, Agência ou Conta”, filtros Tipo (Conta bancária/Caixa), Status (Ativas/Inativas) e Registros, Alternar colunas com arraste/setas e Restaurar padrão, botão “Nova conta financeira”, tabela compacta (Nome, Tipo em badge, Banco, Agência oculta, Conta, Saldo inicial, **Saldo atual**, Conta contábil oculta, Ativa e Criado em oculto) com valores em pt-BR e ações em ícones. Formulário em cartão único “Dados da conta financeira” (12 colunas densas: Nome, Tipo, Banco, Agência, Número da conta, Saldo inicial, Ativa e **Conta do plano de contas** opcional filtrada para contas de Ativo analíticas/ativas), criação “Nova conta financeira” e edição “Editar conta financeira”, botões Cancelar / Salvar e inserir novo / Salvar, Salvar volta para a lista e Cancelar é link direto. Novo método `FinancialAccount::currentBalanceCents()` calcula saldo inicial + baixas de contas a receber − baixas de contas a pagar da conta. Migration `2026_12_29_000032` adiciona `chart_of_account_id` nullable (FK nullOnDelete no PostgreSQL) e relação `chartAccount()`/`settlements()`. Política `forceDelete` bloqueia exclusão definitiva de conta com baixas. Nome único apenas entre não excluídos | Saldo atual é gerencial (baseado nas baixas registradas no ERP); contas continuam podendo ser inativadas/excluídas logicamente. Cobertura: novo teste em `FinanceiroTest` (layout, cards, busca, filtros, saldo atual com baixas, vínculo contábil, criação via Livewire, edição e política forceDelete) + verificação visual; suíte com 104 testes/3608 asserções |
| D-090 | Estudo de integração bancária — Banco Inter e Nubank (registro de pesquisa em 29/12/2026) | Pesquisa registrada para iniciar integrações bancárias: **Banco Inter Empresas (PJ)** possui API oficial em `developers.inter.co` com OAuth 2.0 `client_credentials` + **mTLS** (certificado/chave gerados no Internet Banking PJ em “Soluções para sua empresa › Nova Integração”), escopos por produto, sandbox e serviços de **Saldo**, **Extrato enriquecido** (limite de 10 chamadas/min), **PIX** (cobrança, pagamento e automático), **Cobrança/Boleto** (inclusive boleto com Pix), **Pagamentos** e webhooks; autenticação exige `client_id`/`client_secret` + certificado em toda chamada. **Nubank / Nu Empresas (PJ)** não possui API bancária pública documentada para extrato/saldo/pagamentos; opções são **Open Finance Brasil** por agregador homologado (ex.: Pluggy/TecnoSpeed, consentimento no app Nubank em Open Finance) ou **importação de extrato OFX/CSV** exportado pelo próprio Nubank (PDF/OFX/CSV por e-mail/app). Recomendação técnica: criar camada de integração desacoplada (`BankProvider`/conexão bancária por conta financeira) com credenciais criptografadas fora do Git, começando pelo Inter em sandbox (saldo/extrato) e pelo Nubank via importação OFX/CSV ou Open Finance conforme decisão; não implementado ainda — depende de credenciais/certificado do Inter e definição do caminho Nubank | Nenhuma credencial armazenada e nenhuma chamada implementada nesta entrega; o estudo fica registrado para a próxima etapa de integrações bancárias. Cobertura: apenas levantamento documental (fontes: portal do desenvolvedor Inter, docs de Open Finance/Nubank e agregadores de mercado); sem alteração de código |
| D-091 | Estudo de integração bancária — Banco Cora (registro de pesquisa em 29/12/2026) | **Cora** possui API oficial (`developers.cora.com.br`) com dois modelos: **Integração Direta** (empresa usa APIs na própria conta; indicado para a ACOtech) e **Parceria Cora** (ERPs/plataformas que conectam clientes finais; exige aprovação de parceiro, base `partners.cora.com.br`/`partners.stage.cora.com.br` desde 04/12/2026, OAuth2 Authorization Code com escopos `account`/`payment`/`transfer`/`invoice`, refresh token e cadastro de IPs de origem). Na Integração Direta: OAuth2 `client_credentials` + **mTLS obrigatório** com `certificate.pem` e `private-key.key` em todas as chamadas; `POST /token` em `https://matls-clients.api.stage.cora.com.br/token` (stage) ou `https://matls-clients.api.cora.com.br/token` (produção), access token 24h; base das APIs `https://matls-clients.api[.stage].cora.com.br`; credenciais obtidas em Conta › Integrações via APIs; exige plano **Cora Pro (R$ 44,90/mês)** para liberar APIs. Serviços: **Saldo** (`balance` em centavos), **Extrato** (`/bank-statement/statement`: filtros start/end/type CREDIT|DEBIT/transaction_type, paginação page/perPage até 500, aggregations creditTotal/debitTotal, saldo inicial/final, entradas com id/amount/createdAt/transaction/counterParty), **Boletos v2** (emissão/carnê/consulta/cancelamento/notificações), **QR Code Pix v2** (cobrança; emite QR Code, exige chave Pix cadastrada; não faz transferência Pix), **Pagamentos** de boletos/impostos (DARF/GPS), **Transferências** (TED/conta, não Pix), **NFS-e (beta)** e notificações/webhooks; operações de saída iniciadas por API **exigem aprovação no app Cora**; `Idempotency-Key` UUID obrigatória em operações de escrita; ambientes stage e produção têm certificados/chaves distintos | Integração direta viável e recomendada para a conta Cora da ACOtech; como o ACOS-ERP atende múltiplas empresas, uma futura oferta de conexão Cora para clientes exigirá o modelo Parceria Cora (mais complexo). Implementação ainda pendente de certificado/chave/client_id do Cora e definição de escopo (começar por saldo/extrato). Sem alteração de código nesta pesquisa; estudo registrado junto com Inter/Nubank |
| D-092 | Estudo completo de integrações bancárias e conciliação (estrutura base e prioridades) | Estudo registrado em `docs/INTEGRACOES_BANCARIAS.md`: matriz de viabilidade para Itaú, Bradesco, Santander, Banco do Brasil, Caixa, Sicoob, Sicredi, Inter, Nubank, Cora, Mercado Pago, PagBank, InfinitePay, Stone e Ton. Conclusão: não manter 15 conectores proprietários; arquitetura em camadas com núcleo genérico de conciliação + registro de instituições/provedores/capacidades, conexões com credenciais criptografadas, contas externas vinculadas às contas financeiras, lotes de importação, lançamentos bancários normalizados idempotentes e motor de conciliação. Estratégia: (1) base + importação OFX/CSV + conector Inter API (saldo/extrato read-only, OAuth2+mTLS) — início imediato, credenciais pendentes; (2) Open Finance via agregador (Pluggy ou equivalente) para escala multi-cliente cobrindo Itaú, Bradesco, Santander, BB, Caixa, Sicoob, Sicredi, Nubank, Mercado Pago, PagBank, InfinitePay e Stone (Pluggy Dados ref. a partir de R$ 2.500/mês, até 500 conexões ativas); (3) APIs de conciliação de vendas sob demanda (Mercado Pago relatórios/webhooks, PagBank EDI JSON/webhooks, Stone Conciliação XML); (4) APIs bancárias diretas adicionais só quando cliente exigir pagamentos/PIX/cobrança ou não houver Open Finance; Cora direta fica para quando houver plano Cora Pro. Ton não tem API pública/Open Finance identificados; tratar por OFX/CSV/validação com a Ton/Stone. Nubank PJ via Open Finance/OFX | Nenhuma integração implementada ainda; a estrutura base será codificada na próxima etapa junto com o conector Inter. Estudo documental registrado em `docs/INTEGRACOES_BANCARIAS.md` |
| D-093 | Descarte do Open Finance; prioridade em OFX/CSV, Inter API e Cora condicionado ao Cora Pro do cliente | Decisões registradas em 29/12/2026: **(1) Open Finance/agregadores (Pluggy, TecnoSpeed, Belvo etc.) está descartado** — não será contratado nem implementado neste plano, mantendo-se apenas o estudo de cobertura como referência histórica; **(2) Banco Cora permanece no plano** via Integração Direta, porém somente quando o cliente optar por contratar/pagar o plano Cora Pro (R$ 44,90/mês) — a ACOtech não tem Cora Pro ativo agora; **(3) OFX/CSV é a aposta principal para importação manual universal**, valorizada por permitir visão gerencial mais clara no sistema do que no app do banco, cobrindo qualquer instituição (incluindo Nubank, Caixa, Ton, Itaú, Bradesco, Santander, BB, Sicoob, Sicredi, Mercado Pago, PagBank, InfinitePay, Stone); **(4) Banco Inter segue como primeiro conector de API direta** — o usuário está criando a integração no Internet Banking Inter Empresas para fornecer credenciais/certificado. Roadmap revisado: Fase 1 = base + OFX/CSV + Inter API (saldo/extrato read-only); Fase 2 = Cora API (cliente paga Cora Pro); Fase 3 = conciliação de vendas sob demanda (Mercado Pago, PagBank, Stone); Fase 4 = APIs bancárias diretas adicionais somente sob demanda, com OFX/CSV como caminho universal | `docs/INTEGRACOES_BANCARIAS.md` atualizado (status e fases); nenhum código de integração implementado ainda; aguardando credenciais/certificado do Inter. Open Finance retirado das recomendações ativas |
| D-094 | Base de integração bancária entregue: Inter API (saldo/extrato), importação OFX/CSV e conciliação | Bloco implementado em 29/12/2026 (commit `63ce1c4`), mantendo Open Finance descartado e OFX/CSV como caminho universal. **(1) Domínio e banco:** enums `BankInstitution` (16 opções: Inter, Cora, Itaú, Bradesco, Santander, Banco do Brasil, Caixa, Sicoob, Sicredi, Nubank, Mercado Pago, PagBank, InfinitePay, Stone, Ton e Outra), `BankIntegrationProvider` (disponíveis `inter_api`, `ofx`, `csv`; previstos `cora_api`, `mercado_pago_reports`, `pagbank_edi`, `stone_conciliation`), `BankEnvironment` (Produção/Sandbox), `BankConnectionStatus` (Pendente/Ativa/Com erro), `BankTransactionStatus` (Pendente/Conciliado/Ignorado) e `BankStatementImportStatus` (Concluída/Falha); migration `2026_12_29_000033` cria `bank_connections` (credenciais criptografadas com cast `encrypted:array`, ocultas, `last_balance_cents`, `last_synced_at`, `last_error`, soft deletes), `bank_statement_imports` (arquivo/sincronização, período, importados/duplicados, status, erro, autor) e `bank_transactions` (valor assinado em centavos, ID externo único por empresa+conta+provedor para idempotência, contraparte/documento, categoria, payload bruto, vínculo com baixa/lançamento financeiro). **(2) Serviços:** `InterBankClient` (OAuth2 `client_credentials` com escopo `extrato.read` + mTLS usando certificado/chave em arquivos temporários 0600 removidos ao final; `GET /banking/v2/saldo` e `GET /banking/v2/extrato/completo` paginado a partir da página 0, limite de 90 dias por consulta, `tipoOperacao` C/D para crédito/débito, `idTransacao` como ID externo, contraparte/documento de `detalhes`); `BankStatementImportService` (parser OFX via `STMTTRN`/`FITID` e CSV flexível `;`/`,` com Data/Descrição/Valor/Tipo/ID, datas `d/m/Y`/ISO, valores pt-BR/decimais, deduplicação); `BankSyncService` (sincronização Inter com registro de importação e marcação da conexão como Ativa/Com erro); `BankReconciliationService` (sugestões por conta+valor+direção, conciliação com `FinancialSettlement`, bloqueio de baixa já usada/valor divergente/direção errada, ignorar/reabrir e auto-match). **(3) Telas no padrão visual:** `BankConnectionResource` (“Conexões bancárias”, grupo Financeiro, sort 7) com cards Total/Ativas/Com erro, busca, filtros Provedor/Status/Registros, Alternar colunas, ações Sincronizar (Inter) e Importar extrato (OFX/CSV) e formulário em cartão único com credenciais Inter (Client ID/Secret, certificado e chave privada; na edição, segredo/certificado/chave em branco mantêm o valor atual); `BankTransactionResource` (“Conciliação bancária”, sort 8) com cards Total/Pendentes/Conciliados, busca, filtros Conta financeira/Status/Tipo e ações Conciliar (modal com baixas sugeridas), Ignorar e Reabrir. Policies `BankConnectionPolicy` e `BankTransactionPolicy` (Admin/Gestor/Financeiro gerenciam; Leitura visualiza; Técnico sem acesso), isolamento por empresa e bloqueio de exclusão definitiva da conta financeira quando há conexões/transações. **(4) Validação real:** integração Inter de produção da ACOtech validada em 29/12/2026 — token HTTP 200, saldo R$ 494,60, 5 lançamentos em 7 dias persistidos sem duplicar; credenciais apenas no servidor (`storage/app/private/bank-integrations/inter/`, fora do Git) e criptografadas no banco; escopo atual somente leitura de saldo/extrato (`extrato.read`) | Migration `2026_12_29_000033` aplicada; suíte **111 testes/3759 asserções** (novo `BankIntegrationTest` com 7 testes/151 asserções); Pint limpo; telas verificadas visualmente em 1440px. Limitações: PIX/boletos/pagamentos exigirão **nova integração Inter** com outros escopos (o Inter não permite editar escopos após criar a integração); sandbox Inter em manutenção (testes em produção somente leitura); Cora permanece condicionado ao Cora Pro do cliente |
| D-095 | Salvar na edição retorna à lista nos cadastros financeiros | Em 29/12/2026, ao revisar o botão Salvar na edição, foi identificado que o Filament 5 mantém o usuário na página de edição por padrão (`getRedirectUrl()` retorna nulo). Adicionado `getRedirectUrl()` retornando a lista (`index`) do respectivo recurso nas páginas de edição de **Conexões bancárias** (`EditBankConnection`), **Contas financeiras** (`EditFinancialAccount`), **Plano de contas** (`EditChartOfAccount`), **Meios de pagamento** (`EditPaymentMethod`) e **Contas a pagar/Contas a receber** (`EditFinancialAccountEntry`, base das duas). O botão Cancelar continua sendo link direto para a lista | Cobertura: novo teste em `FinanceiroTest` salvando pelas páginas de edição de conta financeira, conta contábil, meio de pagamento e conta a receber (redirecionamento para a lista e persistência) + verificação da edição de conexão em `BankIntegrationTest` (redirecionamento, nome alterado e segredo preservado); suíte com **112 testes/3790 asserções**; Pint limpo. Código em `eb1321f` |
| D-096 | Catálogo de Bancos com logos e seleção apenas de bancos ativos | Catálogo global de bancos criado em 29/12/2026 (commit `f6f3f5f`): migration `2026_12_29_000034_create_banks_table` cria `banks` (código COMPE, ISPB, nome, razão social, logo, instituição de integração mapeada, Ativo/Inativo, soft delete) e semeia **465 bancos** — lista COMPE do Banco Central obtida do projeto `logos-bancos-br` (licença MIT; logos oficiais do Open Finance/sites dos bancos para uso nominativo), com **172 logos** versionados em `public/images/banks` (SVG quando disponível, PNG caso contrário) + registro manual do **Ton**; os demais bancos usam fallback de iniciais. Migration `2026_12_29_000035` adiciona `bank_id` nullable em `financial_accounts` e `bank_connections` (FK `nullOnDelete` no PostgreSQL) e faz backfill dos registros existentes (conta “Banco Inter” e conexão Inter vinculadas ao banco Inter). Novo recurso **Bancos** (`BankResource`, grupo Financeiro, sort 3; itens seguintes renumerados: Meios de pagamento 4, Contas a pagar 5, Contas a receber 6, Relatórios financeiros 7, Conexões bancárias 8, Conciliação bancária 9) no layout padrão: cards Total/Ativos/Inativos integrados aos filtros (Status fora do resumo), busca por Nome/Código/ISPB, filtros Status e Registros, Alternar colunas, tabela compacta com logo + nome, Código, ISPB e Integração (ocultas opcionais), ações em ícones Editar/Excluir/Restaurar/Forçar exclusão e formulário em cartão único “Dados do banco” (Nome, Código, ISPB, Razão social, Instituição de integração, Ativo, upload de Logo PNG/JPG/WebP opcional e prévia do logo atual na edição); `BankPolicy` usa as permissões do Financeiro e bloqueia exclusão definitiva de banco usado por conta/conexão. **Contas financeiras** e **Conexões bancárias** passam a usar o campo Banco/Instituição como seletor com logo (`allowHtml`) exibindo **somente bancos ativos** (na edição, o banco atual continua disponível mesmo inativo); `bank_name` é sincronizado com o nome do banco; a lista de Contas financeiras mostra o logo do banco ao lado do nome da conta e o nome do banco na coluna Banco; Conexões bancárias mostra logo + nome na coluna Instituição e deriva `institution` do banco escolhido; buscas incluem nome/razão social/código do banco. Logos personalizados vão para `storage/app/public/bank-logos` (link simbólico `public/storage` no servidor) | Migrations `000034`/`000035` aplicadas no dev DB (465 bancos, 172 com logo; conta e conexão Inter vinculadas). Suíte **115 testes/3921 asserções** (novo `BankCatalogTest` com 3 testes/131 asserções; `BankIntegrationTest` e `FinanceiroTest` atualizados); Pint limpo; telas verificadas visualmente em 1440px (lista de Bancos, edição de banco, Contas financeiras com logo, seletor aberto com logos, Conexões bancárias com logo). O catálogo é global (não por empresa) e o status Ativo/Inativo vale para todas as empresas |
| D-097 | Logos dos bancos ampliados nas listas e seletores | Ajuste visual em 29/12/2026 (commit `685327f`): logos dos bancos ampliados para melhor leitura — **26px** nos seletores (opção do dropdown e valor selecionado, com espaçamento de 10px), **28px** nas listas de Contas financeiras e Conexões bancárias, **32px** na lista do catálogo de Bancos e **72px** na prévia “Logo atual” da edição de banco; o fallback de iniciais acompanha proporcionalmente o tamanho e o preview da edição permanece limitado a 200px de largura | Sem mudança de dados ou migrations. Cobertura: `BankCatalogTest` e suíte completa **115 testes/3921 asserções**; Pint limpo; verificação visual em 1440px das listas (Inter e Nubank), do seletor aberto com logos e da prévia na edição do banco |
| D-098 | Varredura remove do catálogo bancos sem operação ativa no Brasil | Em 29/12/2026 (commit `275e14d`) o catálogo foi conferido contra as bases oficiais do BCB: **Relação de Instituições em Funcionamento no País** (API Olinda — `SedesBancoComMultCE`, `SedesCooperativas`, `SedesSociedades`) e **Instituições submetidas a regimes de resolução** (liquidação extrajudicial/RAET), além do CSV de participantes do STR. Foram removidas **23 instituições** (465 → **442 bancos**, 167 logos): 19 em **liquidação extrajudicial** (Banco Master de Investimento, Banco Master S/A, Banco Master Múltiplo, Master Corretora, Banco LetsBank, Banco Pleno, BMP SCMEPP, BMP SCD, Will Financeira, Sefer, Trustee, Octa, CBSF, Conta Pronta, Banvox, Cooperagre, Cooperativa de Crédito Poupança e Serviços Financeiros, BK IP e MW IP), 2 não bancárias (Secretaria do Tesouro Nacional/STN e Fundo Garantidor de Créditos/FGC), a **A55 SCD** (fora da Relação de Instituições em Funcionamento) e o **Banco HSBC** (a pedido do usuário — operações de varejo vendidas ao Bradesco em 2016). Migration `2026_12_29_000036_prune_non_operating_banks` remove os registros do banco de dados (desvinculando `bank_id` de contas/conexões, se houver) e o fixture `Database/Data/banks.php` passou a conter 442 bancos; 5 logos não utilizados foram removidos de `public/images/banks` (167 arquivos restantes). As 442 instituições restantes estão ativas na Relação de Instituições em Funcionamento do BCB (bancos múltiplos/comerciais, Caixa, cooperativas, IPs, SCFIs, SCDs, financeiras, corretoras, DTVMs, bancos de investimento/câmbio e filiais estrangeiras de atacado); o campo Ativo/Inativo continua disponível para ocultar as que não interessarem a cada operação | Migration `000036` aplicada no dev DB (442 bancos, 167 com logo; contas Inter, Nubank e Cora e conexão Inter preservadas). Suíte **115 testes/3927 asserções** (teste do catálogo atualizado com asserts de ausência de HSBC, liquidação, STN, FGC e A55); Pint limpo. Fontes: API Olinda BCB `Instituicoes_em_funcionamento` e `regimes_especiais`, CSV `ParticipantesSTR` |
| D-099 | Curadoria do catálogo de Bancos para o público-alvo (comércio varejista): 73 ativos e 369 inativos | Em 29/12/2026 (commit `9a0b260`) foi feita a curadoria das 442 instituições restantes (D-098) segundo o público-alvo do ACOS-ERP (comércio varejista e pequenas/médias empresas). Em vez de excluir, o restante foi marcado como **Inativo** no catálogo (permanece visível em Financeiro › Bancos com filtro Status/Inativos e pode ser reativado a qualquer momento; os seletores de Contas financeiras e Conexões bancárias exibem somente os ativos). **Mantidos ativos (73):** 30 bancos comerciais/múltiplos e Caixa (Banco do Brasil, Banco da Amazônia, Banco do Nordeste, Banestes, Santander, Banpará, Banrisul, Banese, BRB, Inter, Caixa, Agibank, BTG Pactual, Banco Original, BS2, Bradesco, ABC Brasil, Paraná Banco, Digio, C6 Bank, Itaú, Banco XP, Mercantil, Safra, Tribanco, Sofisa, Pine, Daycoval, Banco Pan e BV), **25 cooperativas de crédito** (Sicredi, Sicoob, Cresol, Unicred, Ailos, Credisis, Uniprime, Credicoamo, Sicoob Creditran, Sisprime, Credisan, Servicoop, Sulcredi Amplea, Coopavel, Sulcredi/Crediluz, Crehnor, Cooperforte, Credestiva, Sulcredi/Ibiam, Lar Credi, Cooperativa dos servidores da UFES, Crediseara, Credi&Gente, Coopcrece e Independência), **15 instituições de pagamento/fintechs de varejo** (Nubank, PagBank, Stone, Mercado Pago, InfinitePay, PicPay, Efí, Asaas, Cielo, Getnet, iugu, Neon, Stark Bank, iFood Pago e Woovi), **2 financeiras** (Cora e SumUp) e **Ton** (registro manual). **Inativados (369):** SCDs (crédito direto), SCMs, SEPs, DTVMs, corretoras de TVM e câmbio, bancos de investimento e de câmbio, financeiras/SCFIs não citadas, bancos estrangeiros/de atacado e bancos corporativos/captivos (montadoras, BNDES/agências, B3 etc.). Migration `2026_12_29_000037_curate_active_banks_for_retail` aplica a curadoria apenas aos registros do catálogo padrão (ISPB ou Ton), preservando bancos personalizados; `down()` reativa todos | Migração aplicada no dev DB: **442 bancos, 73 ativos, 369 inativos**; contas Inter, Nubank e Cora e conexão Inter preservadas. Suíte **115 testes/3933 asserções** (`BankCatalogTest` com asserts de 73 ativos, Cresol/Cora/SumUp ativos, nenhuma SCD ativa e cards Total 442/Ativos 73/Inativos 369); Pint limpo. O catálogo continua permitindo reativar/inativar manualmente qualquer instituição |
| D-100 | Exclusão definitiva das 369 instituições inativas; catálogo de Bancos passa a ter 73 instituições | Em 29/12/2026 (commit `5747b57`), a pedido do usuário, as 369 instituições que haviam ficado inativas na curadoria D-099 foram excluídas permanentemente do catálogo (hard delete), deixando somente as **73 instituições ativas** relevantes para o público-alvo (30 bancos comerciais/múltiplos e Caixa, 25 cooperativas incluindo Cresol/Sicoob/Sicredi/Unicred, 15 IPs/fintechs de varejo, Cora, SumUp e Ton). Migration `2026_12_29_000038_delete_inactive_banks_permanently` remove os registros por lista explícita de ISPB (desvinculando `bank_id` de contas/conexões se houver; preserva bancos personalizados) e o fixture `Database/Data/banks.php` passou a conter apenas as 73 instituições; 113 logos não utilizados foram removidos de `public/images/banks` (restam **54 logos**). Instituições não previstas podem ser cadastradas em Financeiro › Bancos (ou reincorporadas ao catálogo padrão) quando houver demanda de cliente | Migration `000038` aplicada no dev DB: **73 bancos, todos ativos, 54 logos**; contas Inter, Nubank e Cora e conexões Inter, Nubank e Cora preservadas. Suíte **115 testes/3934 asserções** (`BankCatalogTest` com asserts de 73 bancos, ausência de SCDs/Creditas/HSBC/liquidação e cards Total 73/Ativos 73/Inativos 0); Pint limpo |
| D-101 | Relatório de logos de bancos pendentes e padrão de arquivo para busca manual | Em 29/12/2026 foi criado `docs/LOGOS_BANCOS_FALTANTES.md` (cópia local em `~/Downloads/LOGOS_BANCOS_FALTANTES.md` e pasta `~/Downloads/logos-bancos-faltantes/`) com as **19 instituições ativas sem logo** (18 cooperativas singulares/centrais e a **Ton** — as demais 54 instituições ativas têm logo funcionando): código COMPE, ISPB, cidade/UF, site oficial informado ao BCB (Unicad) e nome de arquivo sugerido (`{ISPB}.{ext}`; `ton.{ext}` para a Ton), além do **padrão do arquivo**: PNG com fundo transparente 256×256 px (mínimo 128×128, quadrado 1:1, logo centralizado em ~80–90%, legível em 26–32 px, sem logos brancos/claros sobre o fundo branco do chip, ideal ≤100 KB e limite 512 KB) ou SVG vetorial limpo (a sanitizar); o upload pela tela aceita PNG/JPG/WebP | Nenhuma alteração de código, migração ou banco de dados nesta etapa; documento versionado em `docs/` e cópia em `~/Downloads`; aguardando o usuário enviar os arquivos para instalação em `public/images/banks`, atualização de `banks.logo` + fixture e validação visual |
| D-102 | Logos dos bancos ampliados para 50 px em listas e seletores (prévia mantida em 72 px) | Ajuste visual em 29/12/2026 (commit `472fa17`): a pedido do usuário, os logos dos bancos passam de 26/28/32 px para **50 px** em todos os pontos de exibição — seletores (valor selecionado e opções do dropdown de Banco/Instituição, com espaçamento de 12 px), listas de Contas financeiras, Conexões bancárias e catálogo de Bancos. A prévia “Logo atual” na edição de banco foi mantida em **72 px** (limite de 200 px de largura). O campo dos seletores cresce em altura (~62–68 px) para acomodar o logo e as linhas das tabelas ficam mais altas (~70 px); o fallback de iniciais acompanha o tamanho. Nenhuma alteração de dados/migração | Cobertura: `BankCatalogTest` e `FinanceiroTest` verdes; suíte completa **115 testes/3934 asserções**; Pint limpo; verificação visual em 1440 px das listas (Contas financeiras, Bancos e Conexões bancárias), do seletor aberto com logos de 50 px e da prévia de 72 px na edição de banco |
| D-103 | Responsividade de listas, tabelas e formulários para desktop, tablet e celular | Em 29/12/2026 (commit `59899be`) a responsividade foi revisada em todo o sistema: **(1) Tabela de Bancos sem rolagem horizontal** — os nomes longos de cooperativas agora quebram em várias linhas (`->wrap()` + classes `.acos-bank-cell`/`.acos-bank-cell-name` com `min-width:0; overflow-wrap:anywhere`, removido `->grow()` que comprimia a coluna), eliminando o scroll horizontal em 1920/1440/1280/1024/768 px; **(2) Colunas responsivas por breakpoint** (`visibleFrom`) para eliminar overflow em desktop menor/tablet: Bancos (Código ≥ sm, Integração ≥ md), Contas financeiras (Tipo ≥ md, Conta ≥ lg, Banco/Saldo inicial ≥ xl), Conexões bancárias (Conta financeira ≥ md, Saldo no banco ≥ lg, Provedor/Última sincronização ≥ xl), Conciliação bancária (Conta financeira ≥ md, Contraparte/Categoria ≥ xl), Cadastros (Tipo ≥ sm; Telefone ≥ xl; Admissão ≥ md; Município-UF e Cargo ≥ xl), Plano de contas (Aceita lançamentos ≥ lg, Conta pai ≥ xl), Produtos (Unidade ≥ xl), Produtos/séries (Lote ≥ xl), Movimentações (SKU/Armazém/Custo unitário ≥ xl, Série ≥ 2xl), Vendas (Data/Parcelas ≥ md; Pedido/Vendedor ≥ lg; Pagamento/Condições ≥ xl), Pedidos de venda (Data/Parcelas ≥ md; Vendedor/Venda ≥ xl; Forma de pagamento/Condições ≥ 2xl); **(3) Celular (<640 px)** — `stackedOnMobile()` em todas as tabelas de recursos (Core, Estoque, Financeiro, Ordem de Serviço e Vendas), exibindo cada registro como cartão com rótulos e ações, sem rolagem horizontal; no cabeçalho de lista o campo de busca ocupa 100% da linha, Filtrar e Alternar colunas ficam lado a lado (50%/50%) e o botão Novo ocupa 100%, com o painel de filtros alinhado à esquerda; cards de resumo com `min-width:0`; **(4) Formulários e dashboard** verificados em 390 px (uma coluna, botões e selects de 50 px sem corte) | Auditoria automatizada em Chrome headless nas 22 listas do sistema × larguras 1440/1280/1024/768/390 px: **zero rolagem horizontal** de página ou de tabela; capturas revisadas em desktop (1440/1024), tablet (768) e celular (390) para Bancos, Contas financeiras, Conexões bancárias, Conciliação, Clientes, Produtos, Plano de contas, formulários e dashboard. Vite reconstruído (`npm run build`); suíte **115 testes/3934 asserções**; Pint limpo |
| D-104 | Conteúdo em largura total em telas grandes (aproveitamento máximo do espaço) | Em 29/12/2026 (commit `cea2030`) o painel Admin passou a usar `->maxContentWidth(Width::Full)` no `AdminPanelProvider`: o `<main class="fi-main fi-width-full">` ocupa 100% da área disponível após a sidebar (descontado o padding lateral), eliminando o limite fixo de 1280 px que deixava margens laterais vazias em monitores largos. Em 1920 px a área útil das listas passou de 1216 px para 1584 px e os nomes longos de bancos/cooperativas passam a caber em uma única linha no desktop; listas, tabelas, formulários e dashboard aproveitam todo o espaço, mantendo os breakpoints de colunas e o modo cartão no celular da D-103 e a ausência de rolagem horizontal | Verificação visual em 1920 px (lista de Bancos com nomes em uma linha, Contas financeiras, dashboard) e 1440 px; suíte **115 testes/3934 asserções**; Pint limpo |
| D-105 | Layout híbrido no celular: cartões para cadastros/visão geral e rolagem horizontal para listas densas | Em 29/12/2026 (commit `eb14803`), com base nas diretrizes da skill `ui-ux-pro-max` (tabelas podem usar rolagem horizontal ou cartões; alvos de toque ≥44 px; sem rolagem horizontal de página), o modo `stackedOnMobile()` foi mantido em **15 listas de cartão** (Clientes, Fornecedores, Vendedores, Funcionários, Transportadoras, Bancos, Contas financeiras, Meios de pagamento, Conexões bancárias, Produtos, Números de série, Armazéns, Chamados e Ordens de serviço) e removido de **7 listas de dados densos**, que passam a usar **rolagem horizontal interna** no celular com tabela de largura mínima de 640 px: **Contas a pagar, Contas a receber, Conciliação bancária, Plano de contas, Movimentações de estoque, Vendas e Pedidos de venda**. O contêiner de rolagem recebeu `-webkit-overflow-scrolling: touch`, `overscroll-behavior-x: contain` e barra fina estilizada (6 px); botões de ação em ícone nas tabelas passam a ter alvo mínimo de 44×44 px em dispositivos de toque (`pointer: coarse`) | Auditoria nas 22 listas × 1440/1280/1024/768/390 px: rolagem horizontal interna aparece **somente** nas 7 listas densas em 390 px (tabela 640 px em contêiner de 356 px), sem overflow de página em nenhuma tela; verificação visual no celular de Conciliação (início e fim da rolagem) e Plano de contas, e dos cartões em Bancos; suíte **115 testes/3934 asserções**; Pint limpo; Vite reconstruído |
| D-106 | C6 Bank — API oficial confirmada e incluída no estudo de integrações bancárias | Em 29/12/2026 foi confirmada a existência de **API oficial do C6 Bank** (`developers.c6bank.com.br`), ausente no levantamento anterior (D-092/D-093): portal C6 Developers com **Autenticação** (OAuth2 `client_credentials` + mTLS, `POST /v1/auth`), **Saldo & Extrato** (`/v1/statement`), **PIX**, **PIX Automático**, **Boleto Bancário** (`/v1/bank_slips`), **Bolepix** (`/v2/bank_slips`), **Checkout C6 Pay** (`/v1/checkouts`), **Transações e Recebíveis C6 Pay** (conciliação de vendas), **Agendamento de Pagamentos/DDA** e **Notificações/Webhooks** (`/v1/webhooks`), além de TEF PayGo. Ambientes: sandbox `baas-api-sandbox.c6bank.info` e produção `baas-api.c6bank.info`; exige conta **C6 Empresas (PJ)** homologada (integradores relatam restrição a MEI — confirmar no credenciamento) e credenciais geradas no Web Banking em Integrações via API por usuário Master (Client ID, Client Secret e certificado/chave de download único, permissões Boleto/PIX/Extrato). Homologação: cadastro no C6 Developers → credenciais de teste → evidências/validação técnica → termo de responsabilidade → produção; integração divulgada como gratuita para ERPs. O C6 tem base relevante de contas PJ/varejo e passa a ser **candidato direto prioritário** (junto com Inter e Cora condicionado ao Cora Pro) para a próxima fase de integração: saldo/extrato somente leitura e depois Boleto/Bolepix, PIX e conciliação C6 Pay (novo provedor `c6_api`) | Nenhuma implementação de código nesta etapa; `docs/INTEGRACOES_BANCARIAS.md` atualizado (matriz, estratégia, fontes e seção 7.4) e Documento Mestre em v2.74; credenciais/homologação C6 ainda não iniciadas; C6 Bank já está no catálogo de Bancos ativo (código 336) |
| D-107 | C6 Bank eleito prioridade para a próxima integração; Cora fica atrás do C6 | Em 29/12/2026 (commit `52208a1`) o roadmap de integrações diretas foi reordenado: **C6 Bank API** passa a ser a **prioridade para a próxima integração** (saldo/extrato somente leitura primeiro, depois Boleto/Bolepix, PIX e conciliação C6 Pay), com `c6_api` adicionado ao enum `BankIntegrationProvider` como provedor previsto (ainda indisponível no formulário de conexões) e pendente de homologação no C6 Developers + credenciais no Web Banking C6 Empresas. **Banco Cora** fica em seguida (depois do C6), condicionado ao cliente contratar/pagar o Cora Pro (R$ 44,90/mês); Inter PIX/boletos/pagamentos permanece condicionado a uma nova integração Inter; APIs de adquirentes (Mercado Pago, PagBank, Stone) e demais bancos sob demanda | `docs/INTEGRACOES_BANCARIAS.md` atualizado (status, matriz, estratégia de fases 2/3, próximos passos e enum `c6_api`); enum atualizado; suíte **115 testes/3934 asserções**; Pint limpo; nenhuma migração/dado alterado |
| D-108 | Estrutura da integração C6 Bank implementada (sem credenciais/homologação ainda) | Em 29/12/2026 (commit `98ceca4`), a pedido do usuário (a ACOtech ainda não tem conta C6), foi deixada pronta a estrutura da integração C6 conforme documentação oficial (D-106/D-107): **(1) `C6BankClient`** — OAuth2 `client_credentials` + mTLS em `POST {base}/v1/auth/` (sem `scope`; token de ~10 min), base `https://baas-api.c6bank.info` (produção) e `https://baas-api-sandbox.c6bank.info` (sandbox), arquivos temporários de certificado/chave 0600 e remoção ao final; saldo em `GET /v1/statement/balance` (`available`, `locked`, `future`, `charges`); extrato em `GET /v1/statement/?start_date=&end_date` fatiado automaticamente em janelas de até 30 dias; mapeamento `reference` como ID externo, `operation_type` INCOMING/OUTGOING para crédito/débito, `amount` positivo em centavos assinados, `entry_date`/`created_at`, descrição `title — description`, categoria `transaction_type` e payload bruto (contraparte/documento não existem no extrato C6). **(2) Sincronização e UI:** `BankIntegrationProvider::C6Api` (`c6_api`) passa a estar disponível e exigir credenciais; `BankSyncService` aceita Inter e C6 (saldo/extrato, deduplicação, importação e registro de falha); formulário de Conexões bancárias exibe Ambiente e Client ID/Secret + certificado/chave para provedores de API (Inter e C6) e salva credenciais criptografadas; ação Sincronizar aparece para conexões Inter e C6. **(3) Catálogo:** `BankInstitution` ganha o case `C6` ('Banco C6'); banco `C6 Bank` (código 336, ISPB 31872495) do catálogo fica mapeado com `institution = c6` via migration `2026_12_29_000039_map_c6_bank_institution` e fixture. **(4) Testes:** `Http::fake` cobre token (form, sem scope, Authorization Bearer), saldo, extrato com duas janelas de 30 dias (01/01–30/01 e 31/01–01/03), mapeamento de crédito/débito, deduplicação, falha de autenticação e formulário de conexão C6 | Migration `000039` aplicada no dev DB (C6 Bank → institution `c6`); suíte **117 testes/3983 asserções** (novos 2 testes/72 asserções em `BankIntegrationTest`); Pint limpo. **Sem validação real:** a ACOtech ainda não tem conta C6; quando tiver, criar conta PJ C6 Empresas, cadastrar/homologar no C6 Developers, gerar credenciais no Web Banking (Client ID, Client Secret e certificado/chave) e testar em sandbox (janela de horário em dias úteis) e produção. Depois: Boleto/Bolepix, PIX e conciliação C6 Pay |
| D-109 | Adquirentes e Conciliação de cartões implementados | Em 29/12/2026 (commit `436f583`), a pedido do usuário (conciliação de cartões de crédito/débito com cadastro de adquirentes e logos, incluindo **Bin** e **Clover**), foi entregue o bloco completo: **(1) Catálogo global de Adquirentes** (`acquirers`, sem empresa, migration `2026_12_29_000040`) com 12 adquirentes ativos e logos em `public/images/acquirers` — Bin, Cielo, Clover, Getnet, InfinitePay, Mercado Pago, PagBank, Rede, SafraPay, Stone, SumUp e Ton — fallback de iniciais, upload PNG/JPG/WebP em `storage/app/public/acquirer-logos`, status Ativo/Inativo, exclusão lógica e bloqueio de exclusão definitiva quando usado; tela `AcquirerResource` no grupo Financeiro (sort 4) no layout padrão (cards Total/Ativos/Inativos, busca, filtros, Alternar colunas, ações em ícones e formulário em cartão único com prévia do logo). **(2) Conciliação de cartões** (`card_reconciliations`, por empresa, migration `2026_12_29_000041`): adquirente, venda, forma de recebimento (Crédito/Débito), emissão, vencimento, parcela/total de parcelas, compensação, valor bruto, taxa, valor líquido (`bruto − taxa`, recalculado ao salvar), status Pendente/Conciliado, conciliação (data, autor, momento), observações e referência externa única para deduplicação; tela `CardReconciliationResource` (sort 10) com cards **Total de contas / Total bruto / Total em taxas / Total líquido** integrados aos filtros, busca por venda/adquirente/observação, filtros Adquirente, Status, Forma de recebimento, Vencimento (período) e Registros, Alternar colunas, tabela com logo do adquirente + nome, Emissão, Vencimento + Parcela, Forma de recebimento + Venda, Compensação, Valor bruto, Taxa, Valor líquido e Status (oculto por padrão) e ações **Conciliar** (modal com data de compensação), **Reabrir**, Editar, Excluir, Restaurar e Forçar exclusão. **(3) Ações em massa e importação:** **Conciliar selecionados** (modal com data, marca somente pendentes como conciliadas), **Importar CSV** (cabeçalhos flexíveis, separador `;`/`,`/tab, datas `d/m/Y`/ISO, valores pt-BR, parcela `1/3`, validação de adquirente/forma/valor/parcela, deduplicação por hash e relatório de erros por linha) e **Gerar de vendas** (vendas confirmadas com meio Cartão de Crédito/Débito, divisão em parcelas com resto na primeira, vencimentos pelo intervalo, taxa zero e idempotência por venda/parcela). **(4) Formulário e regras:** cartão único 12 colunas com seleção de adquirente ativo com logo, forma de recebimento, venda, datas, parcelas, valor bruto, taxa, prévia do líquido, compensação e observações; preencher compensação no formulário marca como conciliado e limpá-la reabre; a conciliação **não gera lançamento financeiro/baixa nem vínculo com transação bancária** (escopo registrado para evolução). **(5) Menu e permissões:** ordem do Financeiro ajustada — Plano de contas 1, Contas financeiras 2, Bancos 3, Adquirentes 4, Meios de pagamento 5, Contas a pagar 6, Contas a receber 7, Relatórios financeiros 8, Conexões bancárias 9, Conciliação de cartões 10, Conciliação bancária 11; Admin/Gestor/Financeiro gerenciam, Leitura consulta e Técnico não acessa (Policies próprias, isolamento por empresa) | Migrations `000040`/`000041` aplicadas no dev DB (12 adquirentes, nenhum lançamento); 12 logos em `public/images/acquirers`; suíte **124 testes/4311 asserções** (novo `CardReconciliationTest` com 7 testes/328 asserções); Pint limpo nos arquivos alterados; Vite reconstruído; verificação visual em 1440/1280/390 px (lista, formulário e catálogo, com tabela de conciliação compacta e rolagem horizontal interna no celular) |
| D-110 | Conciliação de cartões por CSV com taxa real calculada e comparação; cadastro de taxas/parcelas no Adquirente; vendas removidas | Em 29/12/2026 (commit `9d40030`), após revisão do usuário, o bloco da D-109 foi corrigido: **(1) Vendas removidas da conciliação** — removida a ação **Gerar de vendas** (`generateFromSales`) e o respectivo serviço/testes; a conciliação passa a ser alimentada pelo **CSV enviado da adquirente** (e por lançamento manual, quando necessário), sem vendas na tela. **(2) Cadastro do Adquirente com os campos dos prints de referência** (mantendo o layout padrão em cartão único e o catálogo global com logos): **Código** (único, automático se vazio; seeds 1–12 backfillados), **Administradora** (nome), **Ativo**, **Parcelamento** (Sim/Não), **Limite de parcelas** (1–120; com Parcelamento = Não fica 1), **Prazo (repasse) em dias** (1–365, padrão 30), **Bandeiras** (lista Cód. bandeira/Descrição em JSON) e **Taxas por tipo e parcelas** (`acquirer_fees`: Tipo Crédito/Débito, Parcelas de, Parcelas até, Taxa %, Cartão ativo), editáveis em Repeaters no formulário do adquirente; migration `2026_12_29_000042` adiciona `acquirers.code/allows_installments/max_installments/repayment_days/brands` e cria `acquirer_fees`; `Acquirer::feeFor(tipo, parcelas)` localiza a taxa ativa da faixa. **(3) Cálculo da taxa real no CSV:** o CSV aceita **Taxa** ou **Valor Líquido** (exige ao menos uma das duas colunas); quando só há Valor Líquido, a taxa em reais é calculada por `Valor Bruto − Valor Líquido`; em todos os casos o sistema grava `actual_fee_percent = taxa ÷ bruto × 100` (migration `2026_12_29_000043` adiciona `card_reconciliations.actual_fee_percent` e faz backfill); o valor líquido permanece `bruto − taxa`. **(4) Comparação na tela:** a coluna **Taxa real** exibe o percentual calculado e o valor em R$; a coluna **Comparação** exibe a **Prevista** (taxa ativa do adquirente para o tipo de cartão e total de parcelas) e a diferença em R$ (**acima** em vermelho, **abaixo** em verde ou **Igual à prevista**), ou “Sem taxa cadastrada”; Compensação passa a exibir também o status (Pendente/Conciliado) como subtítulo; o formulário manual mostra a prévia **Taxa real (%)**. **(5) Ajustes de suporte:** `phpunit.xml` passa a definir `memory_limit=512M` para a suíte completa (com os novos testes a suíte chegou a ~127 MB no limite anterior de 128 MB); layout compacto ajustado para caber em 1280 px com todas as colunas e ações | Migrations `000042`/`000043` aplicadas no dev DB (12 adquirentes com códigos 1–12; `acquirer_fees` vazia; nenhum lançamento de cartão); suíte **124 testes/4366 asserções** (novo cenário de comparação e CSV por Valor Líquido em `CardReconciliationTest`, 7 testes/383 asserções); Pint limpo nos arquivos alterados; Vite reconstruído; verificação visual em 1440/1280 px (lista comparativa e formulário do adquirente com Repeaters) |
| D-111 | Regra de quem paga a taxa, limite de parcelas e geração automática da conciliação pelas vendas | Em 29/12/2026 (commit `1dea7bb`), a pedido do usuário, o cadastro e o fluxo de cartões foram ampliados: **(1) Nome do campo:** “Administradora” passa a se chamar **Adquirente** no formulário. **(2) Regra de taxa por faixa de parcelas:** `acquirer_fees` ganha `fee_bearer` (migration `2026_12_29_000044`), enum `CardFeeBearer` com **Estabelecimento (absorve)** (`merchant`) e **Cliente (repassa)** (`customer`), selecionável em cada linha de taxa do adquirente (“Quem paga a taxa?”). Permite configurar, por exemplo, Crédito 1–3x com taxa absorvida e 4–6x com taxa repassada ao cliente, além do limite de parcelas e prazo de repasse já existentes. **(3) Vendas integradas à conciliação:** `sales_orders` e `sales` ganham `acquirer_id` nullable (migration `2026_12_29_000045`); no formulário do pedido, o campo **Adquirente** (seletor pesquisável com logo, somente ativos; mantém o atual mesmo inativo) aparece e é obrigatório quando a forma de pagamento é Cartão de Crédito/Débito, ficando oculto nos demais meios. `SaleService` valida o adquirente, exige sua presença ao confirmar venda no cartão, respeita `allows_installments`/`max_installments` (bloqueia parcelamento quando não permitido ou acima do limite) e copia `acquirer_id` para a Venda. Ao confirmar o pedido, dentro da mesma transação, `CardReconciliationService::generateFromSale()` cria automaticamente as parcelas em `card_reconciliations` com `external_reference = sale:{sale_id}:{parcela}` (idempotente), `sale_id`/`sale_number`, tipo Crédito/Débito, vencimentos pelo intervalo e snapshot de `fee_bearer` (migration `2026_12_29_000046`). **Cálculo:** Crédito usa o total de parcelas da venda e Débito 1 parcela; o valor da venda é dividido entre as parcelas (resto na primeira). Quando o **estabelecimento absorve**, bruto = parcela da venda, taxa = `round(bruto × % / 100)` e líquido = bruto − taxa. Quando o **cliente repassa**, o bruto é majorado (`round(parcela ÷ (1 − %/100))`), a taxa é a diferença e o líquido fica exatamente igual à parcela da venda (o cliente paga a taxa embutida). Sem regra cadastrada para a faixa, as parcelas são criadas com taxa zero e a comparação mostra “Sem taxa cadastrada”. **(4) Visualização:** a página da Venda ganha a seção **Conciliação de cartões** (adquirente, parcela, vencimento, bruto, taxa, taxa real, quem paga e líquido) e exibe o Adquirente nas condições; a notificação de confirmação informa quantas parcelas foram enviadas à conciliação; a coluna **Taxa real** da conciliação mostra “Absorvida” ou “Repassada” quando houver `fee_bearer`; CSV e lançamento manual continuam funcionando (CSV/manual sem `fee_bearer`). **(5) Testes:** novos cenários cobrem 3x absorvido (3%), 6x repassado (4,5%, líquido = parcelas da venda), débito 1x (1,5%), idempotência, PIX sem geração, obrigatoriedade do adquirente, limite de parcelas e visibilidade do campo no formulário de pedido | Migrations `000044`/`000045`/`000046` aplicadas no dev DB; suíte **127 testes/4486 asserções** (`CardReconciliationTest` com 10 testes/502 asserções, `VendasTest` atualizado); Pint limpo nos arquivos alterados; nenhuma alteração de CSS/Vite necessária nesta rodada |
| D-112 | Catálogo global de marcas de adquirentes e adquirentes configurados por empresa (multiempresa) | Em 30/12/2026 (commit `2df236e`), a pedido do usuário (caso InfinityPay Tap x InfinityPay Link com taxas diferentes e multiempresa), o cadastro foi reorganizado em duas camadas: **(1) Catálogo global de marcas** (`acquirer_brands`, migration `2026_12_29_000047`): 12 marcas pré-cadastradas com códigos 1–12 e logos (Bin, Cielo, Clover, Getnet, InfinitePay, Mercado Pago, PagBank, Rede, SafraPay, Stone, SumUp e Ton), CRUD em **Financeiro › Catálogo de adquirentes** (`AcquirerBrandResource`, menu sort 4; cards Total/Ativos/Inativos, busca por Nome/Código, upload de logo PNG/JPG/WebP em `storage/app/public/acquirer-logos`, Ativo/Inativo, exclusão lógica; `AcquirerBrandPolicy` bloqueia exclusão definitiva quando alguma empresa usa a marca). As marcas do catálogo não aparecem nas telas operacionais. **(2) Adquirentes configurados por empresa** (`acquirers` ganha `company_id`, `acquirer_brand_id` e `csv_alias`): cada empresa começa com **zero adquirentes** e ativa somente o que precisar em **Financeiro › Adquirentes** (`AcquirerResource`, agora com escopo de tenant, menu sort 5). O formulário “Novo adquirente” traz **Adquirente do catálogo** (seletor pesquisável com logo, somente marcas ativas; preenche automaticamente o Nome exibido), **Nome exibido** editável (ex.: `InfinityPay Tap` / `InfinityPay Link`), **Código** automático/único por empresa, **Apelido no CSV** (opcional, único por empresa), Ativo, Parcelamento/Limite, Prazo de repasse, logo herdada da marca, **Taxas por tipo e parcelas** (com `fee_bearer`) e Bandeiras. É permitido ativar a mesma marca várias vezes na mesma empresa (mesmo logo, nomes/taxas/regras distintas) e a mesma marca/nome em empresas diferentes. **(3) Multiempresa e seletores:** `Acquirer::activeOptions($include, $company)` retorna somente adquirentes ativos da empresa; Vendas, Conciliação e filtros usam essa lista; `SaleService` valida que o adquirente pertence à empresa; a importação CSV casa primeiro o **nome exibido** e depois o **apelido** (`csv_alias`) somente entre os adquirentes ativos da empresa, retornando “não configurado nesta empresa” quando não houver correspondência (ex.: CSV “InfinityPay” → InfinityPay Tap; “InfinityPay Link” → InfinityPay Link). **(4) Migração dos dados antigos:** os 12 registros globais antigos são convertidos para o catálogo e removidos quando não há referências (caso do dev DB, que fica com 12 marcas e 0 adquirentes configurados); se houver uso legado, os registros antigos ficam preservados ocultos sem empresa e vinculados à marca por nome. Ordem do menu Financeiro ajustada: Plano de contas (1), Contas financeiras (2), Bancos (3), **Catálogo de adquirentes (4)**, **Adquirentes (5)**, Meios de pagamento (6), Contas a pagar (7), Contas a receber (8), Relatórios financeiros (9), Conexões bancárias (10), Conciliação de cartões (11), Conciliação bancária (12) | Migration `000047` aplicada no dev DB (12 marcas no catálogo; 0 adquirentes configurados); suíte **129 testes/4566 asserções** (`CardReconciliationTest` com 12 testes/582 asserções, incluindo catálogo, CRUD, múltiplas instâncias InfinityPay Tap/Link, isolamento multiempresa e casamento CSV por nome/apelido); `VendasTest` ajustado; Pint limpo nos arquivos alterados; sem alteração de CSS/Vite |
| D-113 | Catálogo de bandeiras integrado aos adquirentes e PayPal pesquisado/incluído no catálogo de adquirentes | Em 30/12/2026 (commit `a7c018e`), a pedido do usuário: **(1) Catálogo global de bandeiras** (`card_brands`, migration `2026_12_29_000048`): semeadas **American Express (001), Visa (002), Mastercard (003) e Elo (004)**, com CRUD em **Financeiro › Catálogo de bandeiras** (`CardBrandResource`, global, menu sort 5; cards Total/Ativos/Inativos, busca por Nome/Código, filtros Status/Registros, Alternar colunas, botão **Nova bandeira**, tabela Bandeira/Código/Ativo, ações em ícones e formulário em cartão único “Dados da bandeira” com Código automático/único, Bandeira e Ativo; `CardBrandPolicy` bloqueia exclusão definitiva quando a bandeira está vinculada a adquirente). O campo livre **Bandeiras** dos adquirentes (antigo JSON) foi substituído por um **multi-select** ligado à tabela pivô `acquirer_card_brand` (relation `cardBrands`), e a migration converte eventuais JSONs legados em vínculos. **(2) Pesquisa e inclusão do PayPal:** o **PayPal do Brasil Instituição de Pagamento Ltda.** é **instituição de pagamento**, **não banco**, autorizada pelo BCB como emissora de moeda eletrônica e **credenciadora/adquirente** desde junho/2025, com Pix para PMEs em 2026; possui APIs oficiais REST (OAuth2 `client_credentials` sem mTLS, Orders v2, Payments, Webhooks, Transaction Search v1 `/v1/reporting/transactions` com janela de 31 dias, balances e relatórios BRR/Settlement/DRR/Activity Download via dashboard/SFTP). Foi incluído no **Catálogo de adquirentes** como marca **13** com logo `public/images/acquirers/paypal.svg` (migration `000049` + fixture), **não** no catálogo de Bancos por não ser banco; o conector nativo PayPal ainda não foi implementado (pode ser usado via CSV/vendas). Estudo registrado em `docs/INTEGRACOES_BANCARIAS.md` (matriz, fontes e seção 7.5). Ordem do menu Financeiro: Plano de contas (1), Contas financeiras (2), Bancos (3), Catálogo de adquirentes (4), **Catálogo de bandeiras (5)**, Adquirentes (6), Meios de pagamento (7), Contas a pagar (8), Contas a receber (9), Relatórios financeiros (10), Conexões bancárias (11), Conciliação de cartões (12), Conciliação bancária (13) | Migrations `000048`/`000049` aplicadas no dev DB (4 bandeiras no catálogo; 13 marcas de adquirentes incluindo PayPal; 0 adquirentes configurados); suíte **130 testes/4617 asserções** (`CardReconciliationTest` com 13 testes/633 asserções); Pint limpo nos arquivos alterados; sem alteração de CSS/Vite |
| D-114 | Logos das bandeiras e ampliação do catálogo para 22 bandeiras | Em 30/12/2026 (commit `4b0c0eb`), a pedido do usuário (faltavam os logos das bandeiras, com imagens de referência de Visa, Mastercard, Elo, American Express, Hipercard, Hiper, Diners Club, Cabal, Sodexo, Alelo, Pluxee, Ticket, VR, Ben, Up, GreenCard, Personal Card, Senff, Pix, Apple Pay, Google Pay e Samsung Pay): **(1) Estrutura:** migration `2026_12_29_000050` adiciona `card_brands.logo` e amplia o catálogo global de 4 para **22 bandeiras**, com códigos `001` a `022` e logos versionados em `public/images/card_brands/` (SVG/PNG; fontes oficiais/Wikimedia/Simple Icons e arte vetorial para marcas sem arquivo público). **(2) Catálogo de bandeiras:** `CardBrand` ganhou `logoUrl()`, `logoHtml()` (50 px nas listas), `initials()` (fallback) e `selectLabel()` (logo 24 px + código/nome nos seletores); `CardBrandResource` ganhou upload de logo PNG/JPG/WebP em `storage/app/public/card-brand-logos`, prévia “Logo atual” (72 px) na edição, coluna Bandeira com logo 50 px + nome e exibição de logos nos seletores de **Bandeiras aceitas** do adquirente. **(3) Bandeiras semeadas:** 001 American Express, 002 Visa, 003 Mastercard, 004 Elo, 005 Hipercard, 006 Hiper, 007 Diners Club, 008 Cabal, 009 Sodexo, 010 Alelo, 011 Pluxee, 012 Ticket, 013 VR, 014 Ben, 015 Up, 016 GreenCard, 017 Personal Card, 018 Sênior, 019 Pix, 020 Apple Pay, 021 Google Pay e 022 Samsung Pay — as 4 primeiras receberam logo e as 18 restantes foram incluídas já com logo | Migration `000050` aplicada no dev DB (22 bandeiras, todas com logo); suíte **130 testes/4694 asserções** (`CardReconciliationTest` com 13 testes/710 asserções, validando existência dos 22 arquivos de logo, busca/exibição e upload); Pint limpo nos arquivos alterados; sem alteração de CSS/Vite |
| D-115 | Correções do catálogo de bandeiras: logos 50 px quadradas, Senff, Cabal, Ticket e busca normalizada | Em 30/12/2026 (commit `2a2aa84`), a partir da revisão do usuário: **(1) Padrão 50 px quadrado:** todos os 22 arquivos de logo foram normalizados para **PNG 256×256 (quadrado)** em `public/images/card_brands/` e `CardBrand::logoHtml()` passou a renderizar um quadrado de 50×50 px com `box-sizing:border-box`, borda `#e4e4e7`, raio 6 px, fundo branco e `object-fit:contain` (nos seletores, 24×24 px com raio 4 px). **(2) Senff:** removida a bandeira inexistente **Sênior** — o código `018` passou a ser **Senff**, com logo oficial em `images/card_brands/senff.png` (migration `000051`, aplicada também em bases novas). **(3) Cabal:** a logo foi refeita no padrão azul com losango e “CABAL” branco, substituindo a marca verde triangular que estava incorreta. **(4) Ticket:** nova logo quadrada em círculo vermelho com “Ticket” branco, substituindo o lockup horizontal “Ticket | Edenred” que ficava ilegível em 50 px. **(5) Busca:** `ListCardBrands` passou a pesquisar com `LOWER()` e comparação compacta (sem espaços/hífens), de modo que `samsungpay` encontra “Samsung Pay” e `pluxee` encontra “Pluxee” também no PostgreSQL (que diferencia caixa no `LIKE`). Todas as 22 logos foram conferidas visualmente na lista em 50 px quadrados | Migration `000051` aplicada no dev DB (Senff no código 018; 22 logos `.png` finais; Sênior removida); suíte **130 testes/4704 asserções** (`CardReconciliationTest` com 13 testes/720 asserções, incluindo busca por `samsungpay`, `pluxee`, `senff` e `ticket`, existência dos 22 arquivos e ausência de Sênior); Pint limpo; verificação visual em 1440 px do catálogo com logos 50×50 quadrados |
| D-116 | Refinamento das logos das bandeiras (512×512 quadrados) e validação visual das telas | Em 30/12/2026 (commit `48b36ef`), após revisão do usuário sobre nitidez (Samsung Pay, Apple Pay, Diners Club borrados; Cabal e GreenCard a melhorar; Ticket já ajustada), todas as **22 logos** foram refeitas em **PNG 512×512 (quadrados)** em `public/images/card_brands/`: ícones vetoriais (American Express, Visa, Diners Club, Pix, Apple Pay, Samsung Pay, Google Pay, Pluxee, Sodexo, Hipercard) foram rasterizados em alta densidade e reduzidos com Lanczos; raster oficiais (Elo, Hiper, Alelo, Up, Senff, Personal Card) foram reamostrados em 480–512 px; **Cabal** recebeu badge azul redesenhado com losango + “CABAL” em 512 px; **Ticket** ganhou círculo vermelho com “Ticket” branco em alta resolução; **VR** e **Ben** foram redesenhados em 512 px; **GreenCard** virou badge verde quadrado com símbolo de anéis e “Green/Card” em duas linhas (legível em 50 px); **Mastercard** passou a ser vetor rasterizado com os dois círculos oficiais e interseção laranja; **Apple Pay/Samsung Pay/Google Pay/Pix/Diners** agora são renderizados a partir dos SVGs em alta densidade (sem upscaling). `CardBrand::logoHtml()` exibe caixa quadrada de **50×50 px** com `padding:2px` (antes 3px), borda `#e4e4e7`, raio 6 px e `object-fit:contain` (nos seletores, 24×24 px com padding 1 px). **Validação visual:** capturas das 3 páginas do Catálogo de bandeiras em 1440 px (página 1: Alelo, American Express, Apple Pay, Ben, Cabal, Diners Club, Elo, Google Pay, GreenCard, Hiper; página 2: Hipercard, Mastercard, Personal Card, Pix, Pluxee, Samsung Pay, Senff, Sodexo, Ticket, Up; página 3: VR, Visa) confirmando logos nítidas e quadradas em 50 px | Suíte **130 testes/4748 asserções** (`CardReconciliationTest` com 13 testes/764 asserções, incluindo verificação de que os 22 arquivos são quadrados via `getimagesize`); Pint limpo; sem alteração de schema/CSS/Vite; telas validadas por screenshot em 1440 px |
| D-117 | Centralização da logo da Cabal e remoção da Sodexo do catálogo de bandeiras | Em 30/12/2026 (commit `c809e85`), a pedido do usuário: **(1) Cabal:** o conjunto losango + “CABAL” foi redesenhado matematicamente centralizado dentro do cartão azul (grupo de 459 px em canvas 512 px, iniciando em x=26,5 e terminando em x=485,5 — centro exato 256 px), corrigindo o deslocamento à direita; **(2) Sodexo removida:** como a **Pluxee** assumiu a operação da Sodexo no Brasil, a bandeira **Sodexo (código 009)** foi excluída do catálogo e o arquivo `public/images/card_brands/sodexo.png` removido; a migration `000052` migra eventuais vínculos de `acquirer_card_brand` de Sodexo para **Pluxee** antes de excluir o registro, preservando configurações de adquirentes que aceitavam Sodexo. O catálogo passa a ter **21 bandeiras** (001 a 008, 010 a 022; código 009 fica vago) | Migration `000052` aplicada no dev DB (Sodexo removida; 21 bandeiras com logos quadrados); suíte **130 testes/4744 asserções** (`CardReconciliationTest` com 13 testes/760 asserções, validando ausência de Sodexo); Pint limpo; validação visual em 1440 px da página 1 do catálogo confirmando a Cabal centralizada e o total 21 |
| D-118 | Pedido de venda: diagnóstico da ausência de adquirentes e orientação de ativação | Em 30/12/2026 (commit `b60f1b6`), ao verificar o relato de que os adquirentes não apareciam no Pedido de venda, foi constatado que **não havia bug de código**: a empresa `Empresa Demo` estava com **0 adquirentes configurados** (`acquirers` por empresa) — o catálogo global tinha 13 marcas, mas, conforme a regra multiempresa (D-112), as marcas só aparecem em Vendas/Conciliação depois de ativadas em **Financeiro › Adquirentes › Novo adquirente**; além disso, o campo **Adquirente** no Pedido de venda só é exibido quando a forma de pagamento é **Cartão de Crédito/Débito**. Para evitar dúvida, o formulário de Pedido de venda passou a exibir placeholder e texto de ajuda específicos quando a empresa não possui adquirente ativo: **“Nenhum adquirente ativo nesta empresa. Ative a marca desejada em Financeiro › Adquirentes › Novo adquirente.”**; com adquirente ativo, volta a mostrar “Selecione o adquirente” e “Usado para gerar automaticamente as parcelas na Conciliação de cartões.” Nenhum dado foi criado ou alterado no dev DB | Novo teste em `CardReconciliationTest` cobrindo empresa sem adquirente ativo (mensagem orientativa) e após ativar `Bin` (texto normal e opção disponível); suíte **131 testes/4756 asserções**; Pint limpo; sem alteração de schema/CSS/Vite |
| D-119 | Bandeira do cartão na Conciliação de cartões: lançamento manual, importação CSV, lista e filtro | Em 30/12/2026 (commit `1f862db`), a pedido do usuário (faltava informar se o cartão era Visa, Master etc. no lançamento manual e no CSV), foi adicionada a **bandeira** à Conciliação de cartões: a migration `000053` cria `card_reconciliations.card_brand_id` (UUID opcional, índice e FK para `card_brands` com `nullOnDelete` no PostgreSQL), exposto no model `CardReconciliation` e na relação `cardBrand()` (com `withTrashed`); `CardBrand::activeOptions()` fornece o seletor com logo 24 px + `Código — Nome`, mantendo a bandeira atual mesmo inativa/excluída. **Formulário manual:** novo campo **Bandeira** (pesquisável, opcional) ao lado de Forma de recebimento, reorganizando as linhas do cartão em 12 colunas (Adquirente/Forma/Bandeira; Venda/Emissão/Vencimento/Parcela; Total/Valor bruto/Taxa/Valor líquido; Taxa real/Compensação/Observações). **Lista:** nova coluna **Bandeira** (logo 50 px + nome; “—” quando não informada), filtro **Bandeira** (Todas + catálogo por código/nome), busca por bandeira (nome ou código, além de venda/adquirente/observação) e texto do campo de busca atualizado. **CSV:** coluna opcional `Bandeira` (cabeçalhos aceitos: bandeira, bandeira do cartão, bandeira cartão, card brand, card_brand, brand, rede, scheme); casa o valor pelo **nome, código ou apelido usual** ignorando caixa/acentos/espaços/hífens (`Visa`, `master`→Mastercard, `002`→Visa, `Amex`→American Express, `Diners`→Diners Club, `Apple/Google/Samsung`→Apple Pay/Google Pay/Samsung Pay); valor vazio deixa a bandeira nula; valor desconhecido gera erro na linha (“bandeira … não encontrada no catálogo de bandeiras”). A descrição do modal de importação foi atualizada. Vendas continuam gerando parcelas sem bandeira (não informada na venda) | Migration `000053` aplicada no dev DB; suíte **132 testes/4787 asserções** (`CardReconciliationTest` com 15 testes/803 asserções, incluindo novo teste de resolução de bandeira no CSV por nome/código/apelido e erro de bandeira desconhecida, além de criação/edição/filtro/busca por bandeira); Pint limpo; validação visual em 1440 px do formulário “Novo lançamento” (campo Bandeira) e da lista (coluna Bandeira com logos de Visa e Mastercard, filtro e busca) |
| D-120 | Bandeira do cartão no Pedido de venda, na Venda e na geração automática da Conciliação | Em 30/12/2026 (commit `a25cb88`), a pedido do usuário (faltava onde incluir a bandeira na venda), o **Pedido de venda** ganhou o campo **Bandeira** (seletor pesquisável com logo 24 px + `Código — Nome` do catálogo global de bandeiras, opcional, visível somente quando a forma de pagamento é Cartão de Crédito/Débito, com texto de ajuda “Opcional — usada na Conciliação de cartões.”). A migration `000054` adiciona `card_brand_id` (UUID opcional, índice e FK para `card_brands` com `nullOnDelete` no PostgreSQL) em `sales_orders` e `sales`; os models `SalesOrder` e `Sale` expõem `cardBrand()` (com `withTrashed`). O `SaleService` valida a bandeira (`card_brand_id` inválido gera “Selecione uma bandeira válida.”), grava apenas em vendas no cartão (ao trocar para PIX/Dinheiro/Boleto a bandeira é limpa, inclusive na edição do pedido) e copia `card_brand_id` do pedido para a Venda. Na confirmação, `CardReconciliationService::generateFromSale` copia a bandeira da venda para todas as parcelas geradas na Conciliação de cartões. A página **Visualizar Venda** exibe **Bandeira** nas seções Condições da negociação e Conciliação de cartões; a lista de conciliação já exibe a coluna com logo e filtro. O formulário do pedido foi reorganizado em 12 colunas mantendo 4 linhas (Status/Cliente/Vendedor; Data/Prazo/Forma/Adquirente; Bandeira/Parcelas/Condições/1º vencimento; Intervalo/Desconto/Informações) | Migration `000054` aplicada no dev DB; suíte **132 testes/4815 asserções** (`CardReconciliationTest` com 15 testes/831 asserções, validando campo visível/oculto no formulário, gravação no pedido, cópia para venda e parcelas, limpeza em PIX, exibição na Venda e bandeira inválida); Pint limpo; validação visual em 1440 px do formulário “Editar Pedido de venda” (campo Bandeira na terceira linha) e da página “Visualizar Venda” (Bandeira nas Condições e na Conciliação) |
| D-121 | PIX como tipo de taxa no Adquirente (PIX da maquininha) e suporte a PIX na Conciliação | Em 30/12/2026 (commit `043a626`), a pedido do usuário (faltava o PIX no tipo de taxa do adquirente — PIX da maquininha), o enum `CardPaymentMethod` ganhou o caso `Pix = 'pix'` (label **PIX**, cor gray), incluindo **PIX** na opção **Tipo** do repeater **Taxas por tipo e parcelas** do adquirente ao lado de **Crédito** e **Débito**; a descrição da seção passou a citar “Crédito, Débito ou PIX da maquininha” e o toggle da taxa passou de “Cartão ativo” para **“Ativo”**. O PIX também passou a ser aceito como forma de recebimento na **Conciliação de cartões** (formulário manual, filtro, lista e CSV: `parsePaymentMethod` reconhece `pix`, mensagem de erro “use Crédito, Débito ou PIX”); a comparação de taxa prevista usa normalmente a taxa PIX cadastrada no adquirente (`feeFor`). A geração automática por venda permanece restrita a Cartão de Crédito/Débito (`PaymentMethod::cardType()` não considera PIX). Não houve alteração de schema (`card_type` e `payment_method` já são string) | Novo teste em `CardReconciliationTest` validando `CardPaymentMethod::options()` com Crédito/Débito/PIX, persistência de taxa PIX no cadastro do adquirente e conciliação PIX manual e por CSV com comparação da taxa prevista; suíte **133 testes/4840 asserções** (`CardReconciliationTest` com 16 testes/856 asserções); Pint limpo; sem alteração de schema/CSS/Vite |
| D-122 | Taxas por bandeira, modal “Gerar parcelas (1x a 12x)” e bandeira obrigatória no cartão | Em 30/12/2026 (commit `8343f5d`), a pedido do usuário, foi implementado o tratamento de taxas diferentes por bandeira (ex.: InfinitePay: Visa/Mastercard × Elo/Amex) e a melhoria de UX acordada: **(1) Taxas por bandeira:** migration `000055` cria o pivot `acquirer_fee_card_brand` (`acquirer_fee_id`, `card_brand_id`, timestamps, PK composta, cascade no fee e restrict na bandeira); `AcquirerFee::cardBrands()` (com `withTrashed`) e `CardBrand::acquirerFees()`; `Acquirer::feeFor($tipo, $parcelas, $bandeira = null)` procura primeiro a taxa ativa específica da bandeira e depois faz fallback para a taxa genérica sem bandeiras (vazio = todas); sem bandeira informada só casa a genérica. No formulário do adquirente, cada linha do repeater ganhou o multi-select **Bandeiras** (vazio = todas; seleção específica para taxas por bandeira), salvo/sincronizado no pivot ao criar e editar (inclusive preenchido na edição). **Validação:** `AcquirerResource::validateFeeOverlaps` bloqueia faixas sobrepostas para o mesmo tipo e mesma bandeira/grupo genérico, permitindo sobreposição entre bandeiras diferentes e fallback genérico + específica. **(2) UX “Gerar parcelas (1x a 12x)”)**: a seção Taxas por tipo e parcelas ganhou o botão **Gerar parcelas (1x a 12x)** que abre modal com Tipo, Bandeiras, Quem paga, Ativo e mini-grade de taxas por parcela (1x a 12x; parcelas em branco não são geradas); ao confirmar, cria/substitui linhas exatas `1–1` a `12–12` com a taxa informada, sem sobreposição, mantendo o botão **Adicionar taxa** para PIX, débito, faixas e exceções. **(3) Bandeira obrigatória no cartão:** no Pedido de venda a Bandeira passa a ser obrigatória em Cartão de Crédito/Débito (`SalesOrderResource` + `SaleService::createOrder`/`confirmOrder` validam e retornam “Selecione a bandeira para vendas no cartão.”); vendas não-cartão continuam sem bandeira. **(4) Efeitos:** `CardReconciliation::expectedFeePercent()` passa a bandeira para `feeFor`; `CardReconciliationService::generateFromSale` calcula a taxa/geração com `sale->card_brand_id`; `CardReconciliationResource` carrega `acquirer.fees.cardBrands`; `CardBrandPolicy::forceDelete` também bloqueia bandeira vinculada a taxa de adquirente | Migration `000055` aplicada no dev DB; suíte **136 testes/4925 asserções** (`CardReconciliationTest` com 19 testes/939 asserções, cobrindo persistência/sincronização das bandeiras nas taxas, prioridade bandeira → fallback genérico, validação de sobreposição, modal 1x–12x gerando 12 linhas, taxa específica na conciliação e na geração automática da venda e bandeira obrigatória no cartão); Pint limpo; validação visual em 1440 px da tela “Editar adquirente” com o botão “Gerar parcelas (1x a 12x)” e o campo Bandeiras em cada linha de taxa; ação da modal validada por teste Livewire |
| D-123 | Simplificação dos rótulos de “Quem paga a taxa?” | Em 30/12/2026 (commit `ce8a9de`), a pedido do usuário, as opções do select **Quem paga a taxa?** (repeater de taxas do adquirente, modal “Gerar parcelas (1x a 12x)” e exibição na Venda) passaram de “Estabelecimento (absorve)” / “Cliente (repassa)” para **Estabelecimento** e **Cliente** em `CardFeeBearer::label()`. A regra interna de cálculo permanece inalterada (Estabelecimento absorve a taxa; Cliente tem o valor bruto majorado para líquido igual à parcela) e o resumo da conciliação continua exibindo “Absorvida”/“Repassada” via `shortLabel()` | Suíte **136 testes/4925 asserções** (`CardReconciliationTest` com 19/939 asserções, com asserts atualizados para os novos rótulos); Pint limpo; sem alteração de schema/CSS/Vite |
| D-124 | Padronização das mensagens de validação em pt-BR | Em 30/12/2026 (commit `9aa626f`), a pedido do usuário (a modal de importação CSV exibia “The arquivo CSV field is required.” em inglês), foi criado o pacote de traduções `lang/pt_BR` com `validation.php` completo (todas as regras do Laravel 13, incluindo size/between/gt/gte/lt/lte/min/max/password/required_* etc.), `auth.php`, `passwords.php` e `pagination.php`; o locale da aplicação já era `pt_BR`, mas sem os arquivos o Laravel caía no fallback `en`. O campo `file` do modal de importação CSV recebeu `validationAttribute('Arquivo CSV')`, garantindo a mensagem **“O campo Arquivo CSV é obrigatório.”** (validado também na ação Livewire `importCsv`). Todos os demais formulários e regras do Laravel/Filament passam a usar as mensagens padrão em português do Brasil, enquanto as mensagens customizadas dos services já estavam em pt-BR | Novo teste em `CardReconciliationTest` validando required/email em pt-BR e o erro do campo Arquivo CSV na ação de importação; suíte **137 testes/4934 asserções** (`CardReconciliationTest` com 20 testes/948 asserções); Pint limpo; sem alteração de schema/CSS/Vite |
| D-125 | Importação CSV mais tolerante a formatos e diagnóstico de cabeçalho | Em 30/12/2026 (commit `0d4186e`), a partir da falha “Colunas obrigatórias ausentes no CSV” relatada pelo usuário, o `CardReconciliationImportService` foi reforçado: **(1) codificação:** converte CSV UTF-16 LE/BE (com BOM) para UTF-8, além de remover BOM UTF-8; **(2) planilhas:** detecta XLSX/XLS (magic ZIP/OLE) e devolve mensagem clara “O arquivo enviado parece ser uma planilha (XLSX/XLS), não um CSV. Exporte a planilha como CSV e envie novamente.”; **(3) delimitador:** detecta `;`, `,` ou tabulação contando ocorrências fora de aspas nas primeiras linhas (não só na primeira linha); **(4) cabeçalho:** varre as primeiras 50 linhas não vazias e escolhe a que mais reconhece colunas, suportando relatórios com linhas de título/preâmbulo antes do cabeçalho, preservando o número real da linha nos erros; **(5) aliases extras:** ampliados para nomes comuns de adquirentes (ex.: `Data da transação`, `Tipo de pagamento`, `Data de vencimento`, `Número da transação`, `Data de pagamento`, `Valor total`, `Valor a receber` etc.); **(6) diagnóstico:** quando faltam colunas, a mensagem agora lista também “Cabeçalhos encontrados: …” e “Separador detectado: …”, facilitando identificar CSV fora do padrão. Todas as validações continuam em pt-BR | Novos testes em `CardReconciliationTest` cobrindo CSV com preâmbulo + aliases alternativos, UTF-16 LE com tabulação, detecção de planilha XLSX/XLS e mensagem de diagnóstico; suíte **138 testes/4953 asserções** (`CardReconciliationTest` com 21 testes/967 asserções); Pint limpo; sem alteração de schema/CSS/Vite |
| D-126 | Importação do relatório nativo da InfinitePay, adquirente opcional no modal e modelo padrão de CSV | Em 30/12/2026 (commit `bc0130b`), analisando o arquivo real `report_20261230_165737.csv` da InfinitePay, foi implementado suporte ao layout nativo: cabeçalhos reconhecidos `Data e hora` (emissão com data/hora), `Meio - Meio` (Crédito/Débito/PIX), `Meio - Bandeira` (Mastercard etc.), `Meio - Parcelas` (total de parcelas), `Identificador` (venda), `Status`, `Valor (R$)`, `Líquido (R$)`, `Taxa Aplicada - Valor(R$)` (taxa negativa com apóstrofo é convertida em valor absoluto), `Taxa Aplicada - Aplicada(%)` ignorada, `Plano`, `NSU`/`Origem - Nome`; `Status`/`Plano`/`Origem`/`Dados adicionais` são gravados nas observações. **Regras:** `Vencimento` passou a ser opcional no CSV (quando ausente usa a data de emissão); `parseDate` aceita data/hora (`d/m/Y H:i`, `d/m/Y H:i:s` etc.); a coluna `Adquirente` continua aceita e tendo prioridade, mas quando ausente o importador usa o adquirente informado no modal (**Adquirente do arquivo**) ou, havendo apenas um adquirente ativo na empresa, usa-o automaticamente; com mais de um adquirente ativo sem coluna `Adquirente`, exige a seleção (“Selecione o adquirente do arquivo na importação.”). O modal de importação ganhou o select **Adquirente do arquivo** com logos, descrição atualizada e link **Baixar modelo padrão de CSV** (`public/templates/conciliacao-cartoes-modelo.csv`, com cabeçalho `Adquirente;Venda;Forma de Recebimento;Emissão;Vencimento;Parcela;Valor Bruto;Taxa;Bandeira;Compensação;Observações`). O modelo padrão único atende qualquer adquirente; relatórios nativos específicos são tratados por mapeamento de cabeçalhos no importador | Novo teste em `CardReconciliationTest` com o conteúdo real do relatório InfinitePay (parcela 1/3, 23/12/2026 16:57, Mastercard, 651,77 bruto, 611,89 líquido, taxa negativa 39,88, 6,11%, Plano 1 Dia Útil, status Aprovada), cobrindo fallback de adquirente único, erro com múltiplos adquirentes, seleção pelo modal e deduplicação; suíte **139 testes/4989 asserções** (`CardReconciliationTest` com 22 testes/1003 asserções); Pint limpo; modelo padrão presente e validado por teste |
| D-127 | Tolerância de arredondamento de R$ 0,01 na comparação de taxas da Conciliação | Em 30/12/2026 (commit `daab414`), a partir do caso real InfinitePay (bruto R$ 651,77, taxa R$ 39,88, líquido R$ 611,89, prevista 6,12% = R$ 39,89 → “−R$ 0,01 abaixo”), foi adicionada `CardReconciliation::hasRoundingOnlyFeeDifference(int $toleranceCents = 1)`: diferenças de até 1 centavo para cima ou para baixo passam a ser exibidas como **“Igual à prevista”** (com `title` “Diferença considerada arredondamento de centavos” quando houver 1 centavo), sem classes de acima/abaixo. O valor exato de `feeDifferenceCents()` continua preservado internamente; diferenças a partir de R$ 0,02 continuam exibindo “+R$ … acima”/“−R$ … abaixo” | Suíte **140 testes/5006 asserções** (`CardReconciliationTest` com 23 testes/1020 asserções, cobrindo o caso real InfinitePay com taxa 6,12% por bandeira Mastercard 3x e o limite de 1 centavo para cima/baixo vs 2 centavos); Pint limpo; sem alteração de schema/CSS/Vite |
| D-128 | Conciliação por venda, planos de recebimento, casamento automático com o relatório da adquirente, Contas a Receber e relatório de conferência | Em 31/12/2026 (commit `993fad5`), implementado o bloco aprovado: **(1) Campos:** `acquirer_nsu` (Identificador/NSU da adquirente, opcional) e `sale_time` (Hora da venda) em Pedido de Venda e Venda; `acquirer_nsu` também na OS; `SaleService` valida/copia os campos; SaleResource exibe NSU e hora. **(2) Plano no adquirente:** migration `000056` adiciona `settlement_plan` (`immediate` Na hora / `business_days` D+N dias úteis / `per_installment` Sem antecipação) e `anticipation_mode` (`included` Incluída nas taxas / `separate` Cobrada à parte (Etapa 2) / `none`); campo de prazo relabelado “Dias úteis (D+N)” (padrão 1); `BrazilianBusinessDays` calcula dias úteis pulando sábados, domingos e feriados nacionais (fixos + Paixão de Cristo). **(3) Uma linha por venda:** migration `000058` adiciona campos esperado/realizado em `card_reconciliations` (`expected_*`, `realized_*`, `expected_compensation_date`, `realized_compensation_date`, `realized_at`, `import_reference`, `settlement_plan`, `acquirer_nsu`, `emission_time`) e status `Sem vínculo`/`Parcialmente conciliado`; migration `000059` cria `card_reconciliation_schedules` (agenda de liquidações: antecipado = 1 liquidação total na data prevista; sem antecipação = N liquidações com vencimentos) e `CardReconciliationSchedule`. `generateFromSale` cria 1 lançamento por venda (`sale:{id}`), calcula taxa no total nos planos antecipados e por parcela no parcelado, grava a agenda e gera títulos em **Contas a Receber** (`financial_entries`, conta 1.01.02.003 Cartões e adquirentes a receber, valor líquido previsto, vencimento da liquidação; 1 título no antecipado e N no parcelado; `financial_entry_id` na agenda); baixa continua manual no Contas a Receber. **(4) Casamento/importação:** o CSV casa automaticamente por data exata + adquirente + bandeira + parcelas + bruto previsto + líquido previsto (tolerância de R$ 0,01 no líquido para arredondamento); com 1 venda candidata chama `mergeRealized` (atualiza o mesmo lançamento com realizado, mantendo previsto; status Conciliado se data prevista <= hoje com `compensation_date` = data prevista, ou Pendente se antes; data explícita de compensação no CSV continua conciliando); com 0 ou >1 candidatas cria lançamento **Sem vínculo** (nota “Mais de uma venda compatível” quando ambíguo); reimportação idempotente por `import_reference`; `promoteDueSettlements` promove pendentes na data prevista (chamado no mount da lista). Ação **Vincular venda** nos Sem vínculo lista vendas previstas pendentes e chama `linkUnlinked` (absorve o realizado no lançamento da venda e exclui o sem vínculo, sem duplicar). **(5) Tela:** tabela mostra bruto/taxa/líquido realizados com subtítulos de previsto, comparação previsto × realizado com tolerância de R$ 0,01, coluna NSU/Identificador oculta, busca por NSU, ações Vincular venda/Conciliar/Reabrir/Editar etc; resumo e filtros mantidos; SaleResource mostra a conciliação por venda com previsto. **(6) Relatório para conferência:** `CardReconciliationReportService` + `SimplePdfTable` + `CardReconciliationReportController` + rota `GET /financeiro/conciliacao-cartoes/relatorio` autenticada/empresa e ação **Relatório para conferência** no toolbar geram **somente previstos** (`expected_gross_amount_cents` não nulo) em **CSV, Excel (.xlsx), OFX e PDF**, sem logos/cards, colunas Data/Hora, Venda, Adquirente, Forma, Bandeira, Parcelas, Bruto previsto, Taxa prevista %, Taxa prevista R$, Líquido previsto, Compensação prevista, Plano, NSU/Identificador, Status; filtros por emissão, adquirente, bandeira e forma. **Etapa 2 (taxa de antecipação separada) permanece planejada** em `docs/PLANEJAMENTO_CONCILIACAO_CARTOES.md` | Migrations `000056`–`000059` aplicadas no dev DB; suíte **147 testes/5152 asserções** (`CardReconciliationTest` com 30 testes/1166 asserções, cobrindo plano/dias úteis/feriados, uma linha + agenda + Contas a Receber, casamento automático no valor real da InfinitePay, pendência até a data prevista e promoção, Na hora, vendas idênticas → Sem vínculo → vínculo manual sem duplicar, relatório CSV/OFX/XLSX/PDF só previstos e rota autenticada, NSU/hora em Pedido/Venda/OS); Pint limpo; sem alteração de CSS/Vite |
| D-129 | Relatório de conferência em branco: migração dos lançamentos legados e filtro de previstos não realizados | Em 31/12/2026 (commit `6bc8c90`), o usuário gerou o PDF e ele saiu apenas com cabeçalho. Causa: os lançamentos existentes no dev DB eram anteriores ao modelo de previsto × realizado (linhas por parcela `sale:{sale}:{n}` e uma linha CSV sem vínculo), todos com `expected_*`/`realized_*` nulos, e o relatório filtra por `expected_gross_amount_cents`. Correções: **(1)** migration `000060` converte os lançamentos legados de venda em **1 cabeçalho por venda + agenda `card_reconciliation_schedules`** (agrupando por `sale_id`, somando bruto/taxa/líquido, preenchendo `expected_*`, `expected_compensation_date`, `settlement_plan=per_installment`, preservando status/compensação/realizado quando conciliado) e converte linhas CSV antigas sem venda em **Sem vínculo** com `realized_*` e `import_reference`; **(2)** o relatório agora inclui **somente previstos ainda não realizados** (`expected_gross_amount_cents` preenchido **e** `realized_gross_amount_cents` nulo), excluindo sem vínculo e já conciliados; no dev DB o PDF passou a listar a Venda #0002 (Pendente) e a listar corretamente 3 registros (Venda 1 conciliada, Venda 2 prevista e 284852 sem vínculo) | Migration `000060` aplicada no dev DB; suíte **147 testes/5154 asserções** (`CardReconciliationTest` com 30 testes/1168 asserções, com teste garantindo que conciliado e sem vínculo não entram no relatório); Pint limpo; sem alteração de schema além da migração de dados |
| D-130 | Rotina “Reabrir pedido para correção” (desfaz venda, conciliação e contas a receber e volta o pedido para edição) | Em 31/12/2026 (commit `b897a89`), a pedido do usuário após lançar valores errados em um pedido já confirmado (Venda 3 com bruto R$ 651.778,87 em vez do valor correto), foi criada a rotina `SaleService::reopenOrderForCorrection`: em transação, valida que o pedido possui venda ativa, não está Finalizado/Cancelado, que **nenhuma conciliação de cartões está realizada** (`realized_gross_amount_cents`/status Conciliado ou Parcialmente conciliado em cabeçalho ou agenda) e que **nenhum título do Contas a Receber tem baixa** (`settled_amount_cents`/`financial_settlements`); apaga os títulos não baixados, as agendas, os lançamentos de conciliação e a venda/itens, e devolve o pedido ao status **Orçamento** com `confirmed_at` nulo, preservando os itens do pedido para correção. Ao confirmar novamente, o pedido gera nova venda (reaproveitando o número da venda desfeita quando ela era a última), nova conciliação prevista e novos títulos no Contas a Receber com os valores corrigidos. **Interface:** ação em ícone **Reabrir para correção** na lista de Pedidos de venda, ação **Reabrir para correção** no cabeçalho de edição do Pedido de venda e ação **Reabrir pedido para correção** na página Visualizar Venda, todas com confirmação e aviso claro do que será desfeito; permissão `SalesOrderPolicy::reopen` restrita a admin/gestor (quem gerencia vendas) e somente quando existe venda | Novos testes em `CardReconciliationTest`: reabrir venda com valor errado, conferir remoção de venda/itens/conciliação/agenda/títulos, corrigir item e reconfirmar reaproveitando o número com novos valores e novo título; bloqueio quando a conciliação já foi realizada e quando há título baixado; política de permissão. Suíte **149 testes/5188 asserções** (`CardReconciliationTest` com 32 testes/1202 asserções); Pint limpo; sem alteração de schema/CSS/Vite |
| D-131 | Cálculo do previsto em vendas parceladas com repasse: total da venda → rateio nas parcelas | Em 31/12/2026 (commit `279364e`), o usuário questionou “−R$ 0,02 abaixo” na Venda 3 (bruto realizado R$ 651,77, taxa R$ 39,88, líquido R$ 611,89; previsto bruto R$ 651,79, taxa R$ 39,90, líquido R$ 611,89). Diagnóstico: no plano `per_installment` com `fee_bearer=customer`, o previsto era calculado **parcela por parcela**, arredondando cada parcela (R$ 13,30 × 3 = R$ 39,90; bruto R$ 651,79), enquanto o adquirente calcula sobre o total (gross-up total R$ 611,89 ÷ 0,9388 = R$ 651,78 → taxa R$ 39,89; real R$ 651,77 / R$ 39,88, diferença de 1 centavo por arredondamento do adquirente). Correção no `CardReconciliationService::generateFromSale`: o **total previsto** (gross-up/repassado ou absorvido) é calculado sempre sobre o **total da venda**; no plano `Sem antecipação` os valores são rateados entre as parcelas (cliente: líquidos base/resto e brutos proporcionais fechando no total; estabelecimento: brutos base/resto e taxas rateadas fechando no total). Migration `000061` recalcula `expected_gross/fee/net` de cabeçalhos `per_installment` e suas agendas já existentes; Venda 3 passou a previsto R$ 651,78 / taxa R$ 39,89 / líquido R$ 611,89, ficando com diferença de R$ 0,01 (tratada como arredondamento → “Igual à prevista”) | Migration `000061` aplicada no dev DB; suíte **150 testes/5199 asserções** (`CardReconciliationTest` com 33 testes/1213 asserções, incluindo caso da Venda 3 e rateio das 6x); Pint limpo; sem alteração de CSS/Vite |
| D-132 | Vencimentos errados no Contas a Receber: plano do adquirente em D+N dias úteis, ocultação de 1º vencimento/intervalo em planos antecipados e correção da Venda 3 | Em 31/12/2026 (commit `13d498e`), o usuário verificou que a Venda 3 (#0003, líquido R$ 611,89, 23/12/2026, InfinitePay/Mastercard 3x) havia gerado 3 títulos no Contas a Receber (31/12/2026, 30/01/2027 e 01/03/2027) em vez de um único título em 24/12/2026. **Causa:** o adquirente InfinitePay estava configurado como `Sem antecipação (por parcela)` com `repayment_days=30` (padrão antigo) e o pedido tinha 1º vencimento 31/12 + intervalo 30; o plano sem antecipação usa esses campos para gerar N liquidações/títulos. A InfinitePay opera em `D+N dias úteis` (1 Dia Útil) nos planos com antecipação. **Correções:** (1) `SalesOrderResource` — quando a forma de pagamento é cartão e o adquirente selecionado está em `Na hora` ou `D+N dias úteis`, os campos **1º vencimento** e **Intervalo entre parcelas** ficam ocultos e o intervalo não é obrigatório (a data de compensação é calculada pela data da venda + dias úteis, ignorando vencimento/intervalo); adquirente passou a ser `live()` para recalcular a visibilidade; (2) `SaleService::confirmOrder` deixou de exigir `first_due_date` para cartão em planos `Na hora`/`D+N dias úteis` (continua exigindo nos demais); (3) **dados do dev DB:** InfinitePay atualizada para `settlement_plan=business_days`, `repayment_days=1`, `anticipation_mode=included`; Venda 3 corrigida — conciliação com `settlement_plan=business_days`, `expected_compensation_date`/`realized_compensation_date`/`compensation_date`/`due_date` = 24/12/2026, uma única liquidação (1/1) com previsto R$ 651,78 / taxa R$ 39,89 / líquido R$ 611,89 e realizado R$ 651,77 / R$ 39,88 / R$ 611,89 (diferença de R$ 0,01 tratada como arredondamento), e os 3 títulos abertos substituídos por **1 título de R$ 611,89 vencendo 24/12/2026** (em aberto para baixa manual) | Novo teste em `CardReconciliationTest`: formulário oculta 1º vencimento/intervalo para cartão em plano D+N dias úteis, pedido sem `first_due_date` é confirmado, gera 1 liquidação e 1 título em Contas a Receber com vencimento em 24/12/2026; suíte **151 testes/5213 asserções** (`CardReconciliationTest` com 34 testes/1227 asserções); Pint limpo; sem alteração de schema/CSS/Vite |
| D-133 | Vendas em Crediário e Boleto geram títulos no Contas a Receber | Em 31/12/2026 (commit `1d6adfe`), a pedido do usuário (“confirmar se o fluxo de meios de pagamento crediário e boleto estão ligados ao contas a receber”), foi verificado que **apenas Cartão** gerava Contas a Receber (via Conciliação de cartões) e que **Crediário e Boleto não geravam títulos** (a OS já gera título próprio ao faturar pelo `ServiceOrderService::bill`). **Implementação:** (1) `PaymentMethod` ganhou `isCreditSale()`, `isBoleto()` e `generatesReceivable()` (detecta pelo texto de tipo/nome normalizado sem acento: contém `crediario` ou `boleto`); (2) novo `SaleReceivableService::generateForSale` — ao confirmar o Pedido de venda em Crediário ou Boleto (não cartão), gera no Contas a Receber **um título por parcela** usando o **total da venda** rateado (resto na 1ª parcela), vencimentos a partir do `first_due_date` do pedido com `interval_days` (padrão 30), `entry_type = Instalment` quando parcelado com `group_uuid` e `OneTime` em 1x, conta contábil **1.01.02.004 (Outros recebíveis)**, `customer_id`, `document_number` = número da venda, descrição `Venda #NNNN · Forma · Nx (i/N)` e notas de origem; idempotente (não duplica se já houver título com `sale_id`); (3) migration `2026_12_31_000062_add_sale_id_to_financial_entries_table` adiciona `sale_id` (UUID opcional, índice e FK `nullOnDelete` no PostgreSQL) em `financial_entries`, preenchido também pelo `CardReconciliationService`; (4) `SaleService::confirmOrder` chama `SaleReceivableService::generateForSale` após `CardReconciliationService::generateFromSale`; (5) `SaleService::reopenOrderForCorrection` passa a localizar os títulos da venda **por `sale_id`** (além dos vínculos por agenda), removendo também os títulos de Crediário/Boleto sem baixa e mantendo o bloqueio quando há título baixado; (6) Dinheiro, PIX, transferência e Cartão não geram títulos por esse serviço (Cartão continua pela Conciliação). Não houve alteração no fluxo da OS, que já gera título no Contas a Receber ao faturar | Migration `000062` aplicada no dev DB; suíte **152 testes/5240 asserções** (`CardReconciliationTest` com 35 testes/1254 asserções, novo teste cobrindo Crediário 3x com 3 títulos/rateio/vencimentos/conta 1.01.02.004, Boleto 1x, PIX sem título, reabertura removendo os títulos do Crediário sem afetar o Boleto); Pint limpo; sem alteração de CSS/Vite. Observação: meios padrão detectados por tipo/nome — se um meio for renomeado sem conter “crediário” ou “boleto”, deixa de gerar automaticamente |
| D-134 | Reformulação de Produtos (catálogo completo, estoque/localização, Controle de unidades e séries) | Em 31/12/2026 (commit `d2120fa`), a pedido do usuário (reformular Produtos com pacote completo; categoria e marca como cadastros próprios; Armazéns e Números de série saindo do menu para dentro do formulário de Produtos; referência visual “Controle de unidades”), foi entregue: **(1) Banco (migrations `000063`–`000066`):** tabelas `product_categories` e `product_brands` (UUID, empresa, nome, ativo, soft delete); em `products`: `type` (`product`/`service`, padrão `product`), `category_id`, `brand_id`, `supplier_id`, `location_units` (JSON), `location_shelf` (Prateleira/Corredor), `location_number` (Número); em `product_serials`: `acotech_code` (código interno sequencial `ACO-U000001`…), `condition` (Novo/Usado/Recondicionado), `supplier_id`, `invoice_number`, `purchased_at`, `warranty_until`, `location` e `service_order_id`; migration cria/garante armazéns padrão `MATRIZ` (Matriz) e `FILIAL` (Filial) por empresa (inclusive hook em `Company::created`, via `DB` para não sofrer escopo de tenant) e faz backfill de `acotech_code` dos números de série existentes. **(2) Produtos (`ProductResource`):** lista no layout padrão ACOSped — breadcrumb “Estoque › Produtos”, título, cards Total/Ativos/Inativos integrados a filtros e busca, busca ampliada “Buscar por SKU, nome, código de barras, descrição, categoria ou marca”, **Filtrar** (Status, Tipo, Categoria, Unidade, Controle — lotes/séries, Estoque baixo, Registros), **Alternar colunas** com reordenação/restauração, **Novo produto**, tabela compacta e responsiva (SKU, Nome, Tipo, Categoria, Marca, Unidade, Preço, Custo, Margem, Estoque atual com alerta “Estoque baixo”, Mínimo, Ativo, Criado em), ações em ícones **Ajustar estoque** (modal Entrada/Saída com armazém Matriz/Filial, quantidade, custo e observações via `StockMovementService`), Editar, Excluir, Restaurar e Forçar exclusão, e ações em massa Ativar/Inativar/Excluir/Restaurar/Forçar. Formulário em cartão único denso 12 colunas: SKU numérico automático, Tipo Produto/Serviço (Serviço oculta e zera campos de estoque e não movimenta estoque), Nome, Ativo, Categoria e Marca com seleção pesquisável e **criação rápida** em modal (tabelas próprias e Policies), Fornecedor (cadastro existente), Unidade, Código de barras, NCM/CEST, Custo e Preço de venda em R$ com **margem/markup calculados** ao vivo, Estoque mínimo, Controla lotes, Controla números de série, **Unidades** multi-select (Matriz/Filial), **Prateleira/Corredor**, **Número**, Estoque atual e Descrição; criação com breadcrumb “Estoque › Produto novo”, título “Novo produto”, ações Cancelar/Salvar e inserir novo/Salvar e redirecionamento para a edição; edição com “Editar produto”, Salvar e Excluir. **(3) Controle de unidades:** RelationManager dentro da edição do Produto (produtos que controlam estoque), com cards **Disponíveis / Em OS / Vendidas / Indisponíveis** (mapeando `in_stock`/`reserved`/`sold`/`defective`), busca “Pesquisar por série, código ACOtech, fornecedor, nota, lote ou localização”, filtro Situação e tabela Código ACOtech, Número de série (com condição abaixo), Situação, Origem (fornecedor + NF), Compra/Garantia, Localização (unidade do produto se vazia), Rastreamento (“No estoque”/“OS #N”/“Vendida”) e ações **Histórico** (movimentações da unidade em modal) e **Editar**. Botões **Nova unidade** (série do fabricante opcional; em branco gera número interno `INT-000001`…) e **Entrada em lote** (modal estilo “Gerar parcelas”: modo **Gerar sequência interna** com prefixo/número inicial/quantidade até 500 ou **Informar números do fabricante** um por linha, com condição, situação, fornecedor, NF, compra, garantia e localização compartilhados); validação de duplicidade por empresa em `ProductUnitService`. **(4) Navegação/integrações:** `WarehouseResource` e `ProductSerialResource` saem do menu (`shouldRegisterNavigation = false`, rotas preservadas); Movimentações continua no Estoque filtrando produtos do tipo Produto; nos itens de Pedido de venda e de OS o seletor mostra somente produtos ativos do tipo Produto (incluindo o atual em edição) e, ao escolher o produto, **preenche automaticamente** Descrição, Valor unitário e Custo unitário; `StockMovementService` rejeita movimentação de Serviço | Migrations `000063`–`000066` aplicadas no dev DB (3 produtos existentes permanecem `product`; armazéns MATRIZ + FILIAL; 1 série existente com código ACOtech retroalimentado); suíte **159 testes/5443 asserções** (`ProductsTest` com 7 testes/203 asserções cobrindo formulário/edição, criação rápida de categoria/marca, Serviço sem estoque, filtros/busca/cards/estoque baixo, Ajustar estoque Entrada/Saída, Controle de unidades com unidade manual/interna/lote fabricante/lote sequência/edição/histórico/contadores, duplicidade, navegação oculta e autopreenchimento em Vendas e OS); Pint limpo; sem alteração de CSS/Vite |
| D-135 | Produtos separado de Serviços, categoria/subcategoria e Ficha da unidade com trilha | Em 31/12/2026 (commit `6dd8ee3`), a pedido do usuário (“não quero tratar produtos e serviços no mesmo lugar; quero cadastrar categoria e subcategoria dentro do formulário de produtos”, com print destacando a coluna Tipo e a Ficha da unidade com setas em Localização, Nota/lote, Custo, Compra/Garantia, Observações e Trilha), foi entregue: **(1) Fim da mistura Produto/Serviço em Produtos:** migration `000067` remove a coluna `products.type`; removido o enum `ProductType`, o campo Tipo do formulário, a coluna Tipo da lista, o filtro Tipo e toda a lógica de Serviço dentro de `Product` (`isService`/`tracksStock` e bloqueio de estoque); Produtos passa a ser exclusivamente catálogo de produtos. **(2) Categoria e subcategoria:** migration `000068` adiciona `parent_id` em `product_categories` (autorrelacionamento) e `subcategory_id` em `products`; o formulário de Produto ganhou **Categoria** (somente raízes, com criação rápida em modal) e **Subcategoria** (dependente da categoria, também com criação rápida em modal que grava `parent_id` = categoria selecionada), limpando a subcategoria ao trocar a categoria e validando que a subcategoria pertence à categoria/empresa; a lista ganhou coluna Subcategoria, filtro Subcategoria (dependente do filtro Categoria) e busca por categoria/subcategoria. **(3) Catálogo próprio de Serviços:** migration `000069` cria `services` (empresa, código numérico automático `0001`… via `HasAutoCode`, nome, descrição, custo/preço em centavos via `MoneyCast`, ativo, soft delete) e adiciona `service_id` em `sales_order_items`, `sale_items` e `service_order_items`; novo `ServiceResource` no grupo Estoque (menu **Serviços**, após Produtos) com layout padrão ACOSped (cards Total/Ativos/Inativos, busca, filtros Status/Registros, Alternar colunas, formulário em cartão único 12 colunas com Código, Nome, Ativo, Custo, Preço, Margem/Markup ao vivo e Descrição), páginas Novo/Editar, Policy e ações em massa; `SaleService` e `ServiceOrderService` validam/persistem `service_id`, usam o nome do serviço como descrição padrão e a confirmação do pedido copia `service_id` para `SaleItem`; os itens de Pedido de venda e OS mostram seletor de **Produto** quando o tipo é Produto ou de **Serviço** quando é Serviço (somente ativos, mantendo o atual em edição), limpam o outro vínculo ao alternar o tipo e preenchem automaticamente Descrição, Valor unitário e Custo unitário ao escolher o serviço. **(4) Ficha da unidade e trilha:** migration `000070` adiciona `cost_cents` e `notes` em `product_serials` e cria `product_serial_events` (empresa, unidade, usuário, ordem de serviço, tipo, título, descrição, ocorrido em, meta) com backfill de evento de Entrada para unidades existentes; `ProductSerial` gera automaticamente o evento **Entrada** ao criar a unidade, registra **Saída/Entrada de estoque** em `StockMovementService`, **Situação alterada** em `ProductUnitService::update` e eventos **Vínculo OS**/**Remoção OS** quando `service_order_id` muda; os modais de Nova unidade, Entrada em lote e Editar unidade ganharam Custo unitário e Observações; a ação de histórico virou **Ficha da unidade** (modal) com cabeçalho de código/série/situação, cards **Identificação** (Condição, Localização, Entrada), **Aquisição** (Fornecedor, Nota/lote, Custo), **Garantia e observações** (Compra, Garantia até, Observações) e a **Trilha desta unidade** em linha do tempo com data/hora, usuário, referência (OS #N, PRODUTO #SKU) e descrição, seguindo o print de referência | Migrations `000067`–`000070` aplicadas no dev DB (3 produtos preservados sem coluna type; 1 série existente com evento de Entrada retroalimentado); suíte **160 testes/5539 asserções** (`ProductsTest` com 6 testes e `ServicesTest` com 2 testes, 299 asserções somadas) cobrindo ausência de Tipo, categoria/subcategoria com criação rápida e validação, filtros/busca hierárquica, catálogo de Serviços separado e autopreenchimento em Vendas/OS, cópia de `service_id` para a venda, Ficha completa com Custo/Observações/Linha do tempo (Entrada, estoque, status, Vínculo/Remoção OS), duplicidade de série e navegação; Pint limpo; sem alteração de CSS/Vite |
| D-136 | Rótulo “SKU” alterado para “Código” nas telas de Produtos e itens | Em 31/12/2026 (commit `0c4e2fa`), a pedido do usuário (print do formulário “Novo produto” com o campo SKU destacado), o rótulo exibido **SKU** foi renomeado para **Código** nas telas: formulário de Produto (`sku` → label “Código”), coluna da lista de Produtos, placeholder da busca (“Buscar por Código, nome, código de barras, descrição, categoria ou marca”), coluna de Números de série (tela oculta), coluna da lista de Movimentações e coluna oculta “Código” nos itens de Pedido de venda e de OS. O nome técnico da coluna/atributo `sku` no banco e no model foi mantido (sem migration), preservando exportação Toledo, testes e integrações; apenas os rótulos visíveis mudaram | Testes atualizados (`ProductsTest` valida “Código” e ausência de “SKU” na lista/edição); suíte **160 testes/5543 asserções**; Pint limpo; sem alteração de schema/CSS/Vite |
| D-137 | Cabeçalho do formulário de Produto reorganizado no layout de referência e campo EX | Em 31/12/2026 (commit `98976c0`), a pedido do usuário (prints do formulário atual com a seta do Código de barras para o topo e do cadastro legado “Inclusão” com Código, Código de barras, Ativo, Data cadastro / Código NCM, EX, CEST / Descrição), o formulário de Produto foi reorganizado: **Linha 1:** Código (`sku`, 2 col.), **Código de barras** (5 col., movido da terceira linha para o cabeçalho ao lado do Código), **Ativo** (2 col.) e **Data cadastro** (3 col., somente leitura — `created_at` em edição ou data atual na criação); **Linha 2:** **Código NCM** (rótulo do campo `ncm`), **EX** e **CEST**; **Linha 3:** **Nome** em largura total; **Linha 4:** **Descrição** em largura total; abaixo seguem Categoria/Subcategoria/Marca/Fornecedor, Custo/Preço/Margem/Unidade, Estoque mínimo/Estoque atual/Controla lotes/Controla números de série e Unidades/Prateleira-Corredor/Número. Adicionado o campo fiscal **EX** (`products.ncm_ex`, string 10, nullable; migration `000071`) ao lado do NCM e do CEST | Migration `000071` aplicada no dev DB; `ProductsTest` atualizado (preenche e valida `ncm_ex = 001` e rótulos Código de barras, Data cadastro, Código NCM, EX); suíte **160 testes/5548 asserções**; Pint limpo; sem alteração de CSS/Vite |
| D-138 | Redução da largura dos campos do cabeçalho do Produto | Em 31/12/2026 (commit `b1fd93e`), a pedido do usuário (“Muito largo ficou feio vamos deixar isso mais curto”, com print destacando Código, Código de barras e Data cadastro), os três campos do cabeçalho do formulário de Produto passaram a ter largura máxima compacta via `extraFieldWrapperAttributes`: **Código** `max-width: 11rem` (placeholder simplificado para “Automático”), **Código de barras** `max-width: 18rem` e **Data cadastro** `max-width: 10rem`, mantendo os spans da grade de 12 colunas para preservar o espaçamento/distribuição da linha e a responsividade (os limites em rem cabem em telas menores sem quebrar o layout) | `ProductsTest` atualizado validando os estilos `max-width: 11rem`, `18rem` e `10rem`; suíte **160 testes/5551 asserções**; Pint limpo; sem alteração de schema/CSS/Vite |
| D-139 | Botão “Gerar código de barras” (EAN-8 interno) no formulário de Produto | Em 31/12/2026 (commit `7b90df2`), a pedido do usuário (print do cadastro legado com a ação “Gerar código de barras” ao lado do campo Código de barras), o campo **Código de barras** do formulário de Produto ganhou um botão de sufixo em ícone de código de barras com tooltip **“Gerar código de barras”**. A ação usa o novo `ProductBarcodeService::generateEan8`: gera o próximo **EAN-8 interno** por empresa no padrão da referência **29XXXXX + dígito verificador** (ex.: `2900001` → `29000012`, `2900002` → `29000029`), calculando o dígito verificador EAN-8 (pesos 3,1,3,1,3,1,3) e escolhendo o próximo número após o maior código já existente com prefixo 29 na empresa (incluindo produtos excluídos logicamente), garantindo unicidade; preenche automaticamente o campo `barcode`, que é o valor usado para impressão de etiquetas, e exibe notificação com o código gerado | `ProductsTest` com novo teste (sequência EAN-8, dígito verificador, ação de formulário e persistência do código gerado); suíte **161 testes/5566 asserções**; Pint limpo; sem alteração de schema/CSS/Vite |
| D-140 | Compactação do cabeçalho do Produto: NCM/EX/CEST na linha do Código de barras e Ativo após Data cadastro | Em 31/12/2026 (commit `e64e2b4`), a pedido do usuário (print destacando Código NCM/EX/CEST em linha própria e a ordem do Ativo), o cabeçalho do formulário de Produto passou a ficar em **uma única linha**: **Código** (2 colunas, largura máxima 11rem), **Código de barras** (3 colunas, 18rem, com botão de gerar EAN-8), **Código NCM** (2 colunas, largura reduzida para 8rem), **EX** (1 coluna, 4rem), **CEST** (1 coluna, 6rem), **Data cadastro** (2 colunas, 10rem) e **Ativo** (1 coluna) — movido para depois de Data cadastro. As linhas seguintes ficam apenas com Nome (largura total), Descrição (largura total) e os demais campos | `ProductsTest` atualizado validando os novos `max-width` (11rem, 18rem, 8rem, 4rem, 6rem e 10rem); suíte **161 testes/5569 asserções**; Pint limpo; sem alteração de schema/CSS/Vite |
| D-141 | Cabeçalho do Produto: remoção do EX, Nome entre Código e Código de barras e NCM/CEST na segunda linha | Em 31/12/2026 (commit `41e2d95`), a pedido do usuário (print do campo EX destacado: “remova esse EX não vou manter, deixe o nome entre o código e o código de barras, e desça para a linha de baixo o Código NCM e o CEST”), o campo **EX** foi removido do formulário e do model, e a coluna `products.ncm_ex` foi removida do banco pela migration `000072`; a **Linha 1** do cabeçalho passou a ser **Código** (2 colunas, 11rem) | **Nome** (4 colunas, largura total da célula, obrigatório) | **Código de barras** (3 colunas, 18rem, com botão de gerar EAN-8) | **Data cadastro** (2 colunas, 10rem) | **Ativo** (1 coluna, à direita); a **Linha 2** ficou com **Código NCM** (2 colunas, 8rem) e **CEST** (1 coluna, 6rem); a **Linha 3** mantém **Descrição** em largura total, seguida dos demais campos | Migration `000072` aplicada no dev DB; `ProductsTest` atualizado (campo `ncm_ex` ausente, EX removido, nova ordem/estilos); suíte **161 testes/5569 asserções**; Pint limpo; sem alteração de CSS/Vite |
| D-142 | Campo Nome renomeado para “Nome do Produto” e ampliado para a esquerda | Em 31/12/2026 (commit `f742ffb`), a pedido do usuário (“pode deixar o nome mais largo para a esquerda e renomeia nome para Nome do Produto”), o campo de nome do cadastro de Produto passou a exibir o rótulo **Nome do Produto**, ganhou **5 colunas** (antes 4) e passou a iniciar mais à esquerda porque o campo **Código** foi reduzido de 2 para **1 coluna** (placeholder “Ex.: 0001”; a largura máxima visual de 11rem permanece como limite). A Linha 1 do cabeçalho ficou: **Código** (1 coluna) | **Nome do Produto** (5 colunas) | **Código de barras** (3 colunas, 18rem, botão de gerar EAN-8) | **Data cadastro** (2 colunas, 10rem) | **Ativo** (1 coluna); Linha 2: Código NCM (2 colunas, 8rem) e CEST (1 coluna, 6rem); Linha 3: Descrição. A coluna da lista e o texto da busca também passaram a usar “Nome do Produto”/“nome do produto” | `ProductsTest` atualizado (rótulo Nome do Produto e busca); suíte **161 testes/5570 asserções**; Pint limpo; sem alteração de schema/CSS/Vite |
| D-143 | Campo Tipo do Produto (Produto simples / Produto com variações / Kit de produtos) | Em 31/12/2026 (commit `512fee6`), a pedido do usuário (print do select “Tipo *” com “Produto simples”, “Produto com variações” e “Kit de produtos” entre o código do produto e o Código NCM), foi criado o enum `ProductKind` (`simple`, `variable`, `kit`) e a migration `000073` adicionou `products.kind` (string 20, padrão `simple`) preenchendo os produtos existentes como **Produto simples**. No formulário de Produto, o campo obrigatório **Tipo** (select não nativo, padrão **Produto simples**, opções **Produto simples**, **Produto com variações**, **Kit de produtos**, largura máxima 14rem/3 colunas) foi inserido no início da Linha 2, antes de **Código NCM** (2 colunas, 8rem) e **CEST** (1 coluna, 6rem), mantendo a Linha 1 com Código | Nome do Produto | Código de barras | Data cadastro | Ativo e a Linha 3 com Descrição. O campo é apenas classificação nesta entrega (variações e composição de kits ficam para evolução futura) | Migration `000073` aplicada no dev DB (3 produtos existentes = `simple`); `ProductsTest` atualizado (criação com `kind = variable` e produto com `kind = simple` padrão); suíte **161 testes/5572 asserções**; Pint limpo; sem alteração de CSS/Vite |
| D-144 | Categoria reposicionada ao lado do Tipo, antes do Código NCM | Em 31/12/2026 (commit `44679f7`), a pedido do usuário (print com o campo Categoria destacado e seta apontando para o espaço entre Tipo e Código NCM), o campo **Categoria** foi movido da linha abaixo da Descrição para a **Linha 2** do cabeçalho, imediatamente após **Tipo** e antes de **Código NCM**: **Tipo** (2 colunas, 14rem), **Categoria** (2 colunas, largura máxima 16rem, mantendo criação rápida e limpeza da subcategoria), **Código NCM** (2 colunas, 8rem) e **CEST** (1 coluna, 6rem). A linha seguinte ficou com **Subcategoria**, **Marca** e **Fornecedor** em **4 colunas cada** (12 colunas totais) para manter o equilíbrio; a Descrição permanece em largura total antes dessa linha | `ProductsTest` atualizado (estilo `max-width: 16rem` da Categoria); suíte **161 testes/5573 asserções**; Pint limpo; sem alteração de schema/CSS/Vite |
| D-145 | Gerenciador de categorias de produtos em modal (4 níveis, criação/edição/exclusão inline e arrastar para reordenar/mover entre níveis) | Em 31/12/2026 (commit `354068d`), a pedido do usuário (print do modal “Categoria de produtos” com botão “Criar nova categoria principal”, “Expandir níveis”, linhas hierárquicas com +/⋮ e rodapé Fechar/Selecionar), o botão **+** do campo **Categoria** no formulário de Produto deixou de abrir o modal simples de nome e passou a abrir o gerenciador completo: novo componente Livewire `ProductCategoryManager` (`product-category-manager`, registrado no `EstoqueServiceProvider`) renderizado no modal do Filament (`category-manager-modal.blade.php`) com largura ampliada, título “Categoria de produtos” e descrição “Crie, edite, reordene, exclua categorias ou crie sub-categorias utilizando até 4 níveis. Arraste as categorias para movê-las entre os níveis.”; **Funcionalidades:** criação de categoria principal inline (“Criar nova categoria principal”), criação de subcategoria inline em cada linha (+), edição inline (✎), exclusão com bloqueio quando há subcategorias ou produtos vinculados, seleção por linha com confirmação por **Selecionar** (✓) e fechamento por **Fechar**, recolher/expandir níveis por nó e botão global “Recolher/Expandir níveis”; **Árvore e arrastar:** migração `000074` adicionou `product_categories.position`; o modal exibe a árvore real (até 4 níveis) e usa Sortable/x-sortable do Filament com `x-sortable-group="product-categories"` em listas aninhadas, permitindo reordenar irmãos e mover categorias entre níveis (inclusive para categorias vazias); `reorderCategory` valida empresa, impede ciclo (mover para dentro de si/descendente), bloqueia ultrapassar 4 níveis (considerando a altura da subárvore) e renumera posições em transação. **Seleção no Produto:** o evento `product-category-selected` é tratado pelo trait `ManagesProductCategories` (usado em `CreateProduct` e `EditProduct`): selecionar categoria raiz preenche `category_id` e limpa `subcategory_id`; selecionar qualquer descendente define `category_id` como a raiz e `subcategory_id` como o nó escolhido, fechando o modal; o campo **Subcategoria** passou a listar todos os descendentes com recuo visual (`ProductCategory::descendantOptions`) e a validação aceita qualquer descendente da categoria (`isDescendantOf`) | Migration `000074` aplicada no dev DB; `ProductsTest` atualizado/adicionado (gerenciador cria 4 níveis, bloqueia 5º nível; edição, exclusão bloqueada por vínculo/produto e permitida vazia; reordenação e movimentação entre níveis; bloqueio de ciclo e de profundidade >4; seleção raiz/subcategoria/4º nível preenchendo o formulário; criação rápida de subcategoria preservada); suíte **163 testes/5597 asserções**; Pint limpo; sem alteração de CSS/Vite (CSS do gerenciador no próprio Blade do componente) |
| D-146 | Campo Unidade movido para a linha da Categoria, antes do Código NCM | Em 31/12/2026 (commit `5b77269`), a pedido do usuário (print com o campo Unidade destacado e seta apontando para o espaço entre Categoria e Código NCM), o campo **Unidade** saiu da linha de preços e foi para a **Linha 2** do cabeçalho: **Tipo** (2 colunas, 14rem), **Categoria** (2 colunas, 16rem, gerenciador pelo +), **Unidade** (1 coluna, largura máxima 10rem; datalist UN/KG/G/L/ML/CX/PC/M/M²/M³/DZ/PAR), **Código NCM** (2 colunas, 8rem) e **CEST** (1 coluna, 6rem). A linha de preços ficou com **Custo**, **Preço de venda** e **Margem / markup** em 4 colunas cada, mantendo as linhas seguintes (Estoque mínimo/Estoque atual/Controla lotes/Controla números de série e Unidades/Prateleira-Corredor/Número) sem buracos | `ProductsTest` permanece verde (163 testes/5597 asserções); Pint limpo; sem alteração de schema/CSS/Vite |
| D-147 | Campo Marca movido para logo após a Categoria | Em 31/12/2026 (commit `28f2de2`), a pedido do usuário (print destacando o campo Marca na linha de Subcategoria/Fornecedor), o campo **Marca** foi movido para a **Linha 2**, imediatamente após **Categoria** e antes de **Unidade**: **Tipo** (2 colunas, 14rem), **Categoria** (2 colunas, 16rem), **Marca** (2 colunas, largura máxima 16rem, mantendo o seletor pesquisável e a criação rápida em modal), **Unidade** (1 coluna, 10rem), **Código NCM** (2 colunas, 8rem) e **CEST** (1 coluna, 6rem). A linha abaixo da Descrição ficou com **Subcategoria** (6 colunas) e **Fornecedor** (6 colunas) | `ProductsTest` permanece verde (163 testes/5597 asserções); Pint limpo; sem alteração de schema/CSS/Vite |
| D-148 | Campo Subcategoria movido para a frente da Categoria | Em 31/12/2026 (commit `9fb4aa0`), a pedido do usuário (“Reajuste a subcategoria a frente de categoria”), o campo **Subcategoria** saiu da linha abaixo da Descrição e foi para a **Linha 2**, imediatamente após **Categoria** e antes de **Marca**: **Tipo** (2 colunas, 14rem), **Categoria** (2 colunas, 16rem), **Subcategoria** (2 colunas, largura máxima 16rem, dependente da categoria, com criação rápida em modal e ajudante curta “Escolha a categoria primeiro.” quando vazia), **Marca** (2 colunas, 16rem), **Unidade** (1 coluna, 10rem), **Código NCM** (2 colunas, 8rem) e **CEST** (1 coluna, 6rem), totalizando 12 colunas; **Fornecedor** permanece na linha abaixo da Descrição (6 colunas) | `ProductsTest` permanece verde (163 testes/5597 asserções); Pint limpo; sem alteração de schema/CSS/Vite |
| D-149 | Largura do campo Data cadastro reduzida para o mesmo tamanho do Código NCM | Em 31/12/2026 (commit `690d4e9`), a pedido do usuário (“Diminua a largura da data de cadastro e deixe no tamanho do código NCM”), o campo **Data cadastro** passou de largura máxima **10rem** para **8rem**, igual ao **Código NCM** (`max-width: 8rem`), mantendo a coluna de 2 posições e o restante do cabeçalho inalterado (Unidade segue com 10rem) | `ProductsTest` atualizado para verificar duas ocorrências de `max-width: 8rem` (Código NCM e Data cadastro); suíte **163 testes/5599 asserções**; Pint limpo; sem alteração de schema/CSS/Vite |
| D-150 | Código NCM e CEST agrupados e movidos para a frente do Código de barras | Em 31/12/2026 (commit `14021d0`), a pedido do usuário (“Ajuste o Código NCM/CEST deixe ele mais junto e reposicione a frente do código de barras”), os campos **Código NCM** e **CEST** saíram do fim da Linha 2 e foram para a **Linha 1**, imediatamente após **Código de barras**, lado a lado e compactos: **Código** (1 coluna, 11rem), **Nome do Produto** (5 colunas), **Código de barras** (2 colunas, 18rem, botão de gerar EAN-8), **Código NCM** (1 coluna, 8rem), **CEST** (1 coluna, 6rem), **Data cadastro** (1 coluna, 8rem) e **Ativo** (1 coluna) — total 12 colunas. A Linha 2 ficou com **Tipo** (2), **Categoria** (2), **Subcategoria** (2), **Marca** (2) e **Unidade** (1) | `ProductsTest` permanece verde (163 testes/5599 asserções); Pint limpo; sem alteração de schema/CSS/Vite |
| D-151 | Campo “Vender no e-commerce” no cadastro de Produto | Em 31/12/2026 (commit `21e081b`), a pedido do usuário (prints indicando o espaço após Unidade e o select “Vender no e-commerce *” com “Sim, liberado” e “Não, bloqueado”), foi adicionado o campo obrigatório **Vender no e-commerce** (select não nativo, 3 colunas, largura máxima 18rem, opções **Sim, liberado** (`1`) e **Não, bloqueado** (`0`), padrão **Não, bloqueado**) ao final da **Linha 2**, logo após **Unidade**. Banco: migration `000075` adicionou `products.sell_on_ecommerce` (boolean, padrão `false`), preenchendo os produtos existentes como bloqueados; model `Product` com cast booleano e `formatStateUsing`/`dehydrateStateUsing` no formulário | Migration `000075` aplicada no dev DB (3 produtos existentes = `false`/“Não, bloqueado”); `ProductsTest` atualizado (produto criado com `sell_on_ecommerce = 1` e produto padrão `false`; rótulo visível no formulário); suíte **163 testes/5601 asserções**; Pint limpo; sem alteração de CSS/Vite |
| D-152 | Botão Ativo reajustado para antes da Data cadastro | Em 31/12/2026 (commit `3ee2f8a`), a pedido do usuário (“mova o data de cadastro um pouco mais a direita e reajuste o botão ativo”), a ordem do final da **Linha 1** foi invertida: **Ativo** passou para antes de **Data cadastro**, deixando a **Data cadastro** no final da linha (mais à direita): Código | Nome do Produto | Código de barras | Código NCM | CEST | **Ativo** | **Data cadastro**; larguras e demais linhas foram preservadas | `ProductsTest` permanece verde (163 testes/5601 asserções); Pint limpo; sem alteração de schema/CSS/Vite |
| D-153 | Botão “Composição de produtos e variações” para produtos com variações e kits | Em 31/12/2026 (commit `6a50a3b`), a pedido do usuário (prints do campo Tipo com “Produto com variações” e “Kit de produtos” selecionados), o select **Tipo** passou a ser `live()` e ganhou a ação de dica (botão) **“Composição de produtos e variações”**, visível somente quando o tipo é **Produto com variações** ou **Kit de produtos**, que abre um modal com o componente Livewire `ProductCompositionManager`. **Banco (migration `000076`):** tabelas `product_variations` (empresa, produto, código numérico automático por produto `0001`…, nome/variação, código de barras, custo, preço em centavos, ativo, soft delete; único por produto+código) e `product_kit_items` (empresa, produto kit, produto componente, quantidade decimal 15,3; único por kit+componente). **Modelos:** `ProductVariation`, `ProductKitItem` e relações `Product::variations()`/`kitItems()`. **Tela de composição:** para **Produto com variações**, lista/CRUD inline de variações (nova variação, editar, excluir; campos Variação obrigatório, Código automático numérico editável, Código de barras, Custo R$, Preço R$, Ativa); para **Kit de produtos**, lista/CRUD inline de itens do kit (Adicionar produto com select de produtos ativos da empresa exceto o próprio kit, Quantidade, editar quantidade, remover; bloqueia duplicidade e o kit conter ele mesmo). O modal tem largura ampliada, título “Composição de produtos e variações”, descrição, botão **Fechar** e, quando aberto em produto ainda não salvo, mostra “Salve o produto primeiro para gerenciar a composição de produtos e variações.” | Migration `000076` aplicada no dev DB; `ProductsTest` com novos testes (ação visível apenas para variation/kit em CreateProduct e EditProduct; CRUD de variações com código automático 0001/0002, custo/preço em centavos, edição, duplicidade e exclusão; CRUD de itens do kit com quantidade, edição, duplicidade, autobloqueio e remoção); suíte **165 testes/5647 asserções**; Pint limpo; sem alteração de CSS/Vite (CSS da tela embutido no Blade do componente) |
| D-154 | Botão de composição encaixado como ícone dentro do campo Tipo | Em 31/12/2026 (commit `c9b0f49`), a pedido do usuário (“Não gostei, deixa somente o botão, encaixe ele igual o da categoria sem texto”), a ação **Composição de produtos e variações** deixou de ser ação de dica com texto abaixo do campo e passou a ser `suffixAction` em modo ícone (`iconButton`, ícone `squares-2x2`, cor cinza, tooltip “Composição de produtos e variações”), encaixada dentro do select **Tipo** como o “+” do campo Categoria; a largura máxima do campo Tipo passou de 14rem para **16rem** para acomodar o ícone; visibilidade mantida apenas para **Produto com variações** e **Kit de produtos**, abrindo o mesmo modal de composição | `ProductsTest` permanece verde (165 testes/5647 asserções) validando ação visível apenas em variação/kit; Pint limpo; sem alteração de schema/CSS/Vite |
| D-155 | Rebalanceamento da Linha 2 do Produto: Tipo mais largo, Unidade e Vender no e-commerce compactos e à direita | Em 31/12/2026 (commit `630f621`), a pedido do usuário (print da Linha 2: “reajustar os tamanhos para deixar o Tipo um pouco mais largo, diminuir Unidade e Vender no e-commerce e mover um pouco mais para a direita”), a **Linha 2** foi rebalanceada em 12 colunas: **Tipo** passou de 2 para **3 colunas** (largura máxima de 16rem para **20rem**, cabendo “Produto com variações” em uma linha com o botão de composição), **Categoria** 2 colunas (16rem), **Subcategoria** 2 colunas (16rem), **Marca** 2 colunas (16rem), **Unidade** 1 coluna com largura máxima reduzida de 10rem para **6rem** e **Vender no e-commerce** passou de 3 para **2 colunas** (largura máxima de 18rem para **14rem**), deslocando Unidade e Vender no e-commerce mais à direita e fechando a linha nas 12 colunas | `ProductsTest` atualizado (max-width 20rem/14rem e ausência de 10rem); suíte **165 testes/5649 asserções**; Pint limpo; sem alteração de schema/CSS/Vite |
| D-156 | Padronização do espaçamento entre colunas e da grade do formulário de Produto | Em 31/12/2026 (commit `68614c7`), a pedido do usuário (“Melhore o espaçamento entre as colunas deixa em um padrão, tire print da tela e compare”), foi feita uma auditoria visual com Chrome headless/CDP em 1600 px (prints antes/depois em `Downloads/produto-antes.png` e `Downloads/produto-depois.png`). **Diagnóstico:** as Linhas 1 e 2 já tinham gutter uniforme de 12 px, mas a linha de Categoria/Marca quebrava o texto “Selecione uma opção” em duas linhas (selects de 195 px com botão +) e o bloco inferior estava irregular porque os spans somavam 6+4+4 e 3+3+3+3, gerando buracos de até 426 px e linhas desalinhadas (Fornecedor 6 colunas + Custo 4; Preço/Estoque mínimo em outra linha; etc.). **Correções:** (1) todos os selects com placeholder passaram a exibir **“Selecione”** (Categoria, Subcategoria, Marca, Fornecedor, Unidades), eliminando a quebra em duas linhas; (2) removida a ajuda da Subcategoria que aumentava a altura da Linha 2; (3) o bloco inferior foi reorganizado em linhas fechando exatamente 12 colunas com gutter padrão de 12 px: **Fornecedor 4 | Custo 4 | Preço de venda 4**, **Margem/markup 4 | Estoque mínimo 4 | Estoque atual 4**, **Controla lotes 6 | Controla números de série 6**, **Unidades 4 | Prateleira/Corredor 4 | Número 4**; mantidas as Linhas 1 e 2 (Código 1 | Nome 5 | Código de barras 2 | NCM 1 | CEST 1 | Ativo 1 | Data cadastro 1; Tipo 3 | Categoria 2 | Subcategoria 2 | Marca 2 | Unidade 1 | Vender no e-commerce 2) e a Descrição em largura total | Medição CDP após ajuste: todos os campos de todas as linhas com gutter de 12 px e larguras idênticas por span (92/195/299/402/609/1230 px), sem buracos; suíte **165 testes/5649 asserções**; Pint limpo; sem alteração de schema/CSS/Vite (apenas spans/labels/placeholders no ProductResource) |
| D-157 | Remoção das larguras máximas fixas do formulário de Produto — grade 12 colunas uniforme em telas largas | Em 31/12/2026 (commit `bae3298`), o usuário comparou o print de 1600 px com a tela em monitor largo e apontou que os espaçamentos voltaram a ficar irregulares. **Causa:** os `extraFieldWrapperAttributes(['style' => 'max-width: ...rem'])` (Tipo 20rem, Categoria/Subcategoria/Marca 16rem, Código de barras 18rem, Código 11rem, NCM/Data 8rem, CEST/Unidade 6rem, Vender no e-commerce 14rem) ficavam menores que as células da grade em viewports largos, criando vãos extras diferentes entre colunas mesmo com gutter de 12px. **Correção:** todos os `max-width` fixos foram removidos do `ProductResource`; a largura de cada campo agora é definida exclusivamente pelo seu `columnSpan` na grade de 12 colunas (Código 1 | Nome 5 | Código de barras 2 | NCM 1 | CEST 1 | Ativo 1 | Data cadastro 1; Tipo 3 | Categoria 2 | Subcategoria 2 | Marca 2 | Unidade 1 | Vender no e-commerce 2; Descrição 12; Fornecedor/Custo/Preço 4 cada; Margem/Estoque mínimo/Estoque atual 4 cada; Controla lotes/Controla números de série 6 cada; Unidades/Prateleira/Número 4 cada), preenchendo 100% da célula com gutter uniforme de 12px em 1600 px e 1920 px (validado com prints Chrome/CDP em `Downloads/produto-final-1600.png` e `Downloads/produto-final-1920.png`, comparados com `Downloads/produto-antes.png`) | `ProductsTest` limpo das asserções de max-width (grade estrutural); suíte **165 testes/5638 asserções**; Pint limpo; sem alteração de schema/CSS/Vite |
| D-158 | Unidade transformada em select cadastrável de unidades de medida | Em 31/12/2026 (commit `38397b8`), a pedido do usuário (“Na Unidade deixe como os outros campos Marca/Subcategoria/Categoria para que possa cadastrar as unidades de medida”), o campo **Unidade** deixou de ser `TextInput` com `datalist` e passou a ser um `Select` (pesquisável, não nativo, placeholder “Selecione”) com o mesmo padrão de Categoria/Marca: lista as unidades cadastradas da empresa e o botão **+** abre o modal de criação rápida “Unidade de medida” (máx. 10 caracteres, normalizado em minúsculas e exibido em maiúsculas nas opções; duplicidades reutilizam o registro existente). **Banco (migration `000077`):** nova tabela `product_units` (UUID, empresa, `name` 10, `is_active`, timestamps, soft delete; único por empresa+nome), com backfill das unidades já usadas em `products.unit` e semeadura das unidades padrão `un, kg, g, l, ml, cx, pc, m, m², m³, dz, par` para as empresas existentes; o hook `Company::created` também cria essas unidades para novas empresas (`ProductUnit::ensureDefaults`). Novo model `ProductUnit` (Auditable, BelongsToCompany, HasUuids, SoftDeletes) com `normalizeName`, `ensureDefaults`, `optionsForCompany`; relação `Company::productUnits()`. O produto continua armazenando a sigla em `products.unit` (compatível com estoque, vendas e OS) | Migration `000077` aplicada no dev DB (12 unidades padrão criadas; unidades existentes preservadas); `ProductsTest` com novo teste (unidades padrão criadas, criação rápida `CX` normalizada para `cx`, duplicidade reaproveitada e produto salvo com unidade `cx`); suíte **166 testes/5662 asserções**; Pint limpo; sem alteração de CSS/Vite |
| D-159 | Centralização do toggle Ativo na célula e ajuste do select de Unidade | Em 31/12/2026 (commits `97a3158` e `ec0022b`), a pedido do usuário (“Centralize melhor o botão Ativo entre CEST e Data cadastro”), o campo **Ativo** recebeu `extraFieldWrapperAttributes` com `display: grid; height: 100%; place-content: center; justify-items: center`, centralizando o conjunto toggle + rótulo horizontal e verticalmente na célula da grade entre CEST e Data cadastro; medição Chrome/CDP em 1920 px confirmou centro do campo (1681,7 px) idêntico ao centro da célula e alinhamento vertical com CEST/Data cadastro (204,2 px), com print em `Downloads/produto-ativo-centralizado.png`. Na mesma revisão visual, o select customizado de **Unidade** em 1 coluna quebrava o rótulo “UN” em duas linhas por causa dos ícones de limpar/chevron/“+”; o campo passou a usar `Select::native()` (mantendo as opções em maiúsculas, o placeholder “Selecione” e o botão **+** de criação rápida), exibindo “UN” em linha única ao lado do “+”; comportamento funcional coberto por `ProductsTest` | Suíte **166 testes/5662 asserções**; Pint limpo; print final validado em 1920 px; sem alteração de schema/CSS/Vite |
| D-160 | Select de Unidade estilizado sem botão de limpar (substitui o select nativo) | Em 31/12/2026 (commit `17c97db`), o usuário apontou que o dropdown do select nativo de **Unidade** exibia uma borda preta do sistema operacional (“Melhora essa borda preta não dá uma aparência muito boa”). O campo voltou a usar o **Select estilizado do Filament** (`->searchable()->native(false)`), com dropdown no padrão visual ACOSped como Categoria/Marca, mas com `->selectablePlaceholder(false)` — como Unidade tem padrão `un` e é obrigatória, isso remove o botão de limpar (×) da coluna estreita e libera espaço para o rótulo “UN” ficar em linha única, mantendo o botão **+** de criação rápida e a busca no dropdown | Print em `Downloads/produto-unidade-custom.png` (fechado) e `Downloads/produto-unidade-dropdown.png` (aberto, sem borda preta); `ProductsTest` cobre unidades padrão, criação rápida e produto com unidade; suíte **166 testes/5662 asserções**; Pint limpo; sem alteração de schema/CSS/Vite |
| D-161 | Foco unificado nos campos do formulário (fim do outline preto) e ajuste do rótulo da Unidade em 1600px | Em 31/12/2026 (commit `d1d98b7`), o usuário apontou que o **Código de barras** não seguia o padrão de Categoria/Subcategoria (“Verifica todos os campos o código de barras também não está no mesmo padrão da categoria/subcategoria”). **Causa:** a regra global `.fi-body .fi-main :focus-visible, .fi-body .fi-modal :focus-visible` aplicava `outline: 2px solid var(--acos-focus-light)` (zinc-950/preto) a qualquer elemento focado; inputs de texto (Código de barras, Código, Nome, NCM, CEST, Descrição etc.) sempre casam `:focus-visible` ao clicar, exibindo um contorno preto quadrado dentro do wrapper arredondado, enquanto os selects customizados (botões) não exibiam esse outline no clique. **Correção (theme.css):** dentro de `.fi-input-wrp`, o outline global foi anulado para `.fi-input`, `.fi-textarea` e `.fi-select-input-btn` em `:focus-visible` (main e modal), passando a valer apenas o anel arredondado de foco do wrapper (`.fi-input-wrp:focus-within`, 2px zinc-300) — visual único para inputs, textarea e selects. Na mesma revisão, a **Unidade** em viewport de 1600px ainda quebrava “UN” em duas linhas na coluna de 91,5px; o campo recebeu a classe `acos-unit-field` (`extraFieldWrapperAttributes`) e regras CSS específicas (sufixo “+” com padding 4px e ícone 24px, padding do select 8px/24px e label `white-space: nowrap`), mantendo “UN” em linha única com o botão “+” em 1600px e 1920px | Assets Vite (`public/build`, não versionado) reconstruídos via `node:24-alpine` (`npm run build`); print com foco real no Código de barras em `Downloads/produto-foco-campos-1600.png`; suíte **166 testes/5662 asserções**; Pint limpo; sem alteração de schema ou de testes |
| D-162 | Restauração dos botões “Nova unidade” e “Entrada em lote” no Controle de unidades | Em 31/12/2026 (commit `7a7b2e9`), o usuário perguntou “Cadê o botão adicionar?” ao ver a tela de edição do produto. **Causa:** a tabela do `ProductUnitsRelationManager` usa `->header(fn () => view('filament.resources.products.units-summary', ...))` para os cards de resumo; no Filament 5, o `header()` customizado substitui todo o bloco de cabeçalho da tabela e, com isso, os `headerActions` (Nova unidade e Entrada em lote) deixam de ser renderizados. O teste antigo (`assertSeeText('Nova unidade')`/`assertSeeText('Entrada em lote')`) passava por falso positivo porque o texto aparecia na descrição do empty state. **Correção:** os dois `Action` foram movidos de `->headerActions([...])` para `->toolbarActions([...])`, aparecendo à esquerda da barra de ferramentas da tabela (com busca/filtros à direita), mantendo modais, permissões (`canManageUnits`) e ações. O teste foi reforçado com `assertTableActionVisible('createUnit')`, `assertTableActionVisible('bulkEntry')` e `assertSeeTextInOrder(['Nova unidade', 'Entrada em lote', 'Nenhuma unidade cadastrada'])`, garantindo que os botões são renderizados antes do empty state | Print em `Downloads/produto-controle-unidades-botoes.png` mostrando “+ Nova unidade” e “Entrada em lote”; suíte **166 testes/5665 asserções**; Pint limpo; sem alteração de schema/CSS/Vite |
| D-163 | Controle de unidades em modal flutuante aberto pelo formulário do Produto | Em 02/01/2027 (commit `dbaa51b`), após o usuário aprovar o mockup (“Perfeito era isso mesmo que queria… fica mais moderno fica um modal flutuante acertou em cheio”) e pedir “Remova o texto e deixe o botão de gerenciar unidade mais perto”, o **Controle de unidades** deixou de ser um RelationManager inline abaixo do formulário e passou a abrir em um **modal flutuante** de 1360 × 840 px sobre o cadastro do produto. **Formulário:** o toggle **Controla números de série** ficou `->live()`, perdeu o texto de ajuda “Ative e salve para gerenciar o Controle de unidades abaixo.” e ganhou, via `->afterLabel([Action::make('manageUnits')…])`, o botão contornado **Gerenciar unidades** com ícone de QR e contador (pseudo-elemento `::after` com `data-count` e `aria-label` “Gerenciar unidades (N)”); o CSS (`acos-manage-units-btn`) mantém o botão imediatamente ao lado do rótulo (12 px), com o badge interno alinhado, e o botão só aparece com o toggle ligado. **Modal:** a Action `manageUnits` usa `modalHeading('Controle de unidades')`, descrição com nome + código do produto, ícone de QR, `modalWidth(Width::SevenExtraLarge)` + classe `acos-units-modal`, rodapé com **Concluir** e conteúdo `units-modal.blade.php`, que monta o `ProductUnitsRelationManager` via Livewire aninhado (cards de resumo, toolbar com Nova unidade/Entrada em lote, busca/filtros e tabela completa com Ficha/Editar; ações e modais internos empilham normalmente). O `EditProduct` não lista mais o RelationManager inline (removeu `getRelationManagers()`), mantendo o formulário intacto ao abrir/fechar o modal. **Criação:** sem produto salvo, o modal mostra o estado “Salve o produto para controlar as unidades” com o botão **Salvar produto e gerenciar unidades**; `CreateProduct::createAndOpenUnits()` valida, cria o produto e redireciona para a edição com `?action=manageUnits&actionContext[schemaComponent]=form.manages_serials`, abrindo o modal automaticamente; em erro de validação o modal é desmontado e os erros aparecem no formulário. O contador é recalculado ao fechar o modal | CSS novo em `resources/css/filament/admin/theme.css` (`acos-manage-units-btn`, `acos-units-modal*`, `acos-units-prompt*`) e assets Vite reconstruídos via `node:24-alpine`; prints `Downloads/produto-unidades-formulario-final.png` (botão ao lado do toggle), `Downloads/produto-unidades-modal-final.png` (modal sobre o cadastro) e `Downloads/produto-unidades-criacao-modal.png` (prompt de criação); `ProductsTest` com 14 testes (novos: abrir modal via Action na edição e salvar/abrir na criação); suíte **168 testes/5689 asserções**; Pint limpo; sem alteração de schema |











































---

## 3. Visão, público e princípios

### 3.1 Visão

Construir um ERP próprio para a ACOtech, inicialmente para uso interno e posteriormente para pequenas e médias empresas. Tratar o produto como solução de longo prazo, modular, multiempresa, multifilial e preparada para expansão.

### 3.2 Fluxo de trabalho

```text
pesquisa → arquitetura → documentação → planejamento → modelagem
→ protótipos → desenvolvimento → testes → implantação
```

### 3.3 Princípios

- Segurança e privacidade são requisitos transversais.
- Toda decisão arquitetural relevante deve ser registrada em ADR com contexto, alternativas, decisão, justificativa, consequências e status.
- A documentação deve evoluir junto ao código, com histórico de versões.
- Antes de executar comandos, explicar finalidade, resultado esperado e alterações.
- Depois de cada etapa, atualizar a documentação.
- Não iniciar módulos avançados antes de validar a fundação.
- Nenhuma fase é concluída apenas por ter sido discutida.

---

## 4. Escopo funcional

### 4.1 Versão inicial — foco e prioridades

Prioridades da primeira versão:

1. ordens de serviço;
2. chamados técnicos;
3. financeiro;
4. cadastros essenciais;
5. relatórios simples;
6. segurança desde a primeira migration;
7. publicação controlada desde a fundação;
8. backup, restauração, logs, health check e rollback desde a primeira entrega.

### 4.2 Fundação, autenticação e usuários

- login;
- logout;
- alteração de senha;
- recuperação de senha preparada, dependente de e-mail configurado;
- cadastro de usuários apenas por administrador;
- desativação de usuário;
- sem cadastro público;
- seleção de empresa ativa;
- primeiro administrador criado por seeder, usando variáveis de ambiente ou valores locais destinados apenas ao desenvolvimento, sem senha fixa versionada;
- perfis iniciais por empresa:
  - `admin`;
  - `gestor`;
  - `financeiro`;
  - `tecnico`;
  - `leitura`.

### 4.3 Empresas e vínculos

Mesmo que inicialmente exista apenas a ACOtech, o banco deve nascer preparado para poucas empresas.

Campos de `companies`:

- razão social;
- nome fantasia;
- CPF/CNPJ;
- inscrição estadual;
- telefone;
- e-mail;
- endereço;
- logo;
- status;
- usuários vinculados;
- papel do usuário em cada empresa.

Tabelas-base:

- `companies`;
- `company_user` (pivot com papel/perfil por empresa — Q-25);
- `company_id` em `users` deixa de ser a única forma de vínculo; o acesso é resolvido pelo pivot.

Todas as tabelas de negócio devem possuir `company_id`.

**Filial:** a visão original exige multifilial. A decisão sobre incluir `branches` já na fundação (Q-03) ainda está pendente; nenhum módulo pode impedir a inclusão futura de filial.

### 4.4 Cadastros essenciais

- `customers` (clientes);
- `suppliers` (fornecedores);
- `products` (produtos);
- `services` (serviços);
- `equipment` (equipamentos dos clientes);
- `payment_methods` (meios de pagamento);
- `financial_accounts` (contas bancárias/caixas);
- `chart_of_accounts` (plano de contas);
- `users` (usuários).

**Produtos na primeira versão:** catálogo para utilização nas ordens de serviço. Controle completo de estoque, inventário, compras e movimentações fica fora da primeira entrega, salvo decisão posterior.

### 4.5 Plano de contas

Estrutura hierárquica com autorrelacionamento, adotando o **Modelo B**: o plano completo é cadastrado por empresa (1 Ativo, 2 Passivo, 3 Patrimônio Líquido, 4 Receitas, 5 Custos e 6 Despesas), mas a operação de contas a pagar/receber usa apenas contas de resultado (Receita em contas a receber; Dedução, Custo ou Despesa em contas a pagar).

- `id` (UUID);
- `company_id` (FK);
- `parent_id` (self FK, opcional);
- `code` (numérico hierárquico em 4 níveis com largura fixa, ex.: `4.01.01.001`);
- `name`;
- `type`: `asset` (Ativo), `liability` (Passivo), `equity` (Patrimônio líquido), `income` (Receita), `deduction` (Dedução), `cost` (Custo) ou `expense` (Despesa);
- `allows_posting` (contas sintéticas `false`; analíticas/lançáveis `true`);
- `is_active`.

O plano padrão (`DefaultChartOfAccounts`) contém 330 contas (sintéticas + analíticas) e é criado automaticamente para cada nova empresa via listener `Company::created` e para empresas existentes sem contas ativas pela migration `2026_12_28_000031`. Empresas com contas ativas próprias são preservadas. O plano cobre todos os regimes tributários (Simples Nacional/DAS, MEI/DAS-MEI, Lucro Presumido e Lucro Real com ISS, ICMS, PIS/Cofins, IBS, CBS, IRPJ/CSLL e créditos tributários), revenda de software de terceiros, mão de obra técnica CLT e PJ, receitas recorrentes/locação preparadas para uso futuro e contas de ativo/passivo/PL prontas para o futuro módulo contábil.

Exemplo de hierarquia:

```text
4 RECEITAS
└── 4.01 RECEITA OPERACIONAL BRUTA
    ├── 4.01.05 REVENDA DE SOFTWARE DE TERCEIROS
    │   └── 4.01.05.001 Revenda de licenças de software (perpétuas)
    └── 4.02 DEDUÇÕES DA RECEITA BRUTA
        └── 4.02.08 DAS – SIMPLES NACIONAL / MEI
            ├── 4.02.08.001 DAS – Simples Nacional
            └── 4.02.08.002 DAS – MEI (SIMEI)
```

### 4.6 Financeiro

Usar um motor financeiro central para contas a pagar e a receber.

#### 4.6.1 Tabela `financial_entries`

Campos principais (nomes em inglês; valores monetários em centavos com sufixo `_cents`):

- `id` (UUID);
- `company_id` (FK);
- `type`: `payable` (pagar) ou `receivable` (receber);
- `chart_of_account_id` (FK);
- `customer_id`, quando for recebimento;
- `supplier_id`, quando for pagamento;
- `service_order_id`, opcional;
- `description`;
- `document_number`;
- `issue_date`;
- `competence_date`;
- `due_date`;
- `original_amount_cents`;
- `discount_cents`;
- `interest_cents`;
- `penalty_cents`;
- `settled_amount_cents`;
- `status`;
- `entry_type`: `one_time` (eventual), `recurring` (recorrente) ou `installment` (parcelado);
- `group_uuid`;
- `installment_number`;
- `total_installments`;
- `notes`;
- `created_by`;
- `updated_by`;
- timestamps;
- soft delete, quando aplicável.

#### 4.6.2 Tabela `financial_settlements`

Permite pagamento ou recebimento parcial:

- `id` (UUID);
- `company_id` (FK);
- `financial_entry_id` (FK);
- `settlement_date`;
- `amount_cents`;
- `payment_method_id` (FK);
- `financial_account_id` (FK);
- `interest_cents`;
- `penalty_cents`;
- `discount_cents`;
- `notes`;
- `created_by`.

#### 4.6.3 Regras do financeiro

- lançamento eventual gera um registro;
- recorrência gera registros mensais com `grupo_uuid`;
- parcelamento gera parcelas dentro de uma transação;
- cálculo de vencimento deve tratar corretamente meses com menos dias;
- permitir baixa parcial;
- impedir baixa acima do saldo sem confirmação/regra explícita;
- lançamentos baixados não podem ser apagados;
- cancelamentos devem preservar histórico;
- uma ordem de serviço concluída poderá gerar conta a receber mediante ação e confirmação do usuário;
- operações financeiras críticas devem usar `DB::transaction()`;
- relatórios por período, status, cliente, fornecedor, plano de contas e empresa;
- valores monetários sempre em centavos (`bigInteger` com sufixo `_cents`), nunca `float` (Q-26);
- timestamps em UTC (`timestamptz`), exibição em `America/Sao_Paulo`; `date` para vencimentos e competências;
- status possíveis do lançamento ainda serão definidos na modelagem.

### 4.7 Chamados

O chamado deve ser separado da ordem de serviço e poder ser convertido em OS.

Campos:

- número sequencial por empresa;
- cliente;
- contato;
- equipamento opcional;
- título;
- descrição;
- prioridade;
- origem;
- técnico responsável;
- status;
- data de abertura;
- prazo;
- anexos;
- histórico;
- conversão do chamado em ordem de serviço.

Status sugeridos:

- `aberto`;
- `triagem`;
- `aguardando_cliente`;
- `agendado`;
- `convertido_em_os`;
- `concluido`;
- `cancelado`.

### 4.8 Ordens de serviço

Campos essenciais:

- número sequencial por empresa;
- cliente;
- chamado de origem opcional;
- equipamento;
- técnico responsável;
- prioridade;
- defeito relatado;
- diagnóstico;
- solução aplicada;
- observações internas;
- observações para o cliente;
- data de abertura;
- data de início;
- previsão;
- data de conclusão;
- status;
- valor de produtos;
- valor de serviços;
- desconto;
- total;
- situação financeira;
- anexos;
- histórico de alterações.

Itens da ordem:

- tipo: produto ou serviço;
- item relacionado opcional;
- descrição copiada no momento do lançamento;
- quantidade;
- valor unitário;
- custo opcional;
- subtotal.

Status sugeridos:

- `rascunho`;
- `aberta`;
- `em_andamento`;
- `aguardando_cliente`;
- `aguardando_peca`;
- `concluida`;
- `entregue`;
- `cancelada`.

Regras:

- numeração sequencial por empresa, com definição pendente sobre reinício por ano ou sequência contínua;
- geração de conta a receber ao concluir deve ocorrer somente após confirmação do usuário;
- anexos e histórico devem ser preservados;
- alterações de status e geração financeira devem ser auditadas;
- impressão/PDF fica para momento posterior, salvo decisão contrária.

### 4.9 Relatórios e dashboard

- contas a pagar por período;
- contas a receber por período;
- vencidas;
- fluxo previsto;
- receitas e despesas por plano de contas;
- ordens de serviço por status;
- ordens de serviço por técnico;
- faturamento originado por ordens de serviço;
- clientes com mais ordens;
- painel inicial com indicadores essenciais;
- filtros por empresa e período;
- exportações e paginação/limites para evitar consultas excessivas.

### 4.10 Fora do escopo da primeira versão — evolução futura

> **Nota (Q-30):** o módulo `Estoque` já existe no servidor e será **mantido** como base oficial (armazéns, produtos, lotes, séries, movimentações, exportação Toledo e testes). A lista abaixo refere-se à expansão completa de estoque e aos verticais que ainda não existem.

- expansão de estoque e operações comerciais completas (inventário, compras, transferências etc.);
- lote, validade, número de série, conversão de unidades, produtos pesáveis e carga para balanças (o que já está implementado no módulo Estoque permanece);
- açougues e casas de carnes: desossa por carcaça, caixaria, rendimento e rastreabilidade;
- minimercados e padarias;
- restaurantes: mesas, comandas, pedidos mobile, cardápio digital, impressão por setor, delivery;
- PDV web e local;
- sincronização offline do PDV;
- integração fiscal NF-e/NFC-e conforme requisitos aplicáveis;
- pagamentos integrados;
- dashboards de vendas em tempo real;
- eventos: controle de fichas;
- integrações externas e aplicativos futuros;
- aplicativo móvel;
- expansão SaaS e operação comercial multi-cliente.

---

## 5. Arquitetura e stack

### 5.1 Stack oficial

| Componente | Definição |
|---|---|
| Framework | Laravel 13 |
| PHP | Manter a versão instalada e validada; não atualizar, rebaixar ou reinstalar sem autorização |
| Banco oficial | PostgreSQL |
| Extensão PHP | `pdo_pgsql` obrigatória |
| Interface | **Filament 5 + Livewire 4 + Alpine.js + Tailwind CSS** (painel administrativo) |
| Build | Vite |
| Autenticação | Sessão nativa do Laravel, login pelo painel Filament; sem cadastro público |
| Testes | Pest ou PHPUnit, conforme padrão do instalador |
| Versionamento | Git desde o primeiro commit, repositório privado |
| Idioma | Português do Brasil |
| Moeda | BRL |
| Fuso horário | `America/Sao_Paulo` |
| Locale | `pt_BR` |
| Ambiente de desenvolvimento | Fedora Aurora + **Docker Compose do projeto** (PHP 8.4) — Q-29 resolvida |
| Produção | VPS Linux com Nginx, PHP-FPM, PostgreSQL, Redis, workers e backup |

**Versões registradas nos documentos de origem, sujeitas a confirmação:** PHP 8.5.8, Composer 2.10.2, Node.js 26.5.1 e npm 11.17.0 dentro do `dev-box`.

> Todo comando `php`, `composer`, `artisan`, `node` e `npm` deve ser executado dentro do `dev-box`, após confirmação do ambiente real.

> **Aviso de revisão (24/12/2026):** o diagnóstico da Fase 0 (seção 14) e a pesquisa de interface (seção 14.12) identificaram divergências entre esta tabela e o ambiente real. Nome (Q-01), nomenclatura (Q-28), interface (Q-24), multiempresa (Q-25), valores em centavos (Q-26), UUID (Q-27), Docker Compose (Q-29), manutenção do Estoque (Q-30) e PostgreSQL 15 na Fase 1 (Q-31) já foram resolvidos. Permanecem pendentes apenas Q-32 (URL do Git remoto) e as decisões de negócio da seção 11.4.

### 5.2 Regras de ambiente

Não atualizar, rebaixar, substituir ou reinstalar sem autorização explícita:

- PHP;
- Composer;
- Node.js;
- npm;
- Fedora Aurora;
- Distrobox;
- PostgreSQL.

Não usar `sudo` e não instalar pacotes no sistema sem autorização expressa. Antes de instalar qualquer dependência, verificar compatibilidade com as versões atuais.

### 5.3 Estilo arquitetural

Aplicação monolítica modular, apropriada para desenvolvimento local e implantação imediata em produção:

```text
projeto/
├── app/
│   ├── Actions/
│   │   ├── Financeiro/
│   │   └── OrdemServico/
│   ├── Enums/
│   ├── Http/
│   │   ├── Controllers/
│   │   ├── Middleware/
│   │   └── Requests/
│   ├── Filament/
│   │   └── Resources/
│   ├── Livewire/
│   │   └── (telas sob medida)
│   ├── Models/
│   ├── Policies/
│   ├── Services/
│   └── Support/
├── database/
│   ├── factories/
│   ├── migrations/
│   └── seeders/
├── docs/
├── resources/
│   ├── css/
│   ├── js/
│   └── views/
├── routes/
│   ├── web.php
│   └── console.php
├── storage/
├── tests/
│   ├── Feature/
│   └── Unit/
├── .env.example
├── composer.json
└── package.json
```

### 5.4 Princípios de implementação

- controllers, recursos Filament e componentes Livewire pequenos;
- regras de negócio em Actions ou Services;
- validação em Form Requests ou validação de formulários do Filament/Livewire;
- autorização em Policies e Gates;
- consultas sempre respeitam a empresa ativa;
- operações financeiras importantes usam transação;
- valores monetários em centavos (`bigInteger`, sufixo `_cents`), nunca `float`;
- não apagar movimentações financeiras definitivamente;
- migrations pequenas, reversíveis e organizadas;
- não criar abstrações sem necessidade real;
- preferir recursos nativos do Laravel;
- evitar pacote para algo que o Laravel já resolve bem;
- não duplicar regra entre criar e editar;
- não usar valores mágicos; usar Enums quando adequado;
- não usar SQL concatenado;
- não usar `dd()` ou `dump()` no código final;
- não deixar `TODO` sem registrar no roadmap.

### 5.5 Autenticação e API

Como a primeira versão será uma aplicação web de mesma origem, não será criado JWT artesanal. Será usada autenticação por sessão do Laravel, proteção CSRF e cookies seguros.

Se o projeto tiver aplicativo móvel, integração externa ou frontend separado no futuro, será criada uma API versionada com Laravel Sanctum, com tokens de escopo, expiração, revogação, idempotência e rate limiting.

### 5.6 Multiempresa e isolamento

- banco único com isolamento lógico bem testado;
- `company_id` obrigatório em todas as tabelas de domínio;
- pivot `company_user` com papel/perfil do usuário por empresa (Q-25);
- empresa ativa na sessão;
- isolamento entre clientes é obrigatório;
- não confiar no `company_id` informado pelo navegador;
- validar vínculo do usuário, empresa, filial e autorização no servidor;
- route model binding somente com escopo seguro por empresa;
- esconder botões na interface não substitui autorização no backend;
- testar explicitamente acesso indevido entre empresas;
- avaliar Row Level Security (RLS) como defesa adicional, sem substituir autorização da aplicação e testes.

### 5.7 Arquitetura evolutiva — PDV híbrido e sincronização

Preparar a arquitetura agora; implementar em fase posterior.

- PDV web acessará o ERP por navegador/PWA.
- PDV local deverá vender sem internet.
- Banco local proposto: SQLite.
- Sincronização automática quando a conexão retornar.
- Dashboards atualizados quando conectado.
- Sincronização por eventos de negócio, não replicação direta do PostgreSQL.
- Prever `event_id`, `terminal_id`, `device_id`, idempotência, retentativas, sincronização bidirecional, resolução de conflitos, monitoramento de filas e status online/offline.
- Agente local para impressoras, balanças e gavetas.
- Credencial exclusiva por terminal, vinculada a empresa/filial.
- Dados locais mínimos e proteção do banco local.
- Revogação de dispositivos perdidos ou roubados, efetiva na próxima comunicação com o servidor.
- Definir limites de autorização offline, regras fiscais de contingência, pagamentos e limites antes da implantação comercial.
- Atualizações assinadas e verificadas.

```text
ERP Laravel + PostgreSQL
          ↕ API de sincronização
PDV local + banco local + outbox
```

### 5.8 Integrações e serviços de apoio

- Redis e Laravel Queues conforme necessidade, sem complexidade prematura.
- Workers de fila e scheduler configurados quando existirem.
- API própria versionada quando houver integração externa.
- Integrações externas, aplicativos futuros e serviços de terceiros devem ter contrato, limites, tratamento de erro e credenciais fora do Git.
- Não adotar microsserviços prematuramente.

---

## 6. Modelo de dados e convenções

### 6.1 Convenções de nomes

- **Q-28 resolvida:** tabelas em inglês, `snake_case`, plural — convenção Laravel/mercado, ex.: `companies`, `customers`, `suppliers`, `products`, `service_orders`, `stock_movements` (as tabelas existentes já seguem esse padrão);
- tabelas internas do Laravel permanecem no padrão do framework, como `users`, `sessions` e `jobs`;
- chave primária `id` (UUID em todas as tabelas — Q-27);
- chave estrangeira `<singular>_id`, ex.: `company_id`, `product_id`, `service_order_id`;
- tabela pivot em ordem alfabética no singular, ex.: `company_user`;
- booleanos com prefixo `is_` ou `has_` quando fizer sentido, ex.: `is_active`, `manages_batches` (avaliar padronização);
- timestamps `created_at`, `updated_at`, `deleted_at`; valores em centavos com sufixo `_cents` (Q-26);
- classes PHP em PascalCase;
- colunas em `snake_case`;
- textos da interface e mensagens de validação em português do Brasil.
- Os exemplos de nomes em português nas seções 4 e 6.3 deste documento são conceituais e devem ser traduzidos para o padrão inglês ao criar cada migration.

### 6.2 Diretrizes PostgreSQL

- verificar a versão instalada em vez de pressupor;
- usar somente versão oficialmente suportada em produção;
- preferir PostgreSQL 18 ou 17 para instalação nova, se disponíveis e suportados;
- evitar PostgreSQL 14 em produção nova por proximidade do fim do suporte;
- não usar o superusuário `postgres` na aplicação;
- criar bancos separados por ambiente, provisoriamente `acos_local` e `acos_production`;
- criar usuários separados por ambiente;
- confirmar `pdo_pgsql`;
- usar `bigInteger` em centavos (sufixo `_cents`) para valores monetários, nunca `float` (Q-26);
- usar `date` para vencimentos e competências;
- armazenar timestamps de auditoria em UTC (`timestamptz`), exibindo em `America/Sao_Paulo`;
- usar UUID como chave primária em todas as tabelas (Q-27) e também em grupos de parcelamento (`grupo_uuid`) e identificadores externos/PDV;
- usar `jsonb` somente para dados flexíveis, nunca para substituir relações centrais;
- criar foreign keys, uniques e índices compostos considerando `company_id`;
- normalizar e-mail e documentos no backend;
- usar conexão SSL quando o banco de produção for remoto;
- criar backup com `pg_dump` antes de migrations de risco;
- validar periodicamente a restauração;
- proteção contra mass assignment com `$fillable` ou `$guarded` definido conscientemente;
- não concatenar SQL manual com entrada do usuário;
- migrations e seeders; não criar um `banco.sql` monolítico.

### 6.3 Tabelas iniciais previstas

| Tabela | Papel |
|---|---|
| `companies` | Empresas atendidas |
| `company_user` | Vínculo usuário-empresa e papel por empresa (pivot) |
| `users`, `sessions`, `jobs` | Tabelas nativas do Laravel |
| `customers` | Cadastro de clientes |
| `suppliers` | Cadastro de fornecedores |
| `products` | Catálogo de produtos na v1 |
| `services` | Catálogo de serviços |
| `equipment` | Equipamentos dos clientes (nome incontável em inglês) |
| `payment_methods` | Meios de pagamento |
| `financial_accounts` | Contas bancárias/caixas |
| `chart_of_accounts` | Plano de contas hierárquico |
| `financial_entries` | Contas a pagar e receber |
| `financial_settlements` | Baixas parciais e totais |
| `acquirers` | Catálogo global de adquirentes de cartão (logo, Ativo/Inativo) |
| `card_reconciliations` | Lançamentos de cartões e conciliação de recebíveis |
| `card_brands` | Catálogo global de bandeiras de cartão (código, nome, Ativo/Inativo) |
| `acquirer_card_brand` | Vínculo N:N entre adquirentes configurados e bandeiras aceitas |
| `tickets` | Chamados técnicos |
| `service_orders` | Ordens de serviço |
| `service_order_items` | Itens de produto/serviço da OS |
| `branches` | **A confirmar na Fase 0** se entra na fundação (Q-03) |
| Tabelas de auditoria, anexos e histórico | A definir na modelagem, conforme necessidade |

### 6.4 Regras gerais de dados

- todas as tabelas de domínio devem ter `company_id`;
- criar índices para filtros por empresa, status, vencimento, cliente, fornecedor e número;
- operações de parcelamento, recorrência, baixa e geração financeira pela OS devem ocorrer em transação;
- não apagar movimentações financeiras definitivamente;
- soft delete/cancelamento somente quando fizer sentido, preservando histórico;
- anexos devem ter metadados e armazenamento privado quando necessário;
- histórico de alterações e auditoria devem registrar valores relevantes.

---

## 7. Segurança, privacidade e continuidade

### 7.1 Referências e princípios

**Security by Design e Security by Default.** Segurança não é um módulo: é propriedade de todos os módulos.

Referências:

- OWASP ASVS;
- NIST SSDF;
- LGPD;
- documentação oficial do Laravel.

Nível-alvo ASVS, RPO e RTO ainda precisam ser definidos na Fase 0.

### 7.2 Autenticação e autorização

- usar o login nativo do Filament/Laravel;
- desabilitar registro público;
- regenerar sessão após login;
- invalidar sessão no logout;
- aplicar rate limit no login;
- senha armazenada pelo `Hash` do Laravel;
- não criar autenticação manual nem JWT artesanal;
- toda rota interna usa middleware `auth`;
- acesso por perfil usando Policies/Gates;
- validar empresa ativa;
- impedir acesso a registros de outra empresa mesmo conhecendo o ID;
- esconder botões na interface e bloquear também no backend;
- negar por padrão e aplicar menor privilégio;
- MFA para perfis sensíveis;
- passkeys como evolução futura;
- exemplos de permissões granulares: `products.change_price`, `sales.cancel`, `financial.approve`, `reports.export`.

### 7.3 Operações críticas e auditoria

- operações críticas exigem motivo obrigatório, reautenticação e segunda aprovação conforme risco;
- estornos e ajustes devem ser rastreáveis, em vez de exclusão de históricos;
- auditoria protegida contra alteração;
- registrar usuário, empresa, filial, ação, entidade, data, dispositivo, correlação e mudanças relevantes;
- não registrar senhas, tokens, chaves, cartões ou dados pessoais desnecessários;
- registrar no mínimo:
  - login com sucesso e falhas relevantes;
  - criação, edição, cancelamento e baixa financeira;
  - mudanças de status da ordem de serviço;
  - geração de conta a receber por uma OS;
  - alteração de permissões;
  - empresa, usuário, data, IP e valores anteriores/novos quando necessário.

### 7.4 Entrada, saída e arquivos

- Form Requests ou validação Livewire;
- tamanho máximo em todos os textos;
- CPF/CNPJ normalizado no backend;
- e-mail em minúsculas;
- nomes padronizados no backend;
- validar entradas e usar consultas parametrizadas;
- proteção CSRF/XSS;
- Blade escapa saída por padrão;
- HTML livre somente com sanitização explícita;
- mensagens amigáveis sem revelar stack trace;
- uploads com allowlist de extensões e MIME, limite de tamanho, nome aleatório e armazenamento privado;
- download autorizado por controller;
- nunca executar arquivo enviado;
- não confiar no nome original.

### 7.5 API, PDV e dispositivos

- tokens com escopo, expiração e revogação;
- identificação de dispositivo;
- rate limiting por rota;
- versionamento, idempotência e proteção contra repetição;
- credencial exclusiva por terminal, vinculada a empresa/filial;
- dados locais mínimos e proteção do banco local;
- revogação de dispositivos perdidos ou roubados;
- limites de autorização offline a definir;
- atualizações assinadas e verificadas;
- monitoramento de sincronização e falhas.

### 7.6 Infraestrutura e desenvolvimento seguro

- Linux atualizado, firewall, SSH por chave;
- bloquear login direto de root quando houver acesso alternativo validado;
- PostgreSQL e Redis em rede privada;
- permissões mínimas;
- TLS;
- monitoramento;
- revisão de código, testes automatizados, análise estática, verificação de dependências, detecção de segredos, branches protegidas e pipeline de implantação;
- IA: não enviar arquivos `.env`, credenciais, certificados, dumps reais ou dados pessoais de clientes;
- revisar e testar código gerado por IA;
- antes de releases, verificar vulnerabilidades, configuração, autorização, backup e restauração; testes independentes periódicos conforme risco.

### 7.7 LGPD, backups e continuidade

- mapear dados, finalidade, base legal, retenção, compartilhamento, acesso, correção, exportação e eliminação quando permitida;
- definir responsabilidades de controlador e operador nos contratos;
- backups automatizados, criptografados, externos;
- retenção diária/semanal/mensal proposta, a definir;
- alertas de falha;
- testes reais de restauração;
- definir RPO e RTO;
- resposta a incidentes: detectar, confirmar, conter, preservar evidências, corrigir, recuperar, comunicar quando aplicável e revisar;
- regras específicas:
  - financeiro: aprovações e histórico;
  - estoque: ajustes rastreáveis;
  - restaurante: cancelamentos e descontos auditados;
  - séries: unicidade conforme regra de negócio;
  - desossa: rastreabilidade;
  - Help Desk: anexos protegidos e nenhuma senha em texto livre.

### 7.8 Requisitos de produção

- ambientes separados: desenvolvimento, homologação recomendada e produção;
- banco, usuário, senha, `APP_KEY` e demais segredos diferentes em cada ambiente;
- `APP_ENV=production`;
- `APP_DEBUG=false`;
- `APP_URL` com domínio HTTPS definitivo;
- HTTPS obrigatório e redirecionamento de HTTP para HTTPS;
- cookies `Secure`, `HttpOnly` e `SameSite` adequado;
- `SESSION_SECURE_COOKIE=true` em produção;
- document root apontando exclusivamente para `public/`;
- nunca mover `index.php` para a raiz pública como improviso;
- permissões mínimas em `storage/` e `bootstrap/cache/`;
- impedir leitura pública de `.env`, logs, backups, código-fonte e anexos privados;
- usuário PostgreSQL exclusivo da aplicação, sem superusuário;
- conexão SSL com PostgreSQL quando o banco estiver fora do servidor da aplicação;
- backup antes de qualquer migration em produção;
- backup automático de PostgreSQL com `pg_dump` e backup separado dos anexos;
- testar restauração, não apenas a criação do backup;
- `composer install --no-dev --prefer-dist --optimize-autoloader`;
- build de frontend no CI/build ou localmente; produção não deve depender do servidor Vite;
- `php artisan migrate --force` somente após backup e validação;
- `php artisan storage:link` apenas quando houver arquivos públicos;
- `php artisan optimize` depois de configurar o `.env`;
- reiniciar workers de fila após cada release, quando existirem;
- configurar scheduler quando houver tarefas agendadas;
- usar `/up` ou endpoint equivalente para health check;
- manter logs, monitoramento de indisponibilidade e alertas de erro;
- documentar deploy, rollback e restauração;
- não publicar funcionalidades incompletas; usar autenticação, permissões e feature flags quando necessário.

---

## 8. Ambientes, hospedagem e operação

### 8.1 Ambientes

Manter pelo menos:

```text
desenvolvimento local
produção
```

Homologação é recomendada quando houver infraestrutura; se adotada, ter banco, credenciais e configuração próprios.

Cada ambiente terá:

- banco separado;
- usuário PostgreSQL separado;
- senhas diferentes;
- `APP_KEY` própria;
- `APP_URL` própria;
- armazenamento próprio;
- configuração de e-mail própria;
- logs próprios.

Nunca copiar `.env` de produção para repositório, documentação, conversa ou issue. Não copiar dados reais indiscriminadamente para desenvolvimento.

### 8.2 Hospedagem

PostgreSQL não exige VPS por si só. Hospedagem compartilhada com cPanel pode atender um MVP básico somente se oferecer versões e extensões compatíveis, PostgreSQL, acesso de implantação, agendamento, document root em `public/`, backup e requisitos de segurança.

Para clientes e sincronização do PDV, a direção recomendada é VPS Linux com Nginx, PHP-FPM, PostgreSQL, Redis e supervisão de workers. Evoluir para separação de aplicação, banco, cache e armazenamento quando necessário.

Antes de instalar dependências, descobrir a versão do PHP em produção. Se for menor que a local, mas ainda compatível com o Laravel, configurar `config.platform.php` no `composer.json` com a versão de produção.

### 8.3 Checklist da primeira publicação — Release 0

- domínio ou subdomínio definido;
- DNS apontado;
- certificado HTTPS ativo;
- document root em `public/`;
- PHP e extensões confirmados;
- PostgreSQL confirmado;
- usuário e banco exclusivos;
- acesso SSH ou processo de deploy documentado;
- Git remoto privado definido;
- `.env` de produção criado no servidor;
- `APP_KEY` criada uma única vez;
- `APP_DEBUG=false`;
- e-mail técnico para alertas definido;
- backup inicial executado;
- teste de restauração documentado;
- logs graváveis;
- `storage/` e `bootstrap/cache/` graváveis;
- scheduler configurado quando necessário;
- fila configurada quando necessária;
- health check testado.

A Release 0 deve conter infraestrutura, autenticação, autorização básica, página de saúde e processo de deploy. Os módulos serão liberados progressivamente, somente após testes e aprovação.

### 8.4 Fluxo de deploy de referência

```bash
git pull --ff-only
composer install --no-dev --prefer-dist --optimize-autoloader
npm ci
npm run build
php artisan down
pg_dump antes de migrations que alterem dados
php artisan migrate --force
php artisan storage:link
php artisan optimize
php artisan queue:restart
php artisan up
```

O fluxo deve ser adaptado ao ambiente. Não executar comandos inexistentes, desnecessários ou incompatíveis. Se o build for feito fora do servidor, não executar `npm ci` em produção.

### 8.5 Rollback

Toda release deve registrar:

- commit ou tag;
- migrations aplicadas;
- backup anterior;
- instruções de retorno do código;
- avaliação de reversibilidade das migrations;
- restauração do banco quando uma migration destrutiva não puder ser revertida com segurança.

Não usar `migrate:rollback` cegamente em produção. Primeiro verificar se a reversão preserva os dados.

### 8.6 Backup

Plano mínimo:

- backup diário do PostgreSQL;
- retenção definida;
- cópia fora do servidor principal;
- backup de anexos;
- criptografia quando o destino exigir;
- teste periódico de restauração;
- backup manual antes de migrations de risco.

A automação poderá usar `pg_dump`, snapshots da plataforma ou serviço gerenciado. A ferramenta concreta será definida após conhecer a infraestrutura.

---

## 9. Qualidade, documentação e forma de trabalho

### 9.1 Critérios de conclusão de cada bloco

Um bloco só termina quando:

- migrations sobem e descem sem erro;
- testes relacionados passam;
- `php artisan test` passa;
- `npm run build` passa;
- `php artisan optimize` é validado no ambiente de release;
- migrations de produção possuem plano de backup e rollback;
- o deploy foi validado em modo de manutenção ou release controlada;
- health check responde corretamente;
- backup e restauração foram testados quando o bloco altera dados críticos;
- não há segredo versionado;
- rotas possuem autenticação e autorização adequadas;
- consultas respeitam `company_id`;
- interface possui estados de carregamento, vazio e erro;
- validações estão no backend;
- documentação foi atualizada;
- resumo dos arquivos alterados é apresentado;
- o agente/desenvolvedor para e aguarda validação antes do próximo bloco.

### 9.2 Forma de trabalho por fase

1. analisar o estado atual;
2. explicar o plano curto;
3. listar comandos e arquivos;
4. executar alterações pequenas;
5. rodar formatador, testes e build;
6. corrigir falhas;
7. mostrar resumo;
8. preparar a release e o plano de rollback;
9. somente após aprovação explícita, implantar em produção;
10. validar health check, logs e funções essenciais após o deploy;
11. parar e aguardar aprovação para o próximo bloco.

Ao encontrar dúvida de negócio, não inventar. Perguntar antes de criar migration ou regra difícil de desfazer.

### 9.3 Regras para uso de IA

- não gerar o sistema inteiro de uma só vez;
- não iniciar uma nova fase sem validação da fase anterior;
- não enviar `.env`, credenciais, certificados, dumps reais ou dados pessoais de clientes para ferramentas de IA;
- revisar e testar código gerado por IA;
- não instalar pacotes de terceiros sem explicar finalidade, compatibilidade, manutenção, licença e alternativa nativa, e aguardar aprovação, exceto dependências oficiais escolhidas no scaffold;
- registrar decisões arquiteturais relevantes em ADR;
- atualizar a documentação a cada bloco.

### 9.4 Proibições absolutas

1. Não atualizar, rebaixar, substituir ou reinstalar PHP, Composer, Node, npm, PostgreSQL, Fedora Aurora ou Distrobox sem autorização explícita.
2. Não usar `sudo`.
3. Não executar comandos no shell hospedeiro quando devem ser executados dentro do `dev-box`.
4. Não apagar arquivos, banco, volumes, migrations ou histórico Git sem confirmação explícita.
5. Não usar `migrate:fresh`, `db:wipe`, `reset --hard`, `clean -fd`, `DROP DATABASE` ou equivalentes sem autorização explícita.
6. Não armazenar senha, segredo, chave ou credencial no código.
7. Não criar JWT artesanal.
8. Não sobrescrever projeto existente no servidor remoto antes de inventário, backup e aprovação.

---

## 10. Roadmap

### 10.1 Fases de implementação

| Fase | Nome | Conteúdo principal |
|---|---|---|
| 0 | Diagnóstico local, remoto e compatibilidade | Confirmar ambiente, versões, PostgreSQL, SSH, infraestrutura, código existente e decisões pendentes |
| 1 | Fundação Laravel + Release 0 | Laravel 13, atualização Filament 3.3 → Filament 5 + Livewire 4, PostgreSQL, locale/timezone, remover cadastro público, primeiro admin sem senha fixa, layout com sidebar, testes de login/logout/rate limit, health check, backup e rollback |
| 2 | Empresas, usuários e segurança | Empresas, vínculo empresa/usuário, empresa ativa, perfis, Policies, middleware de escopo, auditoria inicial, testes de isolamento |
| 3 | Cadastros essenciais | Clientes, fornecedores, produtos, serviços, equipamentos, meios de pagamento, contas/caixas, plano de contas |
| 4 | Financeiro | Lançamentos a pagar/receber, eventual/recorrente/parcelado, baixas parciais/totais, filtros, dashboard financeiro, relatórios, testes de transação/concorrência/arredondamento |
| 5 | Chamados e ordens de serviço | Chamados, conversão em OS, fluxo de status, itens de produto/serviço, anexos, histórico, cálculo de total, geração de conta a receber |
| 6 | Dashboard e relatórios | Indicadores, gráficos, filtros por empresa/período, exportações, UX responsiva, paginação/limites |
| 7 | Operação contínua e hardening | Revisão de autorização, testes de acesso indevido, backup automático, restauração testada, logs, monitoramento, rotação de credenciais, documentação e plano de incidentes |

Cada fase só avança após validação e aprovação explícita.

### 10.2 Evolução pós-MVP

1. estoque e operações comerciais: lote, série, peso, conversão de unidades, balanças;
2. verticais: restaurante, carnes/desossa, minimercado/padaria, eventos, conforme prioridades;
3. PDV web/local, sincronização, integrações fiscais e pagamentos;
4. dashboards de vendas em tempo real e aplicativos;
5. expansão SaaS, monitoramento, escalabilidade e operação comercial;
6. **documento de funcionalidades do sistema para produção** (solicitado em 27/12/2026, ver 10.3);
7. **etapa Fiscal do sistema (registrada em 28/12/2026):** NF-e/NFC-e/NFS-e, configuração fiscal, apuração de tributos e **SPED Fiscal** (ICMS/IPI e, na transição da Reforma Tributária, IBS/CBS) — ver registro detalhado em 10.3; o módulo Fiscal permanece congelado até decisão de escopo, mas o SPED Fiscal está anotado como entrega obrigatória dessa etapa.

A ordem posterior ao MVP é proposta e deve ser revisada.

### 10.3 Solicitações registradas para o encerramento (produção)

- **Documento de funcionalidades do sistema (solicitado em 27/12/2026):** ao finalizar o sistema e colocá-lo em produção, entregar um documento funcional completo do ACOS-ERP, em linguagem explicativa como os resumos apresentados a cada bloco — o que cada menu, tela, botão, filtro, ação, permissão e fluxo faz — com capturas de tela, cobrindo todos os módulos (Cadastros, Financeiro, Estoque, Chamados/Ordens de Serviço, Vendas e Administração). Deve ser atualizado até a versão efetivamente implantada em produção e entregue junto com o pacote de encerramento/release.
- **Conteúdo obrigatório já solicitado para o documento final (atualizado em 27/12/2026):**
  - **Código do cliente:** regra somente numérica no padrão `0001` (4+ dígitos, ex.: `0001`), preenchimento automático quando o campo fica vazio e normalização de códigos manuais (`ESPECIAL-9` → `0009`); o texto de ajuda “Somente números (ex.: 0001). Vazio = automático.” foi removido da tela e essa explicação deve constar na documentação.
  - **Filtros da lista de Clientes:** Tipo (PF/PJ), Status (Ativos/Inativos), Município-UF, Bairro e Registros (explicar as três opções: Não excluídos, Incluir excluídos e Somente excluídos, a exclusão lógica, restauração/exclusão definitiva e o contador de filtros ativos); explicar também que “Limpar filtros” não limpa a busca.
  - **Cards Total/Ativos/Inativos:** integrados aos filtros — respeitam Tipo, Município-UF, Bairro, busca e Registros; o filtro Status não altera os cards porque eles já representam a quebra por status.
  - **Funcionalidades da lista de Clientes:** busca ampliada, ações em massa Ativar/Inativar, botão “Alternar colunas” com visibilidade e reordenação por arrastar ou setas ↑/↓, persistência na sessão e “Restaurar padrão”, e botão “Imprimir / PDF” antes de Editar gerando a Ficha de Cadastro A4 (código numérico, dados de identificação, contato, endereço e observações).
  - **Navegação e rótulos:** breadcrumb “Cadastro › Clientes”; criação de cliente com breadcrumb “Cadastro › Cliente novo”, título “Novo Cliente” e botões “Cancelar”, “Salvar e inserir novo” e “Salvar”; explicar que “Salvar e inserir novo” mantém a tela aberta para um novo cadastro.
  - **Endereço (CEP/UF/Município):** explicar que digitar o CEP preenche logradouro/bairro/município/UF automaticamente via ViaCEP e que, ao selecionar a UF, o campo Município permite digitar para buscar via IBGE; os textos de ajuda desses campos foram removidos da tela por serem intuitivos.
  - **Meios de pagamento e finalidade:** explicar que cada empresa recebe 7 meios pré-cadastrados (Dinheiro, Cartão de Crédito, Cartão de Débito, PIX, Crediário, Boleto e Transferência Bancária), todos editáveis/renomeáveis/excluíveis, e pode criar meios personalizados ilimitados (ex.: VR, Sodexo, PIX Máquina); o campo Tipo é livre com sugestões (Dinheiro, PIX, Cartão de Crédito, Cartão de Débito, Transferência Bancária, Boleto, Crediário, VR e Sodexo) e o campo **Finalidade** define onde o meio aparece — **Ambos**, **Recebimentos** ou **Pagamentos** —, filtrando a baixa de contas a pagar/receber, os pedidos de venda e o filtro da lista (padrão: Crediário/VR/Sodexo = Recebimentos; demais = Ambos, incluindo Cartão de Crédito para pagar fornecedores). Explicar também a reordenação por arraste, a exclusão lógica (Restaurar) e a exclusão definitiva (Forçar exclusão), que só deve ser usada para cadastros sem uso.
  - **Contas a pagar e Contas a receber:** explicar que são dois menus separados no grupo Financeiro — **Contas a pagar** (`/accounts-payable`) para obrigações com fornecedores e **Contas a receber** (`/accounts-receivable`) para valores de clientes —, cada um com o layout padrão: cards Total/Em aberto/Vencidas integrados aos filtros (Status não altera os cards), busca por Descrição, Fornecedor/Cliente ou Documento, filtros Status (Em aberto, Baixa parcial, Baixado, Cancelado), Vencimento (Vencidas, Vencem hoje, Próximos 7 dias, Este mês) e Registros (Não excluídos/Incluir excluídos/Somente excluídos), botão Alternar colunas com arraste/setas e Restaurar padrão, ações por ícone (Baixar com modal de baixa parcial/total usando meios segundo a finalidade da direção — pagamentos em Contas a pagar, recebimentos em Contas a receber — e valor padrão igual ao saldo; Editar; Cancelar; Excluir; Restaurar; Forçar exclusão) e ações em massa com autorização individual. Explicar os títulos “Nova conta a pagar”/“Nova conta a receber” e “Editar conta a pagar”/“Editar conta a receber”, o cartão único “Dados da conta a pagar”/“Dados da conta a receber” (Fornecedor em Contas a pagar e Cliente em Contas a receber; plano de contas filtrado por dedução, custo ou despesa em Contas a pagar e por receita em Contas a receber; sem campo Tipo), os campos bloqueados na edição (parte, plano de contas, valor e condição), que parcelado/recorrente geram várias contas com o mesmo grupo e que “Salvar” volta para a lista do menu enquanto “Salvar e inserir novo” mantém o formulário aberto. Explicar ainda que contas com baixa não podem ser excluídas/canceladas, que a exclusão lógica permite restauração e que “Forçar exclusão” apaga definitivamente apenas registros sem baixa. No dashboard, citar os atalhos “Nova conta a pagar” e “Nova conta a receber”.
  - **Plano de contas Modelo B:** explicar os 7 tipos (Ativo, Passivo, Patrimônio líquido, Receita, Dedução, Custo e Despesa), a estrutura em 4 níveis, contas sintéticas (não lançáveis) x analíticas (lançáveis), o plano padrão de 330 contas criado por empresa, as contas para todos os regimes (Simples/DAS, MEI/DAS-MEI, Lucro Presumido/Real com ISS/ICMS/PIS/Cofins/IBS/CBS/IRPJ/CSLL), revenda de software de terceiros, CLT/PJ e linhas de recorrência/locação preparadas para uso futuro. Explicar que Ativo/Passivo/PL ficam cadastrados como referência e não aparecem nos selects de contas a pagar/receber, que aceitam apenas resultado (Receita a receber; Dedução/Custo/Despesa a pagar).
  - **Contas financeiras e integrações bancárias:** explicar que Contas financeiras representam caixa/contas bancárias onde o dinheiro entra e sai, separadas dos meios de pagamento (como) e do plano de contas (classificação); a lista semelhante ao padrão com cards Total/Ativas/Inativas, busca/filtros, Alternar colunas, saldo inicial e **saldo atual calculado** (saldo inicial + baixas recebidas − baixas pagas), vínculo opcional com conta de Ativo do plano de contas e proteção contra exclusão definitiva quando há baixas. Explicar também o catálogo **Bancos** (cadastro global com **73 bancos ativos** para o público-alvo (comércio varejista), após varredura oficial do BCB (D-098) e curadoria D-099/D-100 (as 369 instituições fora do foco foram excluídas permanentemente); bancos não previstos podem ser cadastrados manualmente, código, ISPB, razão social, logo, instituição de integração e status Ativo/Inativo; formulário em cartão único com upload de logo PNG/JPG/WebP; cards Total/Ativos/Inativos, busca, filtros e ações em ícones) e que o campo **Banco** de Contas financeiras e o campo **Instituição** de Conexões bancárias são seletores com logo exibindo somente bancos ativos, com o logo também exibido nas listas. Na documentação de produção, explicar também as telas de integração bancária entregues: **Conexões bancárias** (cadastro por instituição, provedor e conta financeira; credenciais do Banco Inter — Client ID, Client Secret, certificado e chave privada — armazenadas criptografadas e fora do Git, com segredos em branco na edição mantendo os atuais; ações **Sincronizar** para Inter, que consulta saldo e extrato desde o último sync ou dos últimos 30 dias, com limite de 90 dias por consulta e grava o saldo no banco, e **Importar extrato** OFX/CSV para qualquer instituição, com deduplicação por identificador externo) e **Conciliação bancária** (lançamentos importados/sincronizados com cards Total/Pendentes/Conciliados, filtros por Conta financeira, Status e Tipo crédito/débito, busca por descrição/contraparte/documento e ações Conciliar com baixas sugeridas de mesmo valor, conta e direção, Ignorar e Reabrir; baixa já conciliada, valor divergente ou direção errada são bloqueados). Documentar que **Open Finance/agregadores foi descartado**, que **OFX/CSV é o caminho universal** (Nubank, Caixa, Ton e demais), que o **Banco Inter** está ativo para saldo/extrato somente leitura (PIX/boletos/pagamentos exigirão uma nova integração, pois o Inter não permite adicionar escopos depois) e que o **Banco Cora** fica para quando o cliente pagar o Cora Pro.
  - **SPED Fiscal — etapa Fiscal (anotação obrigatória registrada em 28/12/2026):** o **SPED Fiscal** (escrituração digital de ICMS/IPI e, na transição da Reforma Tributária, IBS/CBS, com seus registros, apuração e obrigações acessórias) **não faz parte do Modelo B/Financeiro** e deve ser entregue na **etapa do módulo Fiscal** do sistema, junto com NF-e/NFC-e/NFS-e, configuração fiscal, livros/apuração e demais obrigações. O plano de contas já nasce preparado com contas de tributos a recolher/recuperar e deduções (ISS, ICMS, PIS/Cofins, IBS, CBS, DAS/Simples e DAS-MEI). No documento final de produção, detalhar o escopo do SPED Fiscal, os regimes atendidos (Simples/MEI dispensados em regra; Lucro Presumido/Real obrigados), os arquivos/registros gerados e a integração com os documentos fiscais.

### 10.4 Lembretes e padrões registrados para produção

- **Catálogo de Bancos e logos (atualizado em 29/12/2026, D-096/D-098/D-099/D-100):** o catálogo `banks` é global e agora contém **73 instituições ativas** relevantes para o público-alvo (comércio varejista): 30 bancos comerciais/múltiplos e Caixa, 25 cooperativas de crédito (Sicoob, Sicredi, Cresol, Unicred etc.), 15 IPs/fintechs de varejo, Cora, SumUp e Ton — com **54 logos** em `public/images/banks` (projeto `logos-bancos-br`, uso nominativo; fallback de iniciais). As 369 instituições restantes (SCDs, corretoras, DTVMs, bancos de investimento/câmbio, estrangeiros de atacado, corporativos etc.) foram excluídas permanentemente em D-100; demandas específicas podem ser incluídas via Financeiro › Bancos. O status **Ativo/Inativo** controla a exibição nos seletores de Contas financeiras e Conexões bancárias (apenas ativos; o banco atual permanece visível na edição mesmo se inativado). Logos personalizados enviados pela tela ficam em `storage/app/public/bank-logos` e dependem do link simbólico `public/storage` no servidor (criado no dev). Antes de atualizar o catálogo, preservar logos/instituições de integração usados por conexões existentes.
- **Integrações bancárias — plano vigente (atualizado em 29/12/2026, D-093/D-094/D-106):** **Open Finance/agregadores está descartado**; o caminho prioritário é **importação OFX/CSV** (universal, manual e com visão gerencial mais clara no sistema) + **APIs diretas sob demanda**. **Fase 1 entregue** (commit `63ce1c4`): base genérica (`bank_connections`, `bank_statement_imports`, `bank_transactions`), telas Conexões bancárias e Conciliação bancária, importação OFX/CSV com deduplicação e conector **Banco Inter** (OAuth2 + mTLS, **somente saldo e extrato — escopo `extrato.read`**) validado em produção em 29/12/2026 (saldo R$ 494,60; 5 lançamentos em 7 dias). **Importante:** o Inter não permite editar escopos de uma integração já criada — para **PIX, boletos e pagamentos** será necessário criar uma nova integração e evoluir o conector. O **sandbox do Inter** está temporariamente indisponível (manutenção); as validações são feitas em produção somente leitura. Limites do Inter: token de 60 min, 5 chamadas/min e extrato de até 90 dias por consulta. **Banco Cora** permanece no plano via Integração Direta (OAuth2 + mTLS, saldo/extrato/boletos/QR Pix/pagamentos/transferências), condicionado ao cliente optar por pagar o plano **Cora Pro (R$ 44,90/mês)** — a ACOtech não tem plano ativo agora. **C6 Bank (prioridade da próxima integração — D-106/D-107/D-108):** API oficial confirmada em 29/12/2026 — portal `developers.c6bank.com.br`, OAuth2 + mTLS, saldo/extrato, PIX/PIX Automático, Boleto/Bolepix, Checkout, C6 Pay (conciliação de vendas), DDA/agendamento e webhooks, com homologação no portal e credenciais no Web Banking C6 Empresas (PJ); forte base de contas PJ/varejo. **Estrutura já implementada** (`C6BankClient`, provedor `c6_api` disponível, credenciais na tela e sincronização de saldo/extrato em janelas de 30 dias), porém **ainda sem validação real** porque a ACOtech não tem conta C6 — quando tiver, cadastrar/homologar no C6 Developers e inserir as credenciais. **Cora fica em seguida, atrás do C6**, condicionado ao Cora Pro. **Nubank, Caixa, Ton e demais instituições** entram por OFX/CSV; APIs de conciliação de vendas (Mercado Pago, PagBank, Stone) e outras APIs bancárias diretas (Itaú, Bradesco, Santander, BB, Sicoob, Sicredi) ficam para demanda específica. Credenciais/certificados sempre fora do Git e criptografados no servidor.
- **Adquirentes e Conciliação de cartões (atualizado em 30/12/2026, D-109 a D-113):** o sistema tem duas camadas: **Financeiro › Catálogo de adquirentes** é global e pré-cadastrado com **13 marcas** e logos (Bin, Cielo, Clover, Getnet, InfinitePay, Mercado Pago, PagBank, Rede, SafraPay, Stone, SumUp, Ton e **PayPal**; permite incluir/editar marcas e logos) e **não aparece nas telas operacionais**; **Financeiro › Adquirentes** é por empresa e começa vazio — cada empresa ativa somente as marcas que precisa, podendo criar várias configurações da mesma marca com o mesmo logo e nomes exibidos diferentes (ex.: `InfinityPay Tap` na maquininha/celular e `InfinityPay Link` no link, com taxas próprias), além de **Código**, **Apelido no CSV** (para o arquivo identificar a configuração), **Parcelamento/Limite de parcelas**, **Prazo de repasse em dias**, **Bandeiras aceitas** (multi-select com logos do **Catálogo de bandeiras** global, com 22 bandeiras: American Express, Visa, Mastercard, Elo, Hipercard, Hiper, Diners Club, Cabal, Sodexo, Alelo, Pluxee, Ticket, VR, Ben, Up, GreenCard, Personal Card, Senff, Pix, Apple Pay, Google Pay e Samsung Pay — CRUD com upload de logo para incluir novas) e **Taxas por tipo e faixa de parcelas** com **Quem paga a taxa?** (Estabelecimento absorve / Cliente repassa). O **PayPal** foi pesquisado e incluído como marca 13 do catálogo de adquirentes: é **instituição de pagamento** credenciadora (não banco) autorizada pelo BCB, com APIs REST oficiais (Orders v2, Payments, Webhooks, Transaction Search v1, balances) e relatórios de conciliação (BRR, Settlement, DRR, Activity Download) — ver `docs/INTEGRACOES_BANCARIAS.md` §7.5; o conector nativo ainda não foi implementado e pode ser usado via CSV/vendas. Somente adquirentes ativos da empresa aparecem em Vendas, Conciliação, filtros e importação. No **Pedido de venda**, o campo **Adquirente** (com logo) aparece e é obrigatório em Cartão de Crédito/Débito; ao confirmar, o sistema valida o limite de parcelas e gera automaticamente as parcelas na **Conciliação de cartões** (absorção: líquido = parcela − taxa; repasse: bruto majorado para líquido = parcela da venda), exibindo a seção Conciliação de cartões na Venda. A conciliação também recebe **CSV da adquirente** (obrigatórias Adquirente, Forma de Recebimento, Emissão, Vencimento, Valor Bruto e Taxa ou Valor Líquido; calcula a taxa real % e compara com a taxa cadastrada para o tipo/parcelas; casa o adquirente pelo **nome exibido ou apelido** dentro da empresa) e lançamento manual. A conciliação marca como conciliado e registra data/autor; **não gera conta a receber/baixa financeira nem vínculo com transação bancária** (evolução futura).
- **SPED Fiscal na etapa Fiscal (lembrete registrado em 28/12/2026):** o SPED Fiscal (ICMS/IPI e, na transição, IBS/CBS) fica expressamente anotado para ser implementado na **etapa do módulo Fiscal** do ACOS-ERP — junto com NF-e/NFC-e/NFS-e, configuração fiscal, apuração e obrigações acessórias —, e não no plano de contas/Financeiro (Modelo B). O plano de contas já possui as contas tributárias necessárias; ao retomar o Fiscal, verificar o leiaute vigente do SPED Fiscal, os regimes atendidos (Simples Nacional/MEI em regra dispensados; Lucro Presumido/Real obrigados) e a transição IBS/CBS.
- **Códigos somente numéricos em cadastros e catálogo (lembrete registrado em 27/12/2026 — padrão obrigatório):** os códigos de **Clientes, Fornecedores, Vendedores, Funcionários, Transportadoras, Produtos e Serviços** não são alfanuméricos; devem conter **somente dígitos numéricos**, no padrão sequencial com zeros à esquerda (ex.: `0001`, `0002`…), gerados automaticamente quando o campo ficar vazio, únicos por empresa e com normalização de entrada manual para apenas números. Esse é o padrão do sistema e deve ser mantido e verificado antes da produção.
  - **Situação em 27/12/2026 (atualizada):** **Clientes, Fornecedores, Vendedores, Funcionários, Transportadoras e Produtos (SKU)** já estão convertidos para o padrão numérico — geração automática (`0001`…), normalização de entrada (`FOR-ABC-7` → `0007`), validação no formulário (`^\d{4,}$`), unicidade por empresa e migration `2026_12_27_000018` aplicada aos dados existentes (ex.: `FOR-0001` → `0001`, `VEN-0002` → `0002`, `FUN-0001` → `0001`, `ELET-01` → `0001`, `123` → `0123`). **Serviços** ainda não possuem catálogo próprio (o catálogo de Produtos atende produtos e serviços); quando o catálogo de serviços for criado, deve seguir o mesmo padrão numérico.

---

## 11. Fase 0 — diagnóstico local, remoto (SSH) e compatibilidade

### 11.1 Objetivo

Antes de criar código funcional, deploy ou alterar banco:

1. confirmar o ambiente local e o `dev-box`;
2. conectar ao servidor remoto e inventariar o que já existe;
3. verificar compatibilidade entre o que já está lá e a stack/arquitetura definida neste documento;
4. registrar riscos, bloqueios e decisões pendentes;
5. produzir relatório e plano exato da Fase 1;
6. aguardar aprovação explícita.

Durante a Fase 0, não executar `composer create-project`, `laravel new`, migrations, `npm install`, criação de banco, alteração de DNS, deploy ou exclusão/sobrescrita de arquivos sem autorização explícita posterior.

### 11.2 Verificações locais

Executar apenas comandos de leitura, dentro do ambiente correto:

```bash
whoami
pwd
cat /etc/os-release
php -v
composer --version
node -v
npm -v
git --version
psql --version
pg_isready --version || true
php -m
```

Confirmar a presença de:

- `ctype`;
- `curl`;
- `dom`;
- `fileinfo`;
- `filter`;
- `hash`;
- `mbstring`;
- `openssl`;
- `pcre`;
- `PDO`;
- `pdo_pgsql`;
- `session`;
- `tokenizer`;
- `xml`.

Se faltar alguma extensão, parar e informar exatamente qual está ausente. Não alterar o PHP.

Confirmar PostgreSQL local:

- onde está executando: host Aurora, dentro do `dev-box`, container separado ou servidor remoto;
- versão do servidor;
- host e porta;
- método de autenticação;
- se a conexão exige SSL;
- nome desejado do banco local;
- usuário exclusivo do projeto;
- se o `dev-box` consegue conectar.

Não solicitar que senhas sejam publicadas no chat. Oriente o usuário a colocá-las somente no `.env` local, gerenciador de segredos ou `.env` do servidor.

### 11.3 Verificações no servidor remoto via SSH

Fazer primeiro um inventário somente leitura. Registrando o host e o caminho sem expor segredos:

- sistema operacional, arquitetura e usuário;
- espaço em disco e permissões nos diretórios do projeto;
- diretórios existentes e repositórios Git;
- linguagem, framework e versões já presentes;
- estado do Git: branch, commits, alterações pendentes, remoto configurado;
- estrutura de pastas e código existente;
- banco de dados existente: PostgreSQL/outro, versão, bancos e usuários, sem exibir senhas;
- schema e migrations existentes, se houver;
- documentação existente;
- testes existentes;
- configuração de PHP, Nginx/Apache, PHP-FPM, PostgreSQL, Redis e serviços;
- extensões PHP disponíveis, especialmente `pdo_pgsql`;
- portas e serviços em execução;
- cron, workers, filas, logs e monitoramento;
- scripts de deploy, backup e restauração existentes;
- compatibilidade do PHP do servidor com Laravel 13 e Livewire 4;
- o que pode ser reaproveitado, adaptado ou precisa ser reescrito.

Não ler nem copiar `.env`, chaves, certificados ou dumps reais para o chat, documentação ou repositório.

### 11.4 Decisões pendentes da Fase 0

| ID | Pergunta | Observação |
|---|---|---|
| Q-01 | Qual será o nome definitivo do produto? | ✅ **Resolvido:** ACOS-ERP |
| Q-02 | O banco deve nascer multiempresa mesmo usando só a ACOtech agora? | Direção consolidada: sim; confirmar |
| Q-03 | `branches` entra na fundação da v1 ou fica preparada para evolução? | Multifilial é requisito de longo prazo |
| Q-04 | Chamado será separado e convertido em OS? | Direção consolidada: sim; confirmar |
| Q-05 | Ao concluir a OS, a conta a receber será criada automaticamente ou após confirmação? | Documento vigente: mediante confirmação |
| Q-06 | Produto será somente catálogo na primeira versão ou haverá estoque? | Documento vigente: catálogo; confirmar |
| Q-07 | A numeração da OS reinicia por empresa e por ano ou é sequencial contínua? | Impacta schema e regra |
| Q-08 | Quais dados devem aparecer na impressão da OS? | Atendida em D-035 (layout A4 com cliente, equipamento, técnico, datas, defeito, diagnóstico, solução, itens, totais e observações) |
| Q-09 | Haverá assinatura do cliente na primeira versão? | Atendida em D-035 (linhas de assinatura do cliente e do técnico no rodapé) |
| Q-10 | Qual caminho será usado para armazenar anexos localmente? | Resolvida em D-035: disco privado `local`, diretório `attachments/{company_id}/service-orders/{id}`, download autenticado |
| Q-11 | Quais dados do primeiro administrador serão usados no ambiente local? | Sem senha fixa versionada |
| Q-12 | Qual domínio ou subdomínio será usado em produção? | Bloqueia HTTPS e deploy |
| Q-13 | Onde será hospedada a aplicação? | VPS, gerenciado, cPanel etc. |
| Q-14 | Onde será hospedado o PostgreSQL? | Local, mesmo servidor ou gerenciado |
| Q-15 | O Git remoto já existe e será privado? | Confirmar provedor e acesso |
| Q-16 | Qual e-mail técnico receberá alertas e recuperação de senha? | Depende de SMTP |
| Q-17 | Qual será o destino externo dos backups? | Fora do servidor principal |
| Q-18 | O primeiro deploy pode publicar somente a fundação segura com login? | Release 0 antes dos módulos |
| Q-19 | Qual será o nível-alvo do OWASP ASVS? | A definir |
| Q-20 | Quais serão o RPO e o RTO? | A definir |
| Q-21 | O ambiente oficial é Fedora Aurora com Distrobox `dev-box`? | Confirmar versões reais |
| Q-22 | O que fazer com o código existente no servidor remoto? | ✅ **Resolvido (Q-30):** manter a base (Estoque) e atualizar/reescrever conforme o Documento Mestre |
| Q-23 | Qual será a estratégia para `branch_id` nas tabelas de negócio, se `branches` entrar na v1? | Decidir antes da modelagem (depende de Q-03) |

### 11.5 Relatório esperado da Fase 0

O relatório final deve conter:

- diagnóstico do ambiente local e do `dev-box`;
- versões encontradas;
- extensões presentes e ausentes;
- confirmação de que nenhuma versão foi alterada;
- situação do PostgreSQL local;
- inventário do servidor remoto via SSH;
- situação do código existente e compatibilidade com a stack definida;
- decisão recomendada para o código existente;
- situação e requisitos do PostgreSQL de produção;
- caminho definitivo do projeto;
- infraestrutura, domínio e processo de deploy;
- compatibilidade entre PHP local e PHP de produção;
- decisões pendentes;
- riscos e bloqueios;
- estratégia de backup e rollback;
- plano exato da Fase 1;
- comandos locais e de produção que pretende executar na Fase 1.

Ao final, parar e aguardar aprovação explícita.

---

## 12. Apêndice A — Prompt operacional para agentes de IA

```text
Você será o agente de desenvolvimento responsável pelo ACOS-ERP,
sistema de gestão da ACOtech. Antes de qualquer ação, leia o Documento Mestre do
Projeto e siga suas decisões, escopo e regras.

Contexto:
- ERP modular, multiempresa, multifilial, de longo prazo.
- Backend Laravel 13; banco PostgreSQL; interface Filament 5 + Livewire 4 + Tailwind + Vite.
- Autenticação web por sessão do Laravel, sem JWT artesanal.
- Produção desde a primeira entrega segura (Release 0), depois módulos incrementais.
- Foco inicial: ordens de serviço, chamados, financeiro, cadastros essenciais,
  relatórios simples, dashboard e auditoria.
- Ambiente local identificado como Fedora Aurora com Distrobox dev-box; confirmar
  versões e compatibilidade na Fase 0.
- A versão real do PHP, Composer, Node, npm, PostgreSQL, banco e infraestrutura
  remota deve ser verificada, nunca presumida.

Proibições absolutas:
1. Não atualizar, rebaixar, substituir ou reinstalar PHP, Composer, Node, npm,
   PostgreSQL, Fedora Aurora ou Distrobox sem autorização explícita.
2. Não usar sudo.
3. Não executar comandos no shell hospedeiro quando devem rodar no dev-box.
4. Não apagar arquivos, banco, volumes, migrations ou histórico Git sem confirmação.
5. Não usar migrate:fresh, db:wipe, reset --hard, clean -fd, DROP DATABASE ou
   equivalentes sem autorização explícita.
6. Não armazenar senha, segredo, chave ou credencial no código.
7. Não criar JWT artesanal.
8. Não instalar pacotes de terceiros sem explicar finalidade, compatibilidade,
   manutenção, licença e alternativa nativa, e aguardar aprovação, exceto
   dependências oficiais escolhidas no scaffold.
9. Não gerar o sistema inteiro de uma só vez.
10. Não iniciar uma nova fase sem validação da fase anterior.
11. Não sobrescrever projeto existente no servidor remoto antes de inventário,
    backup e aprovação.

Regras técnicas:
- Todas as tabelas de domínio devem ter company_id.
- Nenhum usuário pode consultar ou alterar dados de outra empresa.
- Autorização no backend com Policies/Gates; esconder botão não basta.
- Regras de negócio em Actions/Services; controllers e Livewire pequenos.
- Validação com Form Requests ou validação Livewire.
- Operações financeiras críticas em DB::transaction().
- Dinheiro em centavos (`bigInteger`, sufixo `_cents`), nunca float.
- Não apagar movimentações financeiras definitivamente.
- Migrations pequenas, reversíveis e organizadas; sem banco.sql monolítico.
- Testes desde o início; Feature para fluxos e Unit para cálculos/regras isoladas.
- Document root de produção em public/.
- Backup antes de migrations; backup automático do banco e anexos; testar restauração.
- Health check, logs, monitoramento, deploy e rollback documentados.
- Interface em pt-BR, timezone America/Sao_Paulo, locale pt_BR, moeda BRL.
- Atualizar documentação a cada bloco.

Tarefa atual:
Executar somente a Fase 0 — diagnóstico local, remoto (SSH) e compatibilidade.
Não criar módulos de negócio, não instalar dependências, não criar banco, não fazer
deploy e não alterar arquivos do projeto remoto sem autorização explícita.
Primeiro inventariar o ambiente local e o servidor remoto em modo somente leitura,
sem expor segredos. Depois apresentar o relatório da Fase 0, as decisões pendentes,
os riscos e o plano exato da Fase 1. Parar e aguardar aprovação.

Forma de trabalhar em cada fase:
1. analisar o estado atual;
2. explicar o plano curto;
3. listar comandos e arquivos;
4. executar alterações pequenas;
5. rodar formatador, testes e build;
6. corrigir falhas;
7. mostrar resumo;
8. preparar release e plano de rollback;
9. somente após aprovação explícita, implantar em produção;
10. validar health check, logs e funções essenciais;
11. parar e aguardar aprovação para o próximo bloco.
```

---

## 13. Referências

- OWASP Application Security Verification Standard (ASVS): https://owasp.org/www-project-application-security-verification-standard/
- NIST Secure Software Development Framework (SSDF): https://csrc.nist.gov/projects/ssdf
- Lei Geral de Proteção de Dados (LGPD): https://www.planalto.gov.br/ccivil_03/_ato2015-2018/2018/lei/l13709.htm
- Documentação oficial do Laravel: https://laravel.com/docs
- Documentação oficial do PostgreSQL: https://www.postgresql.org/docs/
- Documentação oficial do Livewire: https://livewire.laravel.com/docs
- Fiscal (estudo futuro no ERP):
  - NFePHP (`nfephp-org/nfephp`) — https://github.com/nfephp-org/nfephp — **repositório legado/descontinuado** pelo próprio projeto; usar apenas como referência histórica/estudo;
  - SPED-NFe (`nfephp-org/sped-nfe`) — https://github.com/nfephp-org/sped-nfe — biblioteca PHP indicada para estudo/implementação futura de NF-e/NFC-e no ACOS-ERP;
  - o ACOSped terá escopo fiscal próprio para cupom fiscal ao consumidor (ver `ACOS_Ecossistema_Visao_e_Arquitetura.md`).

Conferir versões e requisitos vigentes na retomada.

---

## 14. Relatório da Fase 0 — diagnóstico executado (24/12/2026)

Diagnóstico somente leitura. Nenhuma versão foi alterada, nenhum pacote foi instalado, nenhum arquivo do servidor remoto foi modificado, nenhum banco foi alterado e nenhum segredo foi lido ou exibido.

### 14.1 Ambiente local

| Item | Encontrado |
|---|---|
| Sistema | Fedora Aurora 45.20261215.1 (Kinoite) |
| Usuário | `solrac` |
| Distrobox `dev-box` | **Não existe** |
| Containers Distrobox existentes | `barbearia`, `erpgo`, `cardapio`, `acosped` — todos parados |
| PHP no host | 8.6.1 (Homebrew) |
| Composer | 2.11.4 |
| Node / npm | 26.15.1 / 11.21.3 |
| Git | 2.56.1 |
| Docker | 29.10.2 |
| `psql` local | ausente |

**Divergência:** o Documento Mestre anterior pressupunha desenvolvimento dentro do Distrobox `dev-box` com PHP 8.5.8, Composer 2.10.2, Node 26.5.1 e npm 11.17.0. Esse ambiente não existe. O `spec.md` remoto define PHP 8.4, que é a versão do container da aplicação.

### 14.2 Servidor remoto (`erp@192.168.0.164`)

| Item | Encontrado |
|---|---|
| Sistema | Ubuntu 24.04.5 LTS, x86_64 |
| Usuário | `erp` (uid 1000, grupos `adm`, `sudo`, `docker`) |
| Disco | 77 GB, 11 GB usados, 66 GB livres |
| Docker | 29.9.3, ativo |
| Git | 2.43.0 (sem `user.name`/`user.email` configurados) |
| PHP / Composer / Node / npm / psql no host | **ausentes** |
| Nginx / Apache / PostgreSQL / Redis no host | serviços inativos; tudo roda em Docker |
| Portas escutando | 22 (SSH), 80 (Docker/Nginx), 49374 (opencode), VS Code Server e túneis locais |
| Firewall | UFW ativo liberando apenas 22/tcp; porém a porta 80 publicada pelo Docker está acessível pela rede (`http://192.168.0.164/` responde 200) |
| Projeto encontrado | `/opt/erp` (dono `erp:erp`) |
| Outros projetos em `/home/erp` | nenhum |

### 14.3 Stack em execução no `/opt/erp`

| Componente | Versão / estado |
|---|---|
| Docker Compose | `app` (Dockerfile próprio), `nginx:1.27-alpine`, `postgres:15-alpine`, `redis:7-alpine` — todos no ar |
| PHP na aplicação | 8.4.29 (FPM Alpine) |
| Extensões PHP | `pdo_pgsql`, `pgsql`, `redis`, `bcmath`, `gd`, `intl`, `zip`, `mbstring`, `xml`, `sodium`, `pcntl`, `opcache`, `curl`, `openssl`, entre outras |
| Laravel | 13.40.0 |
| Filament | 3.3.57 |
| Livewire | 3.8.11 (dependência do Filament) |
| nwidart/laravel-modules | 13.3.0 |
| PHPUnit | 12.5.43 |
| Frontend | Tailwind CSS 4, Vite 8, `laravel-vite-plugin` |
| Composer e Node dentro do container | **ausentes** |
| Pacotes do `spec.md` ainda não instalados | `spatie/laravel-permission`, `maatwebsite/excel`, `nfephp-org/sped-nfe`, `alexcane/php-mettlertoledo` |

### 14.4 Banco de dados

| Item | Encontrado |
|---|---|
| PostgreSQL | 15.19 (container `postgres:15-alpine`) |
| Banco / usuário | banco `erp`, usuário `erp` (dono do banco) |
| Extensões | apenas `plpgsql` (sem RLS habilitada ainda) |
| Tabelas | 15: `companies`, `users`, `warehouses`, `products`, `product_batches`, `product_serials`, `stock_movements`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `password_reset_tokens`, `migrations` |
| Dados | apenas teste: 1 empresa, 1 usuário (`test@example.com`), 1 armazém, 3 produtos, 1 lote, 1 série, 5 movimentações |
| Senha do Postgres | **hardcoded** como `secret` no `docker-compose.yml` (ambiente local de desenvolvimento) |
| Porta do banco/Redis | não publicadas para fora da rede Docker |

### 14.5 Código, módulos e funcionalidades existentes

| Módulo | Estado |
|---|---|
| **Core** | Parcial: `companies` com campos fiscais/endereço, `company_id` em `users` (1 usuário → 1 empresa), Filament tenant `Company`, trait `BelongsToCompany`, UUID como PK |
| **Estoque** | Implementado: armazéns, produtos, lotes, séries, movimentações, saldo calculado, serviço de movimentação com validações, exportação Toledo `TXTITENS.TXT`, recursos Filament e testes |
| **Financeiro** | Apenas esqueleto vazio (controller/seeder) |
| **OrdemServico** | Apenas esqueleto vazio |
| **Fiscal** | Apenas esqueleto vazio |
| Autenticação | Login do Filament, sem registro público; sem Fortify/starter kit, sem perfis/permissões implementados |
| Testes | **12 passando, 41 asserções** (`php artisan test`, SQLite em memória, sem tocar o banco de desenvolvimento) |

### 14.6 Git e documentação

- Repositório em `/opt/erp` **sem nenhum commit** na branch `master`, sem remote configurado, sem identidade Git configurada.
- 62 arquivos staged e 14 caminhos não rastreados (módulos, `spec.md`, `DECISIONS.md`, `OPEN_QUESTIONS.md`, assets do Filament); `.env` está ignorado e **não** rastreado.
- `vendor/` e `node_modules/` não rastreados.
- Documentação existente:
  - `spec.md` — contrato técnico v1.0 (stack, layout de balança, estoque);
  - `DECISIONS.md` — ADR-0001, ADR-0008 a ADR-0015;
  - `OPEN_QUESTIONS.md` — OQ-1 a OQ-15;
  - `AGENTS.md` e `CLAUDE.md` — idênticos, ainda são o texto padrão do Laravel Boost (não refletem o projeto);
  - `README.md` — README padrão do Laravel;
  - não existe pasta `docs/`.

### 14.7 Segurança e operação — lacunas encontradas

- `.env` local com `APP_ENV=local`, `APP_DEBUG=true`, `APP_LOCALE=en`; timezone da aplicação em `UTC`.
- Sem HTTPS; aplicação exposta em HTTP na porta 80 pela rede local (Docker contorna o UFW).
- `storage/`, `storage/logs/`, `storage/app/` e `bootstrap/cache/` com permissão `777`.
- `laravel.log` com ~286 KB e stack traces (efeito de `APP_DEBUG=true`).
- Credencial do PostgreSQL de desenvolvimento fixa no `docker-compose.yml`.
- Sem backup automatizado, sem health check monitorado, sem pipeline de deploy/rollback, sem repositório remoto privado, sem commits.
- Sem RLS, sem perfis/permissões, sem auditoria, sem testes de isolamento entre empresas além do teste de escopo do Estoque.

### 14.8 Matriz de compatibilidade com o Documento Mestre

| Tema | Documento Mestre | Existente no `/opt/erp` | Situação |
|---|---|---|---|
| Framework | Laravel 13 | Laravel 13.40.0 | ✅ Compatível |
| Banco | PostgreSQL | PostgreSQL 15.19 | ✅ Compatível — manter 15 na Fase 1 (Q-31); planejar upgrade 17/18 antes da produção |
| Cache/filas | Redis + Queues | Redis 7 configurado | ✅ Compatível |
| Interface | Filament 5 + Livewire 4 + Tailwind + Vite | Filament 3.3.57 + Livewire 3.8 + Tailwind 4 + Vite | ✅ **Resolvido (Q-24):** manter Filament e atualizar para Filament 5 + Livewire 4 |
| Autenticação | Sessão Laravel + login pelo painel Filament | Sessão via Filament, sem perfis/permissões | ⚠️ Parcial — manter login via Filament; implementar perfis/permissões |
| Multiempresa | Pivot `company_user`, perfil por empresa, empresa ativa | `users.company_id` (1 usuário → 1 empresa) | ✅ **Resolvido (Q-25):** adotar pivot `company_user`; refatorar Core/User na implementação |
| Multifilial | Requisito de longo prazo | Inexistente | ⚠️ Preparar (Q-03 pendente: entrar na fundação?) |
| Chaves primárias | UUID em todas as tabelas (Q-27 resolvida) | UUID em todas as tabelas | ✅ Compatível |
| Valores monetários | Centavos `bigInteger` (`*_cents`) (Q-26 resolvida) | `bigInteger` em centavos (`*_cents`) + `MoneyCast` | ✅ Compatível |
| Datas/horas | UTC (`timestamptz`) no banco, exibição `America/Sao_Paulo`; `date` para vencimentos | `timestampTz` em UTC | ✅ Alinhado |
| Nomes de tabelas de domínio | Inglês `snake_case` plural (Q-28 resolvida) | Inglês (`companies`, `products`, `stock_movements`) | ✅ Compatível |
| Módulos | Monólito modular | nwidart em `app/Modules` (Core, Estoque, Financeiro, OS, Fiscal) | ✅ Compatível |
| Escopo v1 | Foco em Financeiro e OS; Estoque mantido conforme Q-30 | Estoque já implementado e testado; Financeiro/OS só esqueletos | ✅ **Resolvido (Q-30):** manter Estoque; Financeiro e OS continuam prioridade |
| Perfis e permissões | `admin`, `gestor`, `financeiro`, `tecnico`, `leitura` + Policies | Não implementado; `spatie/laravel-permission` não instalado | ⚠️ Implementar na Fase 1 |
| Ambiente | Docker Compose (`/opt/erp`, PHP 8.4) (Q-29 resolvida) | Docker (`php:8.4-fpm-alpine`), host sem dev-box | ✅ Compatível — ambiente oficial |
| Produção | HTTPS, backups, deploy/rollback, monitoramento | Nada disso configurado; sem domínio | ⚠️ Fora da Fase 1 inicial |
| Documentação | Documento Mestre + ADRs + docs vivos | `spec.md`, ADRs parciais, README padrão, AGENTS padrão | ⚠️ Atualizar na Fase 1 |

### 14.9 Riscos e bloqueios

1. ~~**Sem commit inicial e sem repositório remoto**:~~ ✅ **Resolvido (Q-32):** identidade Git configurada, baseline commit `9515a9a` na branch `main` enviado ao repositório privado `asolracoliveira/ACOS-ERP` via deploy key SSH.
2. **Decisões de negócio remanescentes** (seção 11.4): ex. Q-03 `branches` na fundação, Q-05 geração automática da conta a receber, Q-07 numeração da OS, Q-10 armazenamento de anexos, Q-12/Q-13/Q-14 domínio e hospedagem. Devem ser decididas antes de cada módulo correspondente, mas não bloqueiam o início da fundação.
3. **Exposição em HTTP** na rede local e `APP_DEBUG=true` não podem ir para produção.
4. **Credencial fixa no compose** e usuário de banco com privilégios de dono precisam ser substituídos por segredos fora do Git e usuário de aplicação separado em produção.
5. **PostgreSQL 15**: suportado; manter na Fase 1 e planejar upgrade para 17/18 antes da produção.
6. **Atualização Filament 3.3 → 5**: mudança relevante (v3 → v4) coberta pelos testes do Estoque; fazer antes de novos módulos.

### 14.10 Decisões adicionais propostas para aprovação

| ID | Decisão | Recomendação |
|---|---|---|
| Q-24 | Interface administrativa: manter **Filament 3.3** ou migrar para Blade + Livewire 4 starter kit? | ✅ **Resolvido (24/12/2026):** manter Filament e atualizar para **Filament 5 + Livewire 4**; Registrar ADR e ajustar o Documento Mestre |
| Q-25 | Multiempresa: pivot `company_user` + perfil por empresa (Documento Mestre) ou `company_id` 1:1 (existente)? | ✅ **Resolvido (24/12/2026):** adotar pivot `company_user` com papel por empresa e empresa ativa; refatorar Core/User |
| Q-26 | Valores monetários: centavos `bigInteger` (existente) ou `DECIMAL(15,2)` (Documento Mestre)? | ✅ **Resolvido (24/12/2026):** manter centavos (`*_cents`, nunca float); Documento Mestre ajustado |
| Q-27 | Chave primária: UUID em todas as tabelas (existente) ou ID padrão com UUID pontual (Documento Mestre)? | ✅ **Resolvido (24/12/2026):** manter UUID em todas as tabelas |
| Q-28 | Nomes de tabelas/colunas de domínio: inglês (existente) ou português sem acentos (Documento Mestre)? | ✅ **Resolvido:** inglês `snake_case` plural, convenção Laravel/mercado (ver seção 14.12) |
| Q-29 | Ambiente oficial de desenvolvimento: Docker Compose do `/opt/erp` (PHP 8.4) ou criar Distrobox `dev-box`? | ✅ **Resolvido (24/12/2026):** Docker Compose (`/opt/erp`, PHP 8.4.29) como ambiente oficial; descartar a premissa do `dev-box` |
| Q-30 | Estoque já implementado: manter como base oficial mesmo estando fora do MVP original? | ✅ **Resolvido (24/12/2026):** manter e aproveitar; Financeiro e OS continuam prioridade |
| Q-31 | PostgreSQL 15: manter até produção ou planejar upgrade para 17/18? | ✅ **Resolvido (24/12/2026):** manter 15 na Fase 1; planejar upgrade para 17/18 antes da produção |
| Q-32 | Onde ficará o repositório Git privado? | ✅ **Resolvido (24/12/2026):** repositório privado `https://github.com/asolracoliveira/ACOS-ERP`, branch `main`, deploy key configurada no servidor; baseline commit `9515a9a` enviado |

### 14.11 Plano proposto para a Fase 1 (aguardando Q-32 e aprovação de início)

Todas as decisões da Fase 0 já aprovadas (Q-01, Q-24 a Q-32). Sequência proposta:

1. ~~Definir **Q-32** e configurar o repositório Git privado.~~ ✅ Concluído em 24/12/2026: baseline `9515a9a` na branch `main` em `asolracoliveira/ACOS-ERP`.
2. ~~Configurar identidade Git, criar o **primeiro commit** do estado atual (baseline sem alterar código) e configurar o remote privado.~~ ✅ Concluído.
3. ~~Subir o ambiente oficial via Docker Compose do `/opt/erp` e corrigir a linha de base: locale `pt_BR`, timezone `America/Sao_Paulo`, permissões de `storage`/`bootstrap/cache`, remover senha hardcoded do `docker-compose.yml` (usar `.env` não versionado), `APP_DEBUG=false` fora de desenvolvimento.~~ ✅ Concluído em 26/12/2026 — commit `785ba65`.
4. ~~Atualizar **Filament 3.3 → Filament 5 + Livewire 4**, adaptar resources do Estoque e rodar a suíte de testes (12 testes existentes + novos).~~ ✅ Concluído em 26/12/2026 — commit `f919653` (Filament v5.12.7, Livewire v4.4.13; 12 testes / 43 asserções passando).
5. ~~Refatorar o **Core** conforme Q-25: pivot `company_user` com papel por empresa, empresa ativa na sessão, perfis (`admin`, `gestor`, `financeiro`, `tecnico`, `leitura`) e Policies, auditoria inicial e testes de isolamento entre empresas.~~ ✅ Concluído em 26/12/2026 — commit `6a20789` (migração com backfill do usuário existente; `CompanyRole` enum; `CompanyUser` pivot UUID; Spatie/Shield adiados; `audit_logs` + trait `Auditable` + eventos de auth; 18 testes / 89 asserções).
6. ~~Estruturar autenticação/fundação no padrão Filament 5 + Laravel 13, com testes de login, logout, rate limit e rota protegida.~~ ✅ Concluído em 26/12/2026 — commit `37ceaa9` (login/logout/rate limit do Filament validados; rotas protegidas redirecionam para login; registro público ausente; usuário sem empresa ativa bloqueado; primeiro admin com senha via ambiente/aleatória; 25 testes / 141 asserções).
7. ~~Preparar configuração de produção (Release 0): health check `/up`, plano de backup/restauração e rollback, sem publicar módulos incompletos.~~ ✅ Preparação concluída em 26/12/2026 — commit `c96b53b` (runbook `docs/RELEASE_0.md`, `.env.production.example`, health check testado, `scripts/backup.sh`, `scripts/restore-db.sh`, README/AGENTS atualizados; backup e restauração validados em banco separado). Implantação real permanece pendente de domínio/hospedagem/credenciais.

**Status de execução (26/12/2026):** Fase 0 concluída; Fase 1 concluída no repositório (itens 1–7), com 26 testes / 142 asserções passando e Release 0 pronta para implantação quando o ambiente for definido. Próximo passo: definir Q-12/Q-13/Q-14 para deploy ou iniciar a Fase 2 (Empresas, usuários e segurança).

Nenhuma etapa acima será executada sem aprovação explícita.

### 14.12 Pesquisa — Adianti Framework x interface PHP/Laravel (24/12/2026)

**Pergunta:** o Adianti Framework serve para o ACOS-ERP? Faz sentido usá-lo junto com Laravel? Existe opção melhor de interface que funcione bem com PHP?

#### Adianti Framework — o que é e o que daria para aproveitar

- Framework PHP **full-stack brasileiro** da Adianti Solutions, criado em 2006/2008, voltado a sistemas de gestão. Versão atual **8.4** (dez/2025), compatível com PHP 8.5; versões 8.1+ exigem PHP 8.2.
- Traz componentes próprios: `TForm`, `TDatagrid`, `TCalendar`, Kanban, Gantt, relatórios, etiquetas, gráficos, notificações; ORM ActiveRecord próprio (`TRecord`), controle de acesso, logs, templates prontos, REST/SOAP e as ferramentas pagas de apoio (cursos, Studio/Creator).
- **Licença própria** ("Adianti Framework License 2.0"): open-source e gratuita, mas **não é MIT/LGPL**. Exige preservar avisos de copyright, declarar alterações, não usar o nome "Adianti" em produtos derivados e seguir condições para forks. Template e Tutor têm licenças separadas.
- **Não é uma biblioteca para Laravel**: é um framework concorrente, com autoloader, front controller, sessão, templates, ORM e UI próprios. No Packagist existem apenas pacotes auxiliares (`adianti/plugins`, `adianti/table-writers` etc.), não uma integração Laravel.
- **Uso junto com Laravel:** só faria sentido como duas aplicações separadas (ex.: Laravel como API/site e Adianti como painel admin), ou teria que ser escolhido um dos dois. Dentro do mesmo app significaria dois roteadores, duas camadas de autenticação/sessão, dois ORMs e dois ecossistemas de testes/UI.
- **O que daria para aproveitar:** apenas conceitos/recursos (formulários, datagrids, calendário, Kanban, permissões, relatórios), que o Filament já oferece ou cobre com plugins. Nenhum código do Adianti deve ser misturado ao ACOS-ERP.
- **Veredito:** **não adotar Adianti**. Trocar Laravel + Filament por Adianti significaria descartar o Laravel 13, o módulo Estoque já implementado e testado, migrations, testes e o ecossistema Laravel. Se um dia houver interesse em Adianti, seria um projeto novo, não uma integração.

#### Opções de interface PHP/Laravel (situação em dezembro/2026)

| Opção | Licença | Stack | Prós | Contras | Recomendação para o ACOS-ERP |
|---|---|---|---|---|---|
| **Filament 5** | MIT (grátis) | Livewire 4 + Alpine + Tailwind | Forms/tables/actions/widgets em PHP, multi-tenancy nativa, maior ecossistema de plugins (Shield 4.x para Spatie Permission), documentação, integração com Laravel Boost | Atualização v3 → v5 exige ajustes; round-trips Livewire não são ideais para UI offline/em tempo real | ✅ **Recomendado** — já usado no Estoque; subir para v5 enquanto há poucos resources |
| **Laravel Livewire Starter Kit + Flux UI** | MIT (kit); Flux: grátis limitado, Pro pago (não permitido em projeto open-source) | Livewire 4 + Tailwind + Flux | Oficial, controle total da UI, ideal para telas sob medida | Não traz admin/CRUD pronto; construir tabelas, permissões e telas do zero | Alternativa caso queiram UI totalmente sob medida |
| **Laravel Nova 5** | Comercial (US$ 99/projeto + renovações) | Inertia + Vue 3 | Acabamento, suporte first-party | Pago, customização em Vue, sem multi-tenancy nativa | Não recomendado agora |
| **Backpack 7** | Núcleo grátis; recursos PRO pagos | Blade + controllers | Simples e previsível, Blade/controller | Recursos avançados pagos; sem multi-tenancy nativa | Não recomendado agora |
| **Orchid 14** | Open-source | Blade + layouts/telas | Bom para telas muito customizadas | Comunidade menor | Não recomendado agora |
| **MoonShine 4** | MIT | Blade + Alpine + Tailwind | Leve e moderno | Comunidade menor | Não recomendado agora |

**Observação de versões:** o projeto remoto está em Filament **3.3.57** + Livewire **3.8.11**. A linha Filament 3 recebeu suporte ao Laravel 13 a partir da 3.3.54, mas está em fase de correções de segurança (correções de bugs encerradas em 1/8/2026). Filament 4 é mantido em paralelo (Livewire 3); Filament 5 (jan/2026, atual 5.12.7) usa Livewire 4 e é a linha indicada para projeto novo de longo prazo. O ACOS-ERP não foi para produção e tem apenas resources do Estoque, então o melhor momento para atualizar é agora.

**Recomendação:** manter **Filament** como interface administrativa e planejar o upgrade para **Filament 5 + Livewire 4**, com ADR própria e cobertura de testes do Estoque. Manter Laravel 13, PostgreSQL, Redis, Tailwind 4 e Vite. Não usar Adianti.

#### Decisões desta rodada

- **Q-01 resolvida:** nome definitivo **ACOS-ERP**.
- **Q-28 resolvida:** nomenclatura de banco segue as melhores práticas de mercado / convenção Laravel: tabelas em **inglês, `snake_case`, plural** (`companies`, `products`, `stock_movements`); chaves primárias `id`; chaves estrangeiras `<singular>_id` (`company_id`, `product_id`); pivot em ordem alfabética no singular (`company_user`); booleanos com prefixo `is_`/`has_` quando fizer sentido; timestamps `created_at`, `updated_at`, `deleted_at`; valores monetários em centavos com sufixo `_cents`; UUID como PK. As tabelas existentes já seguem esse padrão.
- **Q-24 resolvida (confirmada em 24/12/2026):** interface oficial **Filament 5 + Livewire 4**, com atualização a partir do Filament 3.3.57 existente. Manter Laravel 13, PostgreSQL, Redis, Tailwind 4 e Vite. Registrar ADR na Fase 1.

#### Fontes consultadas

- Adianti Framework — site oficial: https://adiantiframework.com.br/
- Adianti Framework — licença: https://adiantiframework.com.br/license
- Adianti Framework — changelog: https://adiantiframework.com.br/changelog
- Adianti Framework — notícias/releases: https://adianti.com.br/news
- Filament 5 — instalação: https://filamentphp.com/docs/5.x/introduction/installation
- Filament — compatibilidade de versões (matriz pública): https://filafly.com/guides/filament-version-compatibility
- Filament Shield: https://filamentphp.com/plugins/bezhansalleh-shield
- Laravel 13 — starter kits: https://laravel.com/docs/13.x/starter-kits
- Laravel Livewire Starter Kit: https://github.com/laravel/livewire-starter-kit
- Flux UI — licenciamento: https://fluxui.dev/terms

---

## 15. Histórico do documento

| Versão | Data | Alteração |
|---|---|---|
| 1.0 | 24/12/2026 | Consolidação dos dois documentos de origem, padronização do nome provisório ACOS-ERP, separação entre escopo v1 e evolução futura, unificação de stack/segurança/deploy/roadmap e inclusão da Fase 0 com diagnóstico via SSH |
| 1.1 | 24/12/2026 | Inclusão do Relatório da Fase 0 executado (ambiente local, servidor remoto, stack, banco, código existente, lacunas, matriz de compatibilidade, riscos, decisões Q-24 a Q-32 e plano proposto da Fase 1) |
| 1.2 | 24/12/2026 | Nome definitivo ACOS-ERP; Q-01 resolvida; Q-28 resolvida (nomenclatura em inglês snake_case plural); pesquisa Adianti Framework x opções de interface PHP/Laravel (seção 14.12) com recomendação Filament 5 + Livewire 4 |
| 1.3 | 24/12/2026 | Q-24 confirmada: stack oficial de interface Filament 5 + Livewire 4; atualização das seções de stack, autenticação, matriz de compatibilidade, decisões e histórico |
| 1.4 | 24/12/2026 | Q-25 a Q-31 confirmadas: pivot `company_user`, centavos `*_cents`, UUID como PK, Docker Compose como ambiente oficial, Estoque mantido, PostgreSQL 15 na Fase 1; nomes de tabelas e campos de domínio padronizados em inglês; Q-32 (URL do Git remoto) pendente |
| 1.5 | 24/12/2026 | Q-32 resolvida: repositório privado GitHub `asolracoliveira/ACOS-ERP`, deploy key SSH no servidor, baseline commit `9515a9a` enviado à branch `main`; Fase 0 totalmente concluída |
| 1.6 | 26/12/2026 | Fase 1 iniciada: linha de base de ambiente/segurança (`785ba65`) e atualização Filament 3.3 → 5.12 + Livewire 4 com resources do Estoque adaptados e testes passando (`f919653`); status de execução registrado na seção 14.11 |
| 1.7 | 26/12/2026 | Core refatorado (`6a20789`): pivot `company_user` com papel por empresa (`CompanyRole`), empresa ativa, Policies do Estoque, auditoria inicial (`audit_logs`/`Auditable`/eventos de auth) e testes de isolamento/permissões; decisões D-022 e D-023 registradas |
| 1.8 | 26/12/2026 | Autenticação/fundação validada (`37ceaa9`): testes de login, logout, rate limit (5 tentativas/min), rotas protegidas, bloqueio de registro público e empresa inativa; primeiro admin via seeder com credenciais de ambiente ou senha aleatória (`config/admin.php`); decisão D-024 registrada |
| 1.9 | 26/12/2026 | Release 0 preparada (`c96b53b`): runbook de produção, `.env.production.example`, health check `/up`, backup/restauração testados em banco separado, seeder de produção com dados de ambiente, README/AGENTS/CLAUDE atualizados; decisão D-025 registrada; Fase 1 concluída no repositório |
| 2.0 | 26/12/2026 | Replanejamento do ecossistema ACOS: ACOS-ERP (retaguarda) x ACOSped (operação food + cupom fiscal); foco atual do ERP em tema visual ACOS + cadastros (clientes, fornecedores, produtos) + financeiro; padronização futura do ACOSped documentada; decisões D-026 a D-030 (D-030: referências fiscais NFePHP/SPED-NFe para estudo futuro) |
| 2.1 | 27/12/2026 | Tema visual ACOS (`0b43990`) e cadastros base de clientes/fornecedores (`d686b39`) entregues com migrations, Models, Policies, auditoria e telas Filament; produtos já no Estoque; decisão D-031 registrada; próxima frente: financeiro |
| 2.2 | 27/12/2026 | Núcleo do Financeiro entregue (`3502be3`): plano de contas, contas financeiras/caixas, meios de pagamento, lançamentos eventual/recorrente/parcelado, baixas parciais/totais, cancelamento com histórico, Policies, auditoria e testes; decisão D-032 registrada; próxima frente: relatórios/dashboard financeiro |
| 2.3 | 27/12/2026 | Relatórios e dashboard financeiro entregues (`b942a1f`): página de relatórios com filtros de período/tipo/status, indicadores, fluxo previsto, por plano de contas, detalhamento e widget de resumo no dashboard; testes de consolidação e acesso por papéis; decisão D-033 registrada |
| 2.4 | 27/12/2026 | Ordem de Serviço e Chamados entregues (`a5a7bdf`): chamados, OS, itens, numeração por empresa, conversão, transições de status, Actions Filament, Policies, geração de conta a receber e testes; decisão D-034 registrada; anexos/impressão ficam pendentes |
| 2.5 | 27/12/2026 | Anexos e impressão da OS entregues (`5cf54cf`): tabela polimórfica de anexos com armazenamento privado, download autenticado, Policy e Relation Manager na OS; rota de impressão A4 da OS com itens, totais e assinaturas; decisão D-035 registrada; Q-08, Q-09 e Q-10 atendidas |
| 2.6 | 27/12/2026 | Design System da UI entregue (`a68522f`): direção App Shell + Minimalismo Suíço, tokens zinc/amber, Instrument Sans auto-hospedada, dashboard “Visão geral” com ações rápidas por papel e indicadores de operação, tabelas compactas com colunas secundárias ocultáveis, estados vazios contextuais, relatórios financeiros e login refinados, favicon; decisão D-036 e `design-system/acos-erp/MASTER.md` registrados |
| 2.7 | 27/12/2026 | Cadastros de vendedores e transportadoras entregues (`14ef9d1`): tabelas `sellers`/`carriers`, Models com normalização, Policies, auditoria, Resources Filament em Cadastros e testes; seletor de empresa oculto para usuário de empresa única e subtítulo do dashboard sem empresa (D-037 e D-038); 62 testes/505 asserções |
| 2.8 | 27/12/2026 | Cadastro de funcionários entregue (`2218b91`): tabela `employees`, Model com normalização/casts de data, Policy, auditoria, Resource Filament `/employees` em Cadastros (CPF, cargo, setor, admissão/demissão, endereço) e testes; decisão D-039 registrada; 66 testes/532 asserções |
| 2.9 | 27/12/2026 | Formulários de cadastro no estilo ACOSped entregues (`dc82786`): `CadastroForm` compartilhado em grade densa 12 colunas, ficha completa com código automático/manual, PF/PJ, RG, nascimento, gênero, contribuinte, inscrições, celular/WhatsApp, salário, CEP via ViaCEP, UF/município via IBGE, migrations, Enums, `LocationService`, `HasAutoCode`, testes; decisão D-040 registrada; 70 testes/621 asserções |
| 2.10 | 27/12/2026 | Lista de cadastros no padrão ACOSped entregue (`705677c`): `CadastroTable` com Código, Tipo PF/PJ, Cliente (fantasia PJ), CPF/CNPJ e Telefone formatados, Município-UF e ações em ícones; botões “Novo …”; decisão D-041 registrada; dois clientes de teste PF/PJ no banco local; 71 testes/648 asserções |
| 2.11 | 27/12/2026 | Resumo, busca ampliada e ações em massa em Clientes entregues (`19a7924`): cards Total/Ativos/Inativos, cabeçalho próprio com busca larga e Novo cliente, ações Ativar/Inativar no menu “Abrir ações”; decisão D-042 registrada; 72 testes/682 asserções |
| 2.12 | 27/12/2026 | Filtro reposicionado antes de Novo cliente e busca reduzida (`724c1af`): botão Filtrar com painel Tipo/Status/Registros, contador e limpeza; decisão D-043 registrada; 73 testes/707 asserções |
| 2.13 | 27/12/2026 | Botão “Alternar colunas” funcional entregue (`2da0868`): painel com todas as colunas de dados, alternância persistida via `tableColumns`, restaurar padrão e remoção do gatilho nativo da tabela; decisão D-044 registrada; 74 testes/725 asserções |
| 2.14 | 27/12/2026 | Reordenação de colunas por arrastar e setas entregue (`8e2adb9`): `x-sortable`, `reorderCustomerColumns`/`moveCustomerColumn`, `applyTableColumnManager(..., wasReordered: true)`, `reorderableColumns()`, restaurar padrão e persistência na sessão; decisão D-045 registrada; 75 testes/739 asserções |
| 2.15 | 27/12/2026 | Ordem padrão do sistema definida (`bcad347`): Cliente antes de Tipo nos cadastros de pessoas (Clientes, Fornecedores, Vendedores e Transportadoras); decisão D-046 registrada; 75 testes/739 asserções |
| 2.16 | 27/12/2026 | Descrição “Consulte e gerencie os clientes da empresa.” removida do cabeçalho de Clientes (`26dcf0c`); decisão D-047 registrada; 75 testes/740 asserções |
| 2.17 | 27/12/2026 | Título “Cadastro > Clientes” em linha única no mesmo tamanho do título anterior (`be270eb`); decisão D-048 registrada; 75 testes/741 asserções |
| 2.18 | 27/12/2026 | Cabeçalho de Clientes com breadcrumb “Cadastro › Clientes” no padrão do sistema e título grande “Clientes” abaixo (`f14a078`); decisão D-049 registrada; 75 testes/744 asserções |
| 2.19 | 27/12/2026 | Cabeçalho interno da tabela de Clientes removido (`1fb2c77`): sem “Lista de Clientes” nem instrução “Clique em Editar…” acima das colunas; decisão D-050 registrada; 75 testes/745 asserções |
| 2.20 | 27/12/2026 | Filtros de Município-UF e Bairro entregues em Clientes (`afca985`): seletores com opções distintas dos clientes da empresa, combinados com Tipo/Status/Registros e reset; decisão D-051 registrada; 75 testes/759 asserções |
| 2.21 | 27/12/2026 | Impressão da Ficha de Cadastro do cliente entregue (`4ae4c19`): botão “Imprimir / PDF” antes de Editar, rota autenticada com Policy, ficha A4 completa, código numérico na ficha e ação também na edição; decisão D-052 registrada; 78 testes/804 asserções |
| 2.22 | 27/12/2026 | Código interno do cliente tornado somente numérico no padrão `0001` (`b56ff9c`): geração automática, mutator normalizador, validação numérica no formulário, migration dos códigos existentes (`CLI-0001/0002` → `0001/0002`) e testes; decisão D-053 registrada; 79 testes/808 asserções |
| 2.23 | 27/12/2026 | Badges e título “Identificação” removidos da Ficha de Cadastro do cliente (`8db999b`); decisão D-054 registrada; 79 testes/812 asserções |
| 2.24 | 27/12/2026 | Cards Total/Ativos/Inativos integrados aos filtros de Clientes (`f9eb4cd`): respeitam Tipo, Município-UF, Bairro, busca e Registros, com Status fora do cálculo; decisão D-055 registrada; 80 testes/844 asserções |
| 2.25 | 27/12/2026 | Solicitação registrada para produção: documento de funcionalidades do sistema com linguagem explicativa e capturas de tela (seção 10.3, decisão D-056); nenhuma alteração de código |
| 2.26 | 27/12/2026 | Breadcrumb e botão primário “Salvar” nas páginas de criação dos cadastros (`9beefd3`); decisão D-057 registrada; 80 testes/848 asserções |
| 2.27 | 27/12/2026 | Botão “Salvar e criar outro” renomeado para “Salvar e inserir novo” nos cadastros (`70fbdac`); decisão D-058 registrada; 80 testes/848 asserções |
| 2.28 | 27/12/2026 | Página de criação de cliente com breadcrumb “Cadastro › Cliente novo” e título “Novo cliente” (`9f0995b`); decisão D-059 registrada; 80 testes/850 asserções |
| 2.29 | 27/12/2026 | Título da criação de cliente ajustado para “Novo Cliente” (C maiúsculo); decisão D-060 registrada; 80 testes/851 asserções |
| 2.30 | 27/12/2026 | Subheading “Preencha os dados e cadastre…” removido das páginas de criação dos cadastros; decisão D-061 registrada; 80 testes/852 asserções |
| 2.31 | 27/12/2026 | Texto de ajuda do Código do cliente removido da tela (`9989d45`) e regra registrada como conteúdo obrigatório do documento final junto com filtros e novas funcionalidades (seção 10.3, D-062); 80 testes/853 asserções |
| 2.32 | 27/12/2026 | Textos de ajuda de CEP e Município removidos dos formulários de cadastro; comportamento ViaCEP/IBGE registrado no conteúdo do documento final (seção 10.3, D-063); 80 testes/855 asserções |
| 2.33 | 27/12/2026 | Cabeçalhos de criação replicados para Fornecedores, Vendedores, Transportadoras e Funcionários, helper do Código removido também neles e menu Cadastros com Funcionários antes de Transportadoras (`9598a0d`); decisão D-064 registrada; 81 testes/872 asserções |
| 2.34 | 27/12/2026 | Tabela de Clientes compactada (linhas de ~81px para ~43px) e cabeçalhos alinhados com os valores das células (`d3667e9`); decisão D-065 registrada; 81 testes/872 asserções |
| 2.35 | 27/12/2026 | Layout da lista de Clientes replicado em Fornecedores, Vendedores, Transportadoras e Funcionários (`7362d9b`): cards integrados, busca, filtros adaptados (Fornecimento em Fornecedores; Cargo/Setor em Funcionários), Alternar colunas com reordenação, Ativar/Inativar em massa; decisão D-066 registrada; 84 testes/1046 asserções |
| 2.36 | 27/12/2026 | Lembrete registrado (seção 10.4, D-067): padrão obrigatório de códigos somente numéricos para Clientes, Fornecedores, Vendedores, Funcionários, Transportadoras, Produtos e Serviços; pendente conversão dos demais cadastros além de Clientes; nenhuma alteração de código |
| 2.37 | 27/12/2026 | Códigos numéricos aplicados a Fornecedores, Vendedores, Funcionários, Transportadoras e Produtos/SKU (`db7bd07`): geração automática, normalização, validação no formulário, migration dos dados existentes (`000018`) e testes; decisão D-068 registrada; 85 testes/1055 asserções |
| 2.38 | 27/12/2026 | Novo módulo **Vendas** (`30fa136`): Pedidos de venda com itens/negociação/prazos/forma de pagamento e conversão automática em Venda imutável ao confirmar; telas Filament, políticas e testes; decisão D-069 registrada; 88 testes/1141 asserções |
| 2.39 | 27/12/2026 | Pedidos de venda no layout padrão sem cards, status de Orçamento a Aprovado (9 valores, migration 000023), formulário em cartão único e botões Novo/Salvar/Salvar e inserir novo (`66350e7`); decisão D-070 registrada; 88 testes/1157 asserções |
| 2.40 | 27/12/2026 | Rótulos de meios de pagamento ajustados para “Cartão de Crédito” e “Cartão de Débito” (decisão D-071); 89 testes/1159 asserções |
| 2.41 | 27/12/2026 | Rótulo “Transferência Bancária” capitalizado nos meios de pagamento (decisão D-072); 89 testes/1159 asserções |
| 2.42 | 27/12/2026 | Corrigida unicidade de meios de pagamento: índice único parcial ignora excluídos logicamente e validação do formulário idem; PIX restaurado no banco local (`189283c`); decisão D-073 registrada; 90 testes/1163 asserções |
| 2.43 | 27/12/2026 | Meios de pagamento no layout padrão com cards, busca, filtros, colunas arrastáveis, bulk Ativar/Inativar e criação “Novo Meio de Pagamento”; tipo “Outro” renomeado para “Crediário” (`d64cc1d`); decisão D-074 registrada; 91 testes/1200 asserções |
| 2.44 | 27/12/2026 | Reordenação de meios de pagamento por arraste entregue (`e3d77b5`): botão Reordenar/Concluir ordem, posição persistida por empresa (`000026`), selects ordenados por posição; decisão D-075 registrada; 92 testes/1207 asserções |
| 2.45 | 27/12/2026 | Ações em massa de Meios de pagamento restauradas (`b0221f2`): barra de seleção visível com Abrir ações quando há linhas marcadas e gatilho nativo de reordenação oculto individualmente; decisão D-076 registrada; 92 testes/1207 asserções |
| 2.46 | 27/12/2026 | Barra de ações em massa alinhada à esquerda em todas as listas (padrão registrado no MASTER §5.16; `26a301c`); decisão D-077 incluída; 92 testes/1207 asserções |
| 2.47 | 27/12/2026 | “Alternar colunas” removido de Meios de pagamento e ordem configurada aplicada nos selects de meio de pagamento via `orderedOptions()` (`d11d0c9`); decisão D-078 registrada; 93 testes/1210 asserções |
| 2.48 | 27/12/2026 | Meios de pagamento padrão do sistema garantidos por empresa e protegidos (só ativar/inativar), personalizados ilimitados e tipos Vale Refeição/Vale Alimentação (`ab082b1`); decisão D-079 registrada; 94 testes/1238 asserções |
| 2.49 | 27/12/2026 | Meios de pagamento padrão liberados para editar/renomear/excluir e cadastrar novos livremente (`60d9638`); decisão D-080 registrada substituindo a proteção anterior; 94 testes/1236 asserções |
| 2.50 | 27/12/2026 | Tipo de meio de pagamento liberado como texto livre com sugestões (enum removido; migration 000028 converte rótulos; filtro dinâmico) (`e484bfe`); decisão D-081 registrada; 94 testes/1240 asserções |
| 2.51 | 27/12/2026 | Salvar e Cancelar em Meios de pagamento retornam diretamente à lista em 1 clique (`167d126`); decisão D-082 registrada; 94 testes/1240 asserções |
| 2.52 | 27/12/2026 | Sugestões de tipo de meio de pagamento trocadas para VR e Sodexo (migration 000029 converte tipos genéricos); decisão D-083 registrada; 94 testes/1236 asserções |
| 2.53 | 27/12/2026 | Meios de pagamento ganham Finalidade (Ambos/Recebimentos/Pagamentos) com filtro na lista, selects por direção e validação nas baixas e vendas; Cartão de Crédito incluído em pagamentos por padrão (`35590c1`); decisão D-084 registrada; 96 testes/1269 asserções |
| 2.54 | 27/12/2026 | Contas a pagar e receber padronizadas no layout padrão: cards Total/Em aberto/Vencidas, filtros Tipo/Status/Vencimento/Registros, colunas arrastáveis, ações por ícone, baixa com saldo padrão, formulário em cartão único e títulos dinâmicos; dashboard “Nova conta” (`d6d4f66`); decisão D-085 registrada; 98 testes/1378 asserções |
| 2.55 | 27/12/2026 | Contas a pagar e Contas a receber separadas em dois menus com recursos escopados, listas e formulários próprios no layout padrão (`43ca699`); D-086 registrada substituindo o menu combinado da D-085; dashboard com atalhos separados; 100 testes/1474 asserções |
| 2.56 | 28/12/2026 | Plano de contas Modelo B implantado: 7 tipos de conta, 330 contas padrão por empresa (todos os regimes, incluindo MEI, revenda de software, CLT/PJ, recorrência/locação futura), validação por direção e migration 000031 na ACOtech (`642a019`); D-087 registrada; SPED Fiscal anotado para a etapa do módulo Fiscal; 102 testes/3493 asserções |
| 2.57 | 28/12/2026 | Plano de contas padronizado no layout do sistema sem cards: header com busca “Código ou Nome”, filtros Tipo/Aceita lançamentos/Status/Registros, Alternar colunas, “Nova conta contábil”, tabela compacta com ações em ícones e formulário em cartão único (`93a056c`); D-088 registrada; 103 testes/3540 asserções |
| 2.58 | 29/12/2026 | Contas financeiras padronizadas no layout do sistema com cards Total/Ativas/Inativas, saldo atual calculado pelas baixas, vínculo opcional ao plano de contas (Ativo), formulário em cartão único e bloqueio de exclusão definitiva com baixas (`7b44b87`); decisões D-089 e D-090 (estudo de integração Banco Inter x Nubank) registradas; 104 testes/3608 asserções |
| 2.59 | 29/12/2026 | Pesquisa do Banco Cora registrada (D-091): API oficial com Integração Direta (OAuth2 + mTLS, plano Cora Pro R$ 44,90/mês, saldo/extrato/boletos/PIX QR/pagamentos/transferências) e modelo Parceria Cora para ERPs; comparativo Inter/Cora/Nubank atualizado |
| 2.60 | 29/12/2026 | Estudo completo de integrações bancárias e conciliação registrado em `docs/INTEGRACOES_BANCARIAS.md` (D-092): matriz de 15 instituições, arquitetura base plugável com conciliação, estratégia OFX/CSV + Inter direto + Open Finance por agregador + APIs de adquirentes sob demanda; sem código de integração ainda |
| 2.61 | 29/12/2026 | Decisões D-093 registradas: Open Finance/agregadores descartado; Cora mantido somente quando o cliente pagar Cora Pro; OFX/CSV como importação universal prioritária; Inter API direta como primeiro conector (integração sendo criada no Internet Banking Inter Empresas); estudo `docs/INTEGRACOES_BANCARIAS.md` atualizado |
| 2.62 | 29/12/2026 | Integração bancária entregue (D-094): enums, migration 000033 (`bank_connections`, `bank_statement_imports`, `bank_transactions`), conector Inter API com OAuth2+mTLS (saldo e extrato paginado, validado em produção com saldo R$ 494,60 e 5 lançamentos em 7 dias), importação OFX/CSV com deduplicação, conciliação com baixas financeiras e telas Conexões bancárias e Conciliação bancária no padrão visual (`63ce1c4`); 111 testes/3759 asserções |
| 2.63 | 29/12/2026 | Correção do botão Salvar na edição (D-095): Conexões bancárias, Contas financeiras, Plano de contas, Meios de pagamento e Contas a pagar/receber passam a redirecionar para a lista ao salvar (`eb1321f`); 112 testes/3790 asserções |
| 2.64 | 29/12/2026 | Catálogo global de Bancos entregue (D-096): 465 bancos da lista COMPE com 172 logos em `public/images/banks`, CRUD padrão com upload de logo e status Ativo/Inativo; Contas financeiras e Conexões bancárias usam seletor com logo exibindo somente bancos ativos e listas mostram o logo (`f6f3f5f`); 115 testes/3921 asserções |
| 2.65 | 29/12/2026 | Logos dos bancos ampliados (D-097): 26px nos seletores, 28px nas listas de Contas financeiras e Conexões bancárias, 32px no catálogo de Bancos e 72px na prévia da edição (`685327f`); 115 testes/3921 asserções |
| 2.66 | 29/12/2026 | Varredura oficial no BCB remove 23 instituições sem operação ativa do catálogo de Bancos (19 em liquidação extrajudicial, STN, FGC, A55 SCD e HSBC), restando 442 bancos e 167 logos (D-098, `275e14d`); migration 000036 aplicada; 115 testes/3927 asserções |
| 2.67 | 29/12/2026 | Curadoria do catálogo de Bancos para o público-alvo (comércio varejista) (D-099): 73 instituições ativas por padrão (30 bancos, 25 cooperativas incluindo Cresol/Sicoob/Sicredi, 15 IPs/fintechs, Cora, SumUp e Ton) e 369 inativas reativáveis; migration 000037 aplicada (`9a0b260`); 115 testes/3933 asserções |
| 2.68 | 29/12/2026 | Exclusão permanente das 369 instituições inativas do catálogo de Bancos (D-100, `5747b57`): restam 73 bancos ativos e 54 logos; migration 000038 aplicada; 115 testes/3934 asserções |
| 2.69 | 29/12/2026 | Relatório `docs/LOGOS_BANCOS_FALTANTES.md` criado com as 19 instituições ativas sem logo (18 cooperativas + Ton), sites oficiais do BCB, nomes de arquivo sugeridos e padrão do arquivo (PNG transparente 256×256 ou SVG) para busca manual (D-101) |
| 2.70 | 29/12/2026 | Logos dos bancos ampliados para 50 px em listas e seletores; prévia da edição mantida em 72 px (D-102, `472fa17`); 115 testes/3934 asserções |
| 2.71 | 29/12/2026 | Responsividade revisada (D-103, `59899be`): listas sem rolagem horizontal (nomes de bancos com quebra de linha e colunas por breakpoint), cabeçalho de lista adaptado ao celular e todas as tabelas em modo cartão via `stackedOnMobile()`; auditoria em 22 listas × 5 larguras sem scroll horizontal; 115 testes/3934 asserções |
| 2.72 | 29/12/2026 | Conteúdo em largura total em telas grandes (`->maxContentWidth(Width::Full)`, D-104, `cea2030`): remove o limite fixo de 1280 px, aproveita o espaço após a sidebar e exibe nomes longos de bancos em uma linha no desktop; 115 testes/3934 asserções |
| 2.73 | 29/12/2026 | Layout híbrido no celular (D-105, `eb14803`): cartões (`stackedOnMobile`) em 15 listas de cadastros/visão geral e rolagem horizontal interna em 7 listas densas (Contas a pagar/receber, Conciliação, Plano de contas, Movimentações, Vendas e Pedidos de venda), com tabela mínima de 640 px, rolagem touch e alvos de toque de 44 px; 115 testes/3934 asserções |
| 2.74 | 29/12/2026 | API oficial do C6 Bank confirmada e incluída no estudo (D-106): portal C6 Developers, OAuth2+mTLS, Saldo & Extrato, PIX/PIX Automático, Boleto/Bolepix, Checkout, C6 Pay, DDA e webhooks; candidato direto prioritário junto com Inter/Cora; `docs/INTEGRACOES_BANCARIAS.md` atualizado (seção 7.4) |
| 2.75 | 29/12/2026 | C6 Bank eleito prioridade para a próxima integração e Cora mantido atrás do C6 (D-107): roadmap de fases e enum `c6_api` previsto (`52208a1`); estudo `docs/INTEGRACOES_BANCARIAS.md` atualizado |
| 2.76 | 29/12/2026 | Estrutura da integração C6 Bank implementada (D-108, `98ceca4`): `C6BankClient` (OAuth2+mTLS, saldo e extrato em janelas de 30 dias), provedor `c6_api` disponível, credenciais no formulário, sincronização e banco C6 mapeado (`institution=c6`, migration 000039); aguardando conta/credenciais/homologação C6 para validação real; 117 testes/3983 asserções |
| 2.77 | 29/12/2026 | Adquirentes e Conciliação de cartões entregues (D-109, `436f583`): catálogo global com 12 adquirentes e logos (incluindo Bin e Clover), upload de logo, CRUD padrão; conciliação com cards Total bruto/taxas/líquido, tabela com logo, parcela e venda, filtros, Conciliar/Reabrir, Conciliar selecionados, Importar CSV, Gerar de vendas, formulário em cartão único e cálculo do líquido; migrations 000040/000041; 124 testes/4311 asserções |
| 2.78 | 29/12/2026 | Conciliação de cartões ajustada (D-110): removida a geração de vendas; CSV calcula a taxa real (inclusive por Valor Líquido) e compara com as taxas cadastradas no Adquirente; Adquirente ganha Código, Parcelamento/Limite de parcelas, Prazo de repasse, Bandeiras e Repeater de Taxas por tipo/faixa de parcelas (migrations 000042/000043); suíte 124 testes/4366 asserções |
| 2.79 | 29/12/2026 | Regra de quem paga a taxa (Estabelecimento absorve / Cliente repassa), limite de parcelas e geração automática da conciliação pelas vendas (D-111): Adquirente no pedido/venda para cartão, cálculo de absorção e repasse com bruto majorado, seção Conciliação de cartões na Venda; migrations 000044/000045/000046; 127 testes/4486 asserções |
| 2.80 | 30/12/2026 | Catálogo global de marcas de adquirentes (12 com logos) + adquirentes configurados por empresa, começando vazios; múltiplas instâncias da mesma marca (InfinityPay Tap/Link), apelido CSV e casamento por nome/apelido; migration 000047; 129 testes/4566 asserções (D-112) |
| 2.81 | 30/12/2026 | Catálogo global de bandeiras (American Express, Visa, Mastercard, Elo) com CRUD e multi-select nos adquirentes; PayPal pesquisado (instituição de pagamento/adquirente com APIs REST e relatórios) e incluído no catálogo de adquirentes como marca 13; migrations 000048/000049; 130 testes/4617 asserções (D-113) |
| 2.82 | 30/12/2026 | Logos das bandeiras e ampliação do catálogo para 22 bandeiras (American Express, Visa, Mastercard, Elo, Hipercard, Hiper, Diners Club, Cabal, Sodexo, Alelo, Pluxee, Ticket, VR, Ben, Up, GreenCard, Personal Card, Sênior, Pix, Apple Pay, Google Pay e Samsung Pay), com upload/prévia, logos 50 px nas listas e nos seletores; migration 000050; 130 testes/4694 asserções (D-114) |
| 2.83 | 30/12/2026 | Correções do catálogo de bandeiras (D-115, `2a2aa84`): logos normalizadas em PNG 256×256 e exibidas em quadrado 50 px com borda; Sênior substituída por Senff (código 018); Cabal com logo azul correta; Ticket com logo circular vermelha; busca case-insensitive e sem espaços (`samsungpay`, `pluxee`); migration 000051; 130 testes/4704 asserções |
| 2.84 | 30/12/2026 | Refinamento das 22 logos das bandeiras em PNG 512×512 quadrados (Samsung Pay, Apple Pay, Diners Club, Cabal, GreenCard, Ticket, Mastercard, VR, Ben etc.), caixa 50×50 px com padding 2 px e validação visual por screenshots das 3 páginas do catálogo em 1440 px; 130 testes/4748 asserções (D-116, `48b36ef`) |
| 2.85 | 30/12/2026 | Logo da Cabal centralizada no cartão azul e Sodexo (código 009) removida do catálogo de bandeiras (Pluxee assumiu a operação no Brasil; vínculos migrados para Pluxee); 21 bandeiras; migration 000052; 130 testes/4744 asserções (D-117, `c809e85`) |
| 2.86 | 30/12/2026 | Pedido de venda: diagnóstico de adquirentes ausentes (Empresa Demo com 0 configurados; catálogo tem 13 marcas; campo só aparece em Cartão de Crédito/Débito) e orientação no formulário para ativar em Financeiro › Adquirentes; 131 testes/4756 asserções (D-118, `b60f1b6`) |
| 2.87 | 30/12/2026 | Bandeira do cartão na Conciliação de cartões (D-119, `1f862db`): campo opcional no lançamento manual, coluna com logo 50 px na lista, filtro e busca por bandeira; CSV com coluna opcional Bandeira casando por nome/código/apelido (Visa, Master, 002, Amex) e erro para bandeira desconhecida; migration 000053 (`card_brand_id`); 132 testes/4787 asserções |
| 2.88 | 30/12/2026 | Bandeira do cartão no Pedido de venda e na Venda (D-120, `a25cb88`): campo opcional no pedido para Cartão de Crédito/Débito, migration 000054 (`card_brand_id` em `sales_orders` e `sales`), cópia para a Venda e para as parcelas geradas na Conciliação de cartões, limpeza ao trocar para forma não-cartão e exibição da Bandeira na Venda; 132 testes/4815 asserções |
| 2.89 | 30/12/2026 | PIX como tipo de taxa no Adquirente (Crédito/Débito/PIX da maquininha) e suporte a PIX na Conciliação de cartões (formulário manual, CSV, filtro e taxa prevista); 133 testes/4840 asserções (D-121, `043a626`) |
| 2.90 | 30/12/2026 | Taxas por bandeira no Adquirente com multi-seleção (vazio = todas; prioridade específica + fallback genérico), validação de sobreposição, botão/modal “Gerar parcelas (1x a 12x)” com mini-grade de taxas, bandeira obrigatória em venda no cartão e uso da bandeira na taxa prevista/geração automática; migration 000055; 136 testes/4925 asserções (D-122, `8343f5d`) |
| 2.91 | 30/12/2026 | Opções de “Quem paga a taxa?” simplificadas para Estabelecimento e Cliente (D-123, `ce8a9de`), mantendo a regra interna de absorção/repasse e o resumo Absorvida/Repassada; 136 testes/4925 asserções |
| 2.92 | 30/12/2026 | Mensagens de validação padronizadas em pt-BR com `lang/pt_BR` (validation/auth/passwords/pagination) e erro do Arquivo CSV “O campo Arquivo CSV é obrigatório.”; 137 testes/4934 asserções (D-124, `9aa626f`) |
| 2.93 | 30/12/2026 | Importação CSV mais tolerante (UTF-16, preâmbulo/cabeçalho em qualquer das 50 primeiras linhas, delimitador por amostragem, aliases extras, detecção de XLSX/XLS) e erro com cabeçalhos encontrados/separador detectado; 138 testes/4953 asserções (D-125, `0d4186e`) |
| 2.94 | 30/12/2026 | Importação do relatório nativo da InfinitePay (Data e hora, Meio - Meio/Bandeira/Parcelas, Valor/Líquido/Taxa Aplicada, Identificador, Status/Plano/Origem), adquirente opcional no modal com fallback para único ativo, Vencimento opcional (= Emissão), taxa negativa em valor absoluto e modelo padrão de CSV para download; 139 testes/4989 asserções (D-126, `bc0130b`) |
| 2.95 | 30/12/2026 | Comparação de taxas trata diferença de até R$ 0,01 (para cima ou para baixo) como arredondamento e exibe “Igual à prevista”; diferenças a partir de R$ 0,02 seguem como acima/abaixo; 140 testes/5006 asserções (D-127, `daab414`) |
| 2.96 | 31/12/2026 | Conciliação de cartões por venda (1 linha + agenda + Contas a Receber), planos de recebimento (Na hora/D+N dias úteis/Sem antecipação) com feriados nacionais, NSU/hora em Pedido/Venda/OS, casamento automático previsto × realizado (data/adquirente/bandeira/parcelas/bruto/líquido), Sem vínculo + vínculo manual sem duplicar, pendente até data prevista, relatório de conferência só previstos em CSV/Excel/OFX/PDF; 147 testes/5152 asserções (D-128, `993fad5`) |
| 2.97 | 31/12/2026 | Corrige relatório de conferência em branco: migration 000060 converte lançamentos legados em 1 linha por venda + agenda e CSV antigo em Sem vínculo; relatório lista somente previstos não realizados (exclui conciliados e sem vínculo); 147 testes/5154 asserções (D-129, `6bc8c90`) |
| 2.98 | 31/12/2026 | Rotina “Reabrir pedido para correção” (D-130, `b897a89`): desfaz venda, itens da venda, conciliação/agenda e títulos não baixados do Contas a Receber, devolve o pedido para Orçamento, permite corrigir valores e reconfirmar reaproveitando o número; bloqueia se conciliação realizada ou título baixado; ações na lista/edição do pedido e na Venda; 149 testes/5188 asserções |
| 2.99 | 31/12/2026 | Previsto de vendas no cartão calculado pelo total da venda e rateado nas parcelas no plano sem antecipação (corrige diferença de R$ 0,02 da Venda 3 por arredondamento acumulado); migration 000061 recalcula previstos existentes; 150 testes/5199 asserções (D-131, `279364e`) |
| 3.00 | 31/12/2026 | Corrige vencimentos do Contas a Receber: InfinitePay configurada D+1 dia útil, Venda 3 com 1 título de R$ 611,89 em 24/12/2026 (substitui 3 títulos errados), 1º vencimento/intervalo ocultos e não obrigatórios em planos Na hora/D+N dias úteis; 151 testes/5213 asserções (D-132, `13d498e`) |
| 3.01 | 31/12/2026 | Vendas confirmadas em Crediário e Boleto geram títulos no Contas a Receber (1 por parcela, rateio do total, vencimentos do pedido, conta 1.01.02.004); `sale_id` em `financial_entries` (migration 000062); reabertura remove os títulos via `sale_id`; 152 testes/5240 asserções (D-133, `1d6adfe`) |
| 3.02 | 31/12/2026 | Reformula Produtos (layout padrão, categoria/marca próprias, fornecedor, tipo Produto/Serviço, unidades/prateleira/número, margem/markup, estoque atual/baixo, ajuste rápido) e adiciona Controle de unidades/séries dentro do produto (ACOtech, condição, origem/NF, compra/garantia, localização, rastreamento, histórico, nova unidade e entrada em lote); oculta Armazéns/Números de série do menu e autopreenche itens de Vendas/OS; migrations 000063–000066; 159 testes/5443 asserções (D-134, `d2120fa`) |
| 3.03 | 31/12/2026 | Remove Produto/Serviço de Produtos (coluna `type` removida) e cria catálogo próprio de Serviços com itens de Vendas/OS; adiciona Categoria e Subcategoria hierárquicas com criação rápida no formulário de Produto e filtros na lista; amplia a Ficha da unidade com Custo, Observações e Trilha/linha do tempo de eventos; migrations 000067–000070; 160 testes/5539 asserções (D-135, `6dd8ee3`) |
| 3.04 | 31/12/2026 | Renomeia rótulo SKU para Código em Produtos (formulário, lista, busca), itens de Vendas/OS, Movimentações e Números de série; atributo interno `sku` preservado; 160 testes/5543 asserções (D-136, `0c4e2fa`) |
| 3.05 | 31/12/2026 | Reorganiza o cabeçalho do formulário de Produto conforme referência (Código | Código de barras | Ativo | Data cadastro; Código NCM | EX | CEST; Nome; Descrição) e adiciona o campo fiscal EX (`ncm_ex`, migration 000071); 160 testes/5548 asserções (D-137, `98976c0`) |
| 3.06 | 31/12/2026 | Reduz a largura dos campos Código (11rem), Código de barras (18rem) e Data cadastro (10rem) no formulário de Produto; placeholder do Código simplificado para “Automático”; 160 testes/5551 asserções (D-138, `b1fd93e`) |
| 3.07 | 31/12/2026 | Adiciona botão “Gerar código de barras” no campo Código de barras do Produto com EAN-8 interno sequencial (29XXXXX + dígito verificador, ex.: 29000012) via `ProductBarcodeService`; prepara o código para impressão de etiquetas; 161 testes/5566 asserções (D-139, `7b90df2`) |
| 3.08 | 31/12/2026 | Compacta o cabeçalho do Produto em uma linha: Código | Código de barras | Código NCM (8rem) | EX (4rem) | CEST (6rem) | Data cadastro | Ativo; reduz colunas/larguras e move Ativo para depois de Data cadastro; 161 testes/5569 asserções (D-140, `e64e2b4`) |
| 3.09 | 31/12/2026 | Remove campo/coluna EX (`ncm_ex`, migration 000072); cabeçalho do Produto fica Linha 1: Código | Nome | Código de barras | Data cadastro | Ativo; Linha 2: Código NCM | CEST; Linha 3: Descrição; 161 testes/5569 asserções (D-141, `41e2d95`) |
| 3.10 | 31/12/2026 | Renomeia campo Nome para Nome do Produto, amplia para 5 colunas e reduz Código para 1 coluna para o nome começar mais à esquerda; atualiza coluna/busca da lista; 161 testes/5570 asserções (D-142, `f742ffb`) |
| 3.11 | 31/12/2026 | Adiciona campo obrigatório Tipo no Produto (Produto simples, Produto com variações, Kit de produtos) antes do Código NCM; enum `ProductKind`, coluna `products.kind` (migration 000073, padrão simple nos existentes); 161 testes/5572 asserções (D-143, `512fee6`) |
| 3.12 | 31/12/2026 | Move Categoria para a Linha 2 entre Tipo e Código NCM (2 colunas, 16rem) e reequilibra Subcategoria/Marca/Fornecedor em 4 colunas cada; 161 testes/5573 asserções (D-144, `44679f7`) |
| 3.13 | 31/12/2026 | Adiciona gerenciador de categorias em modal (4 níveis, criar/editar/excluir inline, expandir/recolher, arrastar para reordenar/mover entre níveis via x-sortable, seleção define categoria e subcategoria no formulário); coluna `position` (migration 000074); 163 testes/5597 asserções (D-145, `354068d`) |
| 3.14 | 31/12/2026 | Move o campo Unidade para a Linha 2 após Categoria e antes do Código NCM (1 coluna, 10rem) e reequilibra Custo/Preço/Margem em 4 colunas cada; 163 testes/5597 asserções (D-146, `5b77269`) |
| 3.15 | 31/12/2026 | Move o campo Marca para a Linha 2 logo após Categoria e antes de Unidade (2 colunas, 16rem); Subcategoria e Fornecedor passam a 6 colunas cada; 163 testes/5597 asserções (D-147, `28f2de2`) |
| 3.16 | 31/12/2026 | Move Subcategoria para a Linha 2 logo após Categoria e antes de Marca (2 colunas, 16rem) com ajudante curta; Linha 2 completa Tipo | Categoria | Subcategoria | Marca | Unidade | Código NCM | CEST; 163 testes/5597 asserções (D-148, `9fb4aa0`) |
| 3.17 | 31/12/2026 | Reduz a largura máxima de Data cadastro de 10rem para 8rem, igual ao Código NCM; 163 testes/5599 asserções (D-149, `690d4e9`) |
| 3.18 | 31/12/2026 | Move Código NCM (8rem) e CEST (6rem) para a Linha 1 logo após Código de barras, lado a lado; Código de barras passa a 2 colunas e Data cadastro a 1 coluna (8rem), mantendo Nome com 5 colunas; 163 testes/5599 asserções (D-150, `14021d0`) |
| 3.19 | 31/12/2026 | Adiciona campo obrigatório Vender no e-commerce após Unidade na Linha 2 (Sim, liberado / Não, bloqueado; padrão bloqueado); coluna `sell_on_ecommerce` (migration 000075); 163 testes/5601 asserções (D-151, `21e081b`) |
| 3.20 | 31/12/2026 | Inverte o final da Linha 1: Ativo antes da Data cadastro, deixando a Data cadastro no fim da linha; 163 testes/5601 asserções (D-152, `3ee2f8a`) |
| 3.21 | 31/12/2026 | Exibe botão Composição de produtos e variações ao selecionar Produto com variações ou Kit de produtos; abre tela de CRUD de variações (código automático, código de barras, custo, preço, ativa) e de itens do kit (produto componente e quantidade); tabelas `product_variations`/`product_kit_items` (migration 000076); 165 testes/5647 asserções (D-153, `6a50a3b`) |
| 3.22 | 31/12/2026 | Transforma o botão Composição de produtos e variações em ícone dentro do campo Tipo (suffixAction iconButton com tooltip), sem texto visível, igual ao + da Categoria; largura do Tipo 16rem; 165 testes/5647 asserções (D-154, `c9b0f49`) |
| 3.23 | 31/12/2026 | Rebalanceia Linha 2: Tipo 3 colunas/20rem, Categoria/Subcategoria/Marca 2 colunas/16rem, Unidade 6rem e Vender no e-commerce 14rem mais à direita; 165 testes/5649 asserções (D-155, `630f621`) |
| 3.24 | 31/12/2026 | Padroniza grade/espaçamento do formulário de Produto: gutter 12px em todas as linhas, placeholders “Selecione”, remove ajuda da Subcategoria e reorganiza o bloco inferior em 4|4|4, 4|4|4, 6|6 e 4|4|4; prints antes/depois em Downloads; 165 testes/5649 asserções (D-156, `68614c7`) |
| 3.25 | 31/12/2026 | Remove todas as larguras máximas fixas do formulário de Produto; campos preenchem as células da grade de 12 colunas com gutter uniforme de 12px em 1600px e 1920px; prints finais em Downloads; 165 testes/5638 asserções (D-157, `bae3298`) |
| 3.26 | 31/12/2026 | Transforma Unidade em select cadastrável (tabela `product_units`, migration 000077, unidades padrão e criação rápida pelo “+” como Categoria/Marca); 166 testes/5662 asserções (D-158, `38397b8`) |
| 3.27 | 31/12/2026 | Centraliza toggle Ativo entre CEST e Data cadastro (`extraFieldWrapperAttributes` com grid centralizado) e usa select nativo na Unidade para manter “UN” em linha única com o botão “+”; print em `Downloads/produto-ativo-centralizado.png`; 166 testes/5662 asserções (D-159, `97a3158`, `ec0022b`) |
| 3.28 | 31/12/2026 | Unidade volta ao select estilizado do Filament com `selectablePlaceholder(false)` (sem botão de limpar e sem borda nativa), mantendo “UN” em linha única e o botão “+”; prints fechado/aberto em Downloads; 166 testes/5662 asserções (D-160, `17c97db`) |
| 3.29 | 31/12/2026 | Anula outline preto global dentro de `.fi-input-wrp` (foco único pelo anel do wrapper em inputs/textarea/selects) e compacta o campo Unidade (`acos-unit-field`) para “UN” em linha única em 1600px; print em `Downloads/produto-foco-campos-1600.png`; 166 testes/5662 asserções (D-161, `d1d98b7`) |
| 3.30 | 31/12/2026 | Move “Nova unidade” e “Entrada em lote” de `headerActions` para `toolbarActions` no Controle de unidades (o `header()` customizado dos cards ocultava as ações); reforça teste de renderização; print em `Downloads/produto-controle-unidades-botoes.png`; 166 testes/5665 asserções (D-162, `7a7b2e9`) |
| 3.31 | 02/01/2027 | Move o Controle de unidades para modal flutuante aberto pelo botão “Gerenciar unidades” ao lado do toggle, sem texto de ajuda e sem RelationManager inline; na criação salva e abre o modal; prints em Downloads; 168 testes/5689 asserções (D-163, `dbaa51b`) |

Os arquivos de origem permanecem como registro histórico. Em caso de divergência, prevalece este Documento Mestre, atualizado por decisão registrada em ADR ou nova versão deste documento.
