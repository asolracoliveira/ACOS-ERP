# Ecossistema ACOS — Visão, Fronteiras e Arquitetura

| Campo | Conteúdo |
|---|---|
| Status | **Aprovado com ajustes em 26/12/2026** — foco atual no ACOS-ERP; padronização do ACOSped documentada para o futuro |
| Data | 26/12/2026 |
| Documento irmão | `ACOS-ERP_Documento_Mestre.md` (detalha o produto ACOS-ERP) |
| Documento de padronização futura | `ACOSped_Padronizacao_Futura.md` |
| Projeto irmão | ACOSped (`Área de trabalho/ACOSped`) — sistema operacional para food/restaurantes |

> Este documento corrige uma lacuna de planejamento: os documentos originais do ACOS-ERP tratavam PDV, cardápio, cozinha, delivery e restaurantes como evolução futura do próprio ERP. Com o ACOSped já existindo e com identidade própria, o ecossistema passa a ter **dois produtos separados, com fronteiras claras e uma base comum**.

## Ajuste de foco — 26/12/2026

- **Foco principal atual: ACOS-ERP.** O desenvolvimento segue no ERP.
- **Frentes prioritárias do ERP:** tema visual ACOS no Filament 5 (em início) e, na sequência, **cadastro de clientes, fornecedores, produtos e financeiro** (além do Core multiempresa/autenticação já concluído).
- **ACOSped:** não iniciar a migração de camada de painel/CRUD agora. A padronização futura (Filament 5 + tema ACOS, preservando identidade e operação) fica registrada em `ACOSped_Padronizacao_Futura.md`; o ACOSped pode ser retomado depois quando o dono decidir.
- **Fiscal e integração:** as definições detalhadas (tipo de cupom fiscal, emissão de NF-e pelo ERP, spec de integração) ficam para fase futura; o módulo `Fiscal` do ACOS-ERP permanece congelado até decisão.
- **Empresas/usuários/papéis (Core admin):** CRUD aprovado anteriormente permanece no backlog de fundação; a prioridade funcional declarada pelo dono agora é cadastros (clientes, fornecedores, produtos) e financeiro.

---

## 1. Contexto e correção de rumo

O que estava implícito e agora fica explícito:

- **ACOS-ERP** é o ERP de retaguarda: modular, multiempresa/multifilial, voltado a gestão empresarial (incluindo empresas de food, mas não limitado a elas).
- **ACOSped** é o sistema operacional de restaurantes/food: multiempresa e enxuto, focado no dia a dia da operação e na emissão do cupom fiscal ao consumidor.
- Os dois pertencem à família **ACOS**, compartilham identidade visual e conceitos, mas continuam aplicações separadas com bancos separados.
- A identidade visual do ACOSped será portada primeiro para o ACOS-ERP (Filament 5). Depois o ACOSped será migrado de Blade/Alpine para Filament 5 usando o mesmo tema, reduzindo dois padrões de UI para um só.
- Integração futura entre os sistemas será por **API versionada + eventos**, nunca por banco compartilhado.

---

## 2. Produtos do ecossistema

| Dimensão | ACOS-ERP | ACOSped |
|---|---|---|
| Papel | Retaguarda / gestão empresarial (backoffice) | Operação de restaurante/food (frente de loja) |
| Público | ACOtech e pequenas/médias empresas; restaurantes como vertical via integração | Restaurantes, bares, lancherias, minimercados/padarias (food em geral) |
| Escopo central | Empresas/filiais, usuários/papéis, cadastros, estoque, financeiro, ordem de serviço/chamados (módulo opcional), fiscal de retaguarda, relatórios | Cardápio, mesas/comandas, PDV/balcão, cozinha (KDS), pedidos, delivery/retirada, cardápio público/QR, caixa, entregas, equipe/permissões, cupom fiscal ao consumidor |
| Fora do escopo | Salão, mesas, KDS, cardápio digital, delivery e PDV operacional (pertencem ao ACOSped) | Contas a pagar/receber, plano de contas, folha, OS/chamados, contabilidade e gestão financeira completa (pertencem ao ERP) |
| Multiempresa | Sim, por pivot `company_user` com papel por empresa; multifilial preparado | Sim, mas a base atual precisa ser endurecida (multiempresa frágil conforme `MODELO-DADOS.md`) |
| Stack atual | Laravel 13, Filament 5, Livewire 4, Tailwind 4, PostgreSQL 15, Redis 7, Docker Compose | Laravel 13, Blade, Alpine.js, Tailwind 4, MariaDB 10.6 (ambiente local em Distrobox) |
| Stack alvo | Manter Laravel 13 + Filament 5 + PostgreSQL; tema visual do ACOSped | Migrar UI para Filament 5 com o tema ACOS; decidir banco definitivo (PostgreSQL recomendado); manter operação rápida/offline do PDV |
| Estado | Fase 0 concluída; Fase 1 concluída no repositório (Core multiempresa, auth, auditoria, Release 0 preparada); Estoque implementado; Financeiro/OS/Fiscal esqueletos | Fases 0–5 funcionais; Fase 6 (produtos, estoque e fiscal) e Fase 7 (configurações/salão) em andamento; migração de UI ainda não iniciada |

