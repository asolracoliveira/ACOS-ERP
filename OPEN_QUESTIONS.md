# OPEN_QUESTIONS — ERP Modular PHP/Laravel

## OQ-1 — Banco-alvo primário para boleto/conciliação v1
**Status:** 🟡 default-ativo
**Default proposto:** Bradesco (via sistem-atc/bank-sdk).

## OQ-2 — Município(s)-alvo para NFS-e v1
**Status:** 🟡 default-ativo
**Default proposto:** Nuvem Fiscal como adaptador primário.

## OQ-3 — Tipo de certificado digital (A1 vs A3)
**Status:** 🟡 default-ativo
**Default proposto:** A1 (arquivo .pfx criptografado).

## OQ-4 — Estratégia de multi-tenancy
**Status:** 🟡 default-ativo
**Default proposto:** Coluna company_id + Row Level Security (RLS) do Postgres.

## OQ-5 — Storage de XML e PDF fiscal
**Status:** 🟡 default-ativo
**Default proposto:** Local em storage/app/fiscal/ com FiscalStorageContract.

## OQ-6 — Regime tributário da primeira empresa cliente
**Status:** 🟡 default-ativo
**Default proposto:** Simples Nacional.

## OQ-7 — Uso do DFe.NET como backend fiscal alternativo
**Status:** 🟢 resolvido
**Resolução:** NFePHP é o backend fiscal único. DFe.NET rejeitado por workflow.

## OQ-8 — Schema da tabela `companies`
**Status:** 🟢 resolvido
**Resolução:** Schema fiscal completo: razão social, nome fantasia, CNPJ, IE, IM, contato, endereço, regime tributário e flag ativa (`is_active`).

## OQ-9 — Escopo da RLS do Postgres na Fase 0
**Status:** 🟢 resolvido
**Resolução:** Fase 0 cria `company_id` + trait `BelongsToCompany`; policies de RLS entram junto das tabelas de domínio (Fase 1+).

## OQ-10 — Schema das tabelas de Estoque
**Status:** 🟢 resolvido
**Resolução:** Schema aprovado: `warehouses`, `products`, `product_batches`, `product_serials` e `stock_movements`, com UUID, `company_id`, soft deletes, valores monetários em centavos e datas `timestampTz`.

## OQ-11 — Tipo das chaves primárias
**Status:** 🟢 resolvido
**Resolução:** UUID em `companies`, `users` e nas novas tabelas. `company_id` passa a ser `uuid` referenciando `companies.id`.

## OQ-12 — Como identificar produto pesável para a balança
**Status:** 🟡 default-ativo
**Default proposto:** `unit = 'kg'` (configurável em `estoque.balanca.weighed_units`). Confirmar com o cliente se o cadastro deve ganhar uma flag dedicada no futuro.

## OQ-13 — Origem dos campos sem cadastro no TXTITENS
**Status:** 🟡 default-ativo
**Default proposto:** departamento `00`, etiqueta `00` e validade `000`. O código de 6 posições vem dos últimos 5 dígitos do SKU para pesáveis (prefixo `2`) e dos últimos 6 dígitos para unitários; SKUs sem dígitos são ignorados. Confirmar a numeração real usada nas balanças do cliente.

## OQ-14 — Uso de `momenoor/filament-serial`
**Status:** 🟢 resolvido
**Resolução:** Pacote v1.0.0 declara `illuminate/contracts ^10|^11|^12`, incompatível com Laravel 13. Entrada de série normalizada nativamente no `ProductSerialResource` (ver ADR-0014).

## OQ-15 — Estados de `product_serials.status`
**Status:** 🟢 resolvido
**Resolução:** `in_stock` (Em estoque), `reserved` (Reservado), `sold` (Vendido) e `defective` (Defeituoso), editáveis no CRUD de séries. Entrada de estoque marca `in_stock`; saída marca `sold`.