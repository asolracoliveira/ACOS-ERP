# SPEC — ERP Modular em PHP/Laravel
**Versão:** 1.0
**Status:** Contrato de implementação (fonte da verdade)

## 0. REGRAS PARA O AGENTE IMPLEMENTADOR
1. **NÃO invente** dependências, tabelas, rotas ou campos além do que está descrito aqui.
2. **NÃO assuma** decisões arquiteturais não listadas. Se algo faltar, pare e reporte em `OPEN_QUESTIONS.md`.
3. Siga a **ordem das fases** em §9. Não pule fases.
4. Nomenclatura: Tabelas em `snake_case` plural; Models em `PascalCase` singular; Rotas em `kebab-case`.
5. Todo campo monetário: `bigInteger` em centavos (sufixo `_cents`). Nunca float.
6. Todo campo de data/hora: `timestampTz` (UTC).

## 1. ESCOPO
Sistema ERP multi-empresa com módulos Financeiro (FIN), Estoque (STK), Ordem de Serviço (OS) e Fiscal (FIS).

## 2. STACK TRAVADO
PHP 8.4, Laravel 13.x, PostgreSQL 15, Redis 7, Filament 3, nwidart/laravel-modules, spatie/laravel-permission, maatwebsite/excel, nfephp-org/sped-nfe.

## 3. ARQUITETURA MODULAR
Cada módulo é um pacote nwidart/laravel-modules independente. Comunicação via Eventos e Contratos (Interfaces) em `app/Modules/Core/Contracts`.

## 9. FASES DE IMPLEMENTAÇÃO
- **Fase 0:** Fundação (Módulos + Filament + Multi-tenancy).
- **Fase 1:** Estoque.
- **Fase 2:** Financeiro.
- **Fase 3:** Ordem de Serviço.
- **Fase 4:** Boletos e conciliação.
- **Fase 5:** Fiscal (NFePHP).

## 10. INTEGRAÇÃO COM BALANÇAS

### 10.1 Escopo
A v1 suporta balanças Toledo por **exportação de arquivo texto** no formato `TXTITENS.TXT` (layout legado MGV5/MGV6, largura fixa). O envio do arquivo à balança é operacional: o arquivo é gravado em disco e importado pelo software da Toledo (MGV). Leitura de peso por rede é opcional e não faz parte do caminho crítico da v1.

### 10.2 Identificação de produtos pesáveis
- Nesta fase, produto pesável é aquele com `unit = 'kg'` (comparação case-insensitive). A lista de unidades pesáveis é configurável em `config('estoque.balanca.weighed_units')`.
- O campo de tipo do item (`T`) segue a tabela oficial Toledo: `0` = venda por peso, `1` = venda por unidade. Os tipos `2` a `5` do MGV7 (EAN-13 por peso, glaciado, drenado, EAN-13 por unidade) ficam fora da v1.
- **Convenção do cliente:** o código de 6 posições (`CCCCCC`) de um produto pesável começa com `2` (prefixo `2` + 5 dígitos). O prefixo não é exigência do layout Toledo; é uma regra de numeração adotada neste ERP.

### 10.3 Layout do `TXTITENS.TXT`
Cada linha tem **320 bytes** fixos, codificação ASCII e terminador `CRLF`. Não há cabeçalho.