### 2.1 O que une os produtos

- Marca ACOS e **design system compartilhado** (paleta zinc + amber, Instrument Sans, sidebar escura, topbar, cards `rounded-2xl`, login em tela dividida).
- Stack alvo comum: Laravel 13, PHP 8.4+, Filament 5, Livewire 4, Tailwind 4.
- Convenções de engenharia: multiempresa, segurança, auditoria, testes, nomenclatura de banco (inglês `snake_case` plural, UUID, centavos `_cents`).
- Contrato futuro de integração (API/eventos) documentado em spec própria antes de implementar.

### 2.2 O que NÃO deve ser duplicado

- Emissão de cupom fiscal no PDV: **somente ACOSped**.
- Contas a pagar/receber, plano de contas e lançamentos financeiros completos: **somente ACOS-ERP**.
- Cadastro/controle completo de estoque, compras e inventário: **ACOS-ERP** (ACOSped mantém apenas o mínimo para baixa de venda/ficha técnica, se necessário).
- OS/chamados e equipamentos: **ACOS-ERP** (módulo opcional; não faz parte do foco food do ACOSped).

---

## 3. Fronteira fiscal (proposta a confirmar)

Ponto crítico para não construir duas vezes a mesma coisa:

| Responsabilidade | Proposta |
|---|---|
| Emissão de **cupom fiscal ao consumidor** (NFC-e / CF-e, certificado A1, contingência, impressão/QR) | **ACOSped**, no ponto de venda, porque precisa responder mesmo com Internet instável |
| Cadastro fiscal dos produtos (NCM, CFOP, CST/CSOSN, IBS/CBS), configuração tributária da empresa e certificado | Compartilhado por integração: ERP pode ser mestre para configuração; ACOSped mantém cópia local para emitir |
| NF-e de entrada de fornecedor, apuração, relatórios e documentos fiscais consolidados | **ACOS-ERP** (módulo Fiscal de retaguarda) |
| Documentos emitidos pelo PDV (XML/protocolo/status/cancelamentos) | Enviados do ACOSped ao ACOS-ERP via API/eventos para consolidação e relatórios |

Decisões ainda em aberto:

- **FA-01:** qual documento exatamente o cliente chama de “cupom fiscal”: NFC-e (modelo 65), CF-e/SAT, ou os dois conforme UF/equipamento? Confirmar com contador/UF de atuação.
- **FA-02:** o ACOS-ERP deve emitir NF-e (venda B2B) ou apenas receber XML de entrada/apuração/relatórios na primeira versão?
- **FA-03:** ACOS-ERP guardará configuração fiscal mestre para o ACOSped consumir, ou cada um terá configuração própria sincronizada?

Enquanto FA-01..03 não forem decididas, o esqueleto `Fiscal` do ACOS-ERP fica congelado e o ACOSped não deve expandir fiscal além do mínimo planejado.

**Referências de estudo (anotadas pelo dono):**

- `nfephp-org/nfephp` — https://github.com/nfephp-org/nfephp — repositório legado; o próprio projeto informa que está **descontinuado** e indica a biblioteca `sped-nfe`.
- `nfephp-org/sped-nfe` — https://github.com/nfephp-org/sped-nfe — biblioteca PHP atual indicada para estudo/implementação futura de NF-e/NFC-e no ACOS-ERP (avaliar versão, licença e compatibilidade com PHP 8.4 na fase fiscal).

