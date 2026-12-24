# DECISIONS — Log de Decisões Arquiteturais (ADR)

## ADR-0001 — Framework e arquitetura modular
- **Status:** Accepted
- **Decisão:** Laravel 13 + Pacotes Atômicos (nwidart/laravel-modules).

## ADR-0008 — NFePHP como backend fiscal único da v1
- **Status:** Accepted
- **Decisão:** NFePHP é o único backend fiscal. Sem adaptador para DFe.NET, sem segundo runtime. O SefazGatewayContract isola testes.

## ADR-0009 — Layout físico e namespace dos módulos
- **Status:** Accepted
- **Decisão:** Os módulos do nwidart/laravel-modules ficam em `app/Modules/<Modulo>` com namespace `App\Modules\<Modulo>`, configurados em `config/modules.php` (`namespace` e `paths.modules`). O `app_folder` é vazio, de modo que o namespace do módulo mapeia para a raiz do diretório do módulo (ex.: `App\Modules\Core\Contracts` → `app/Modules/Core/Contracts`). Diretórios que contêm classes namespaced seguem a caixa do namespace (`Database/Seeders`, `Database/Factories`, `Tests`), exigência do PSR-4 case-sensitive do Linux.

## ADR-0010 — Base de multi-tenancy
- **Status:** Accepted
- **Decisão:** Cada registro de domínio pertence a uma empresa via `company_id` (FK para `companies`). Usuários também têm `company_id` (1 usuário → 1 empresa). O Filament 3 usa `Company` como tenant do painel `admin` (`ownershipRelationship: 'company'`). A trait `App\Modules\Core\Concerns\BelongsToCompany` fornece a relação e o scope `forCompany()`. RLS do Postgres fica para quando as tabelas de domínio forem criadas (Fase 1+).

## ADR-0011 — UUID como chave primária
- **Status:** Accepted
- **Decisão:** `companies`, `users` e todas as tabelas de domínio usam UUID como PK (`HasUuids`). `company_id` é `foreignUuid`. A conversão de `companies`/`users` foi feita nas migrations de fundação e o banco local recriado com `migrate:fresh --seed`.

## ADR-0012 — Filament dentro dos módulos
- **Status:** Accepted
- **Decisão:** Resources do Filament ficam em `app/Modules/<Modulo>/Filament/Resources` e são descobertos pelo painel `admin`. Relações do tenant `Company` para models de módulo são registradas no `boot()` do provider do módulo via `Model::resolveRelationUsing`, evitando que o Core dependa dos módulos de domínio.

*(Outros ADRs discutidos estão implícitos nestas decisões).*

## ADR-0013 — Integração com balanças Toledo
- **Status:** Accepted
- **Decisão:** A integração com balanças Toledo na v1 é feita por **arquivo texto** no formato `TXTITENS.TXT` (layout legado MGV5/MGV6, largura fixa de 320 bytes por linha, ASCII, terminador CRLF). O comando `estoque:balanca:exportar` gera o arquivo a partir dos produtos ativos de cada empresa em `storage/app/balanca/<company_uuid>/TXTITENS.TXT`. Preços são exportados em centavos (6 dígitos) e produtos pesáveis são identificados, nesta fase, por `unit = kg`. O campo de tipo do item segue a tabela oficial Toledo (`0` = venda por peso, `1` = venda por unidade); o **prefixo `2` no código de 6 posições** dos pesáveis é uma convenção do cliente, não uma exigência do layout. A **leitura de peso via rede** é opcional e isolada: quando habilitada, usa `alexcane/php-mettlertoledo` (MT-SICS sobre TCP) atrás de um contrato do módulo, sem tornar a biblioteca obrigatória no núcleo. O arquivo TXT permanece o caminho suportado na v1.
- **Consequências:** O layout é sensível a posição/encoding, então a geração é centralizada em `TxtItensExporter` e coberta por teste de largura fixa. Campos sem origem no cadastro (departamento, etiqueta e validade) usam defaults configuráveis em `config('estoque.balanca')` (config do módulo Estoque) e estão registrados em `OPEN_QUESTIONS.md`. O `Itensmgv.txt` do MGV7 (layout mais recente) fica para uma fase futura, quando o parque de balanças exigir.

## ADR-0014 — Número de série sem macro externa
- **Status:** Accepted
- **Decisão:** Não adotar `momenoor/filament-serial` no `ProductSerialResource`. O pacote v1.0.0 declara `illuminate/contracts ^10|^11|^12` e é incompatível com o Laravel 13 do projeto. A normalização da entrada é feita no próprio Resource: `trim`, conversão para maiúsculas, regex `[A-Za-z0-9._/-]` e unicidade por empresa.
- **Consequências:** Sem dependência extra e sem risco de conflito no `composer install`. Se o pacote publicar suporte ao Laravel 13, a substituição do campo por um macro fica restrita ao formulário do Resource.

## ADR-0015 — Movimentação de estoque com saldo calculado
- **Status:** Accepted
- **Decisão:** A v1 registra entradas e saídas em `stock_movements` e calcula o saldo por produto/armazém como `SUM(entradas) - SUM(saídas)`, **sem coluna de saldo persistida**. Saídas acima do saldo são rejeitadas. Produtos com `manages_batches`/`manages_serials` exigem lote/série; movimentação com série tem quantidade 1; entrada marca a série como `in_stock` e saída como `sold`. Ajuste e transferência ficam para a próxima fase (o schema suporta, mas o fluxo ainda não).
- **Consequências:** O saldo é sempre derivado do histórico, sem risco de divergência. As consultas usam os índices `warehouse_id/product_id` já existentes. Se o volume exigir, um saldo materializado pode ser adicionado depois sem alterar o contrato de `StockMovementService`.