| Campo | Bytes | Conteúdo | Origem |
| --- | ---: | --- | --- |
| `DD` | 2 | Código do departamento | `config('estoque.balanca.department')` (default `00`) |
| `EE` | 2 | Etiqueta configurada no departamento | `config('estoque.balanca.label')` (default `00`) |
| `T` | 1 | Tipo do item: `0` = venda por peso, `1` = venda por unidade | `unit` do produto |
| `CCCCCC` | 6 | Código do item | SKU numérico (fallback: barcode) |
| `PPPPPP` | 6 | Preço/kg ou preço/unidade, em centavos, inteiro | `products.price_cents` |
| `VVV` | 3 | Dias de validade (`000` a `999`) | `config('estoque.balanca.validity_days')` (default `000`) |
| `D1` | 25 | Descritivo, linha 1 | `products.name` (ASCII, maiúsculas) |
| `D2` | 25 | Descritivo, linha 2 (continuação) | `products.name` |
| `R1` | 50 | Informação extra/receita, linha 1 | Em branco na v1 |
| `R2` | 50 | Informação extra/receita, linha 2 | Em branco na v1 |
| `R3` | 50 | Informação extra/receita, linha 3 | Em branco na v1 |
| `R4` | 50 | Informação extra/receita, linha 4 | Em branco na v1 |
| `R5` | 50 | Informação extra/receita, linha 5 | Em branco na v1 |

**Regra do código:** para pesáveis, `CCCCCC = '2' + últimos 5 dígitos numéricos do SKU`, com zero à esquerda. Para unitários, `CCCCCC = últimos 6 dígitos numéricos do SKU`, com zero à esquerda. Produtos sem nenhum dígito no SKU/barcode são ignorados com aviso no console.

**Exemplo** (SKU `123`, pesável, preço R$ 45,90; separadores só para leitura):
```
DD EE T CCCCCC PPPPPP VVV D1........................ D2........................ R1..R5
00 00 0 200123 004590 000 QUEIJO MINAS              (25 espaços)              (250 espaços)
```

Fontes do layout: Central de Atendimento TOTVS (artigo 13269422458135, `TXITENS.txt`) e manual oficial Toledo MGV7 (`arquivos_de_cadastro.html`, arquivo `Itensmgv.txt`).

### 10.4 Geração e operação
Comando:

```sh
php artisan estoque:balanca:exportar
php artisan estoque:balanca:exportar --company=<uuid>
php artisan estoque:balanca:exportar --company=<uuid> --path=/caminho/de/saida
```

- Sem `--company`, exporta todas as empresas ativas; cada empresa recebe seu próprio diretório para não misturar tenants.
- Saída padrão: `storage/app/balanca/<company_uuid>/TXTITENS.TXT`.
- A escrita é atômica (`Filesystem::replace`), evitando que o MGV leia um arquivo parcialmente gravado.
- A lógica de formatação fica em `App\Modules\Estoque\Services\Balanca\TxtItensExporter`; o command apenas orquestra empresas e filesystem.

### 10.5 Leitura de peso via rede (opcional)
Quando o cliente optar por leitura online, a integração usa a biblioteca `alexcane/php-mettlertoledo` (MT-SICS sobre TCP/IP), atrás de um contrato do módulo (ex.: `ScaleReaderContract`) para não acoplar o Estoque à biblioteca. Requisitos: balança com interface Ethernet/RS-232 e o pacote instalado explicitamente no projeto. O caminho por arquivo continua sendo o padrão da v1.

## 11. MOVIMENTAÇÕES DE ESTOQUE (v1)

- **Registro:** entradas e saídas são gravadas em `stock_movements` pelo `App\Modules\Estoque\Services\Stock\StockMovementService` e pelo Resource "Movimentações" do Filament.
- **Saldo:** calculado por produto/armazém como `SUM(entradas) - SUM(saídas)`. Não há coluna de saldo persistida nesta fase (ADR-0015).
- **Saída:** rejeitada quando a quantidade supera o saldo disponível.
- **Lote/série:** se `products.manages_batches = true`, o lote é obrigatório; se `products.manages_serials = true`, a série é obrigatória. Movimentação com série exige quantidade `1`.
- **Status da série:** entrada marca `in_stock`; saída marca `sold`. `reserved` e `defective` são editáveis manualmente no CRUD de séries.
- **Fora da v1:** ajuste e transferência (constantes existem no model, mas o fluxo ainda não as aceita).
- **Consulta de saldo:** ação "Consultar saldo" na listagem de movimentações, informando armazém e produto.