---

## 4. Integração futura ACOS-ERP ⇄ ACOSped

Premissas:

- Aplicações **separadas**, bancos **separados**, sem replicação direta de PostgreSQL/MariaDB.
- ACOS-ERP é o **backoffice central**; ACOSped é a **operação**. Nenhum é subordinado ao outro em disponibilidade: o PDV precisa operar offline.
- Integração por **API versionada + eventos de negócio com outbox/idempotência**, reutilizando as ideias já aprovadas no Documento Mestre para PDV híbrido.
- Nada de integração implementada antes de uma **spec de integração** própria.

Direções iniciais (a detalhar na spec):

| Fluxo | Direção | Exemplos |
|---|---|---|
| Master data de empresa/estabelecimento | ACOS-ERP → ACOSped | IDs externos, CNPJ, razão social, endereço fiscal |
| Produtos e regras fiscais | ACOS-ERP → ACOSped (ou mestre definido na spec) | produto, NCM/CFOP/CST, preço/custo, unidade |
| Vendas, pedidos, pagamentos | ACOSped → ACOS-ERP | totais por meio de pagamento, itens, caixa |
| Documentos fiscais emitidos | ACOSped → ACOS-ERP | chave/XML/protocolo/status de NFC-e, cancelamentos |
| Movimentação de estoque/insumos | ACOSped → ACOS-ERP (se o PDV controlar baixa) | baixa de venda, ficha técnica/insumos |
| Cadastro de clientes | Definir mestre na spec | cliente do delivery/PDV x cliente do ERP |

Questões para a spec de integração (não decidir agora):

- mapeamento de IDs externos entre sistemas;
- autenticação (tokens por empresa/dispositivo, escopo e revogação);
- idempotência, retentativas, ordenação e resolução de conflitos;
- o que é offline-first e o que é online-only;
- quem é mestre de cada entidade;
- tratamento de multiempresa e filial nos dois lados.

---

## 5. Design system e padronização de UI

- **Decisão confirmada pelo dono:** manter a **Opção A** — usar o visual do ACOSped como base do tema do ACOS-ERP em Filament 5, e depois migrar o ACOSped para Filament 5 com o mesmo tema.
- O que será portado do ACOSped:
  - Instrument Sans;
  - paleta `zinc` (fundo/sidebar/textos) + acento `amber`;
  - sidebar escura 16rem com grupos, item ativo e card de usuário;
  - topbar sticky com empresa, título e ações;
  - cards `rounded-2xl`, botões/inputs arredondados, badges de status;
  - login em tela dividida (lado escuro institucional + formulário).
- Ordem de implantação:
  1. **ACOS-ERP** recebe o tema no painel Filament 5 (e login customizado), já junto do CRUD de Empresas, Usuários e Papéis;
  2. validamos o tema no ERP;
  3. **ACOSped** inicia então a migração de Blade/Alpine para Filament 5 + tema ACOS (projeto separado, com backup/Git antes — o diretório atual não está sob Git);
  4. só depois extrair tokens/componentes compartilhados, se fizer sentido (pacote ou repositório de design), sem mono-repo prematuro.
- Efeitos/scripts do ACOSped não serão copiados para o ERP: o Alpine do ACOSped implementa carrinho, PDV, cozinha e cadastro de endereço; no ERP, o Alpine continua apenas como comportamento local dentro do Filament. Telas operacionais de PDV continuam no ACOSped.

---

## 6. Roadmap reestruturado

### Etapa A — Aprovar esta reestruturação (agora, sem código)

- Confirmar fronteiras, fiscal (FA-01..03) e prioridades deste documento.
- Atualizar o Documento Mestre do ACOS-ERP (versão 2.0) e registrar as decisões de ecossistema.
- Registrar que o ACOSped terá documento de arquitetura/roadmap próprio alinhado a esta visão (antes de migrar UI).

### Etapa B — ACOS-ERP: tema ACOS + Core CRUD

- Tema Filament 5 com identidade ACOSped (base do design system).
- CRUD de **Empresas**, **Usuários** e **gestão de papéis** por empresa, com Policies, isolamento e auditoria.
- Testes de UI/CRUD/permissões; atualizar Documento Mestre.

### Etapa C — ACOS-ERP: módulos de negócio

- Definir prioridade com o dono do produto:
  - **C1:** Cadastros essenciais → Financeiro → OS/Chamados (retomada do roadmap original);
  - **C2:** Cadastros → Estoque/custos/fichas técnicas/vertical food → Fiscal de retaguarda → integração ACOSped.
- Estoque já está implementado e permanece; Financeiro/OS/Fiscal continuam esqueletos até a priorização.

### Etapa D — ACOSped: Filament + tema + fiscal cupom

- Projeto separado (backup + Git desde o primeiro passo).
- Migrar UI para Filament 5 e tema ACOS; endurecer multiempresa; documentar arquitetura do ACOSped.
- Concluir emissão de cupom fiscal (NFC-e/CF-e definido em FA-01) e manter o recorte enxuto de operação.

### Etapa E — Integração ACOS-ERP ⇄ ACOSped

- Escrever `SPEC_INTEGRACAO` antes de qualquer código: contratos, eventos, auth, idempotência e mapeamento.
- Implementar sync incremental por empresa; monitorar filas e falhas.
- Testes de integração e simulação offline/retorno de conexão.

---

## 7. Riscos e cuidados

1. **Duplicação fiscal:** ACOSped emitindo cupom e ACOS-ERP criando um módulo Fiscal concorrente. Mitigação: fronteira da seção 3 e congelar o Fiscal do ERP até decisão.
2. **Duplicação de estoque/caixa:** ACOSped e ERP mantendo controles paralelos. Mitigação: ACOS-ERP é dono do estoque/financeiro completo; ACOSped controla apenas o mínimo operacional.
3. **Migração do ACOSped sem rede de segurança:** o diretório atual do ACOSped não está sob Git. Antes de qualquer migração de UI: backup, inicialização de Git e branch.
4. **Misturar os projetos no mesmo repositório/aplicação cedo demais:** aumenta acoplamento. Mitigação: dois apps separados, contrato de API antes de compartilhar código.
5. **Fila/fuso de tarefas e integração online:** PDV precisa continuar vendendo sem internet; contrato de sync precisa prever outbox e conflitos.
6. **Escopo do ERP aberto demais:** priorizar módulos por valor; não iniciar Financeiro/OS/Fiscal em paralelo sem decisão.

---

## 8. Resumo das decisões

| ID | Decisão | Status |
|---|---|---|
| E-01 | Dois produtos separados (ACOS-ERP e ACOSped), bancos separados, identidade ACOS comum | Proposto |
| E-02 | ACOS-ERP = ERP modular de retaguarda; ACOSped = operação food enxuta | Proposto |
| E-03 | ACOSped emite cupom fiscal ao consumidor; ACOS-ERP faz retaguarda fiscal/relatórios | Proposto — detalhes FA-01..03 a confirmar |
| E-04 | Design do ACOSped portado para tema Filament 5: primeiro no ACOS-ERP, depois no ACOSped (Opção A) | Confirmado pelo dono |
| E-05 | Integração futura por API versionada/eventos, sem banco compartilhado | Proposto |
| E-06 | Ordem de execução: aprovar planejamento → ACOS-ERP tema + Core CRUD → módulos ERP → ACOSped Filament/fiscal → integração | Proposto |

### Perguntas para fechar o replanejamento

1. **FA-01:** “cupom fiscal” = NFC-e, CF-e/SAT ou os dois? Qual UF/contador vai validar?
2. **FA-02:** ACOS-ERP na primeira fase fiscal só recebe/apura XML ou também emite NF-e?
3. **Prioridade do ERP após Core CRUD:** manter **Financeiro → OS/Chamados** (ideia original da ACOtech) ou priorizar uma trilha food/estoque/custos + fiscal?
4. **ACOS-ERP:** módulo OS/Chamados continua no escopo do produto ou fica opcional/vertical de serviços, fora do foco food?
5. **ACOSped:** banco definitivo será PostgreSQL (recomendado para padronizar) ou mantém MariaDB na migração para Filament?
