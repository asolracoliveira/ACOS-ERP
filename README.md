# ACOS-ERP

ERP modular da ACOtech, preparado para multiempresa e multifilial, em construção sobre Laravel 13 + Filament 5.

**Status:** Fase 0 e Fase 1 concluídas no repositório; **Design System da UI** definido (tema ACOS zinc/amber, fonte Instrument Sans auto-hospedada, dashboard Visão geral com ações rápidas, tabelas compactas, relatórios financeiros e login); **formulários e listas de cadastro no estilo ACOSped** (cartão único em grade densa, ficha completa PF/PJ, CEP via ViaCEP e UF/município via IBGE, colunas formatadas, botão “Novo …”, cards de resumo, busca ampliada, filtros (Tipo, Status, Município-UF, Bairro e Registros) com cards Total/Ativos/Inativos integrados e botão funcional “Alternar colunas” antes de Novo cliente, com reordenação das colunas por arrastar ou setas e ordem padrão Cliente antes de Tipo nos cadastros de pessoas); cadastros de clientes, fornecedores, vendedores, funcionários e transportadoras disponíveis — todos com listas no layout de Clientes (cards integrados, busca, filtros adaptados, colunas reordenáveis e Ativar/Inativar em massa); produtos disponíveis; **Vendas** disponível (Pedidos de venda com itens, prazos, parcelas, forma de pagamento e informações da negociação que viram Venda imutável ao confirmar); **Financeiro** disponível (plano de contas, contas financeiras, meios de pagamento, lançamentos, baixas, relatórios e resumo no dashboard); **Chamados e Ordem de Serviço** disponíveis (numeração por empresa, itens, status, geração de conta a receber, anexos privados e impressão da OS); **Clientes** com filtros por Município-UF/Bairro, colunas reordenáveis e impressão da Ficha de Cadastro em PDF e código interno numérico no padrão 0001 em todos os cadastros e no SKU de Produtos. Fiscal ainda é esqueleto.

## Documentação

- [Documento Mestre do Projeto](docs/ACOS-ERP_Documento_Mestre.md) — fonte da verdade para escopo, decisões (ADRs/Qs), segurança, roadmap e Fase 0.
- [Release 0 — runbook de produção](docs/RELEASE_0.md) — checklist, deploy, backup, restauração, rollback e health check.
- [Ecossistema ACOS](docs/ACOS_Ecossistema_Visao_e_Arquitetura.md) — fronteiras entre ACOS-ERP e ACOSped, fiscal e integração futura.
- [Padronização futura do ACOSped](docs/ACOSped_Padronizacao_Futura.md) — plano para migrar o ACOSped a Filament 5 + tema ACOS.

## Stack

- PHP 8.4 (container Docker `php:8.4-fpm-alpine`)
- Laravel 13 + Filament 5 + Livewire 4 + Tailwind CSS 4 + Vite
- PostgreSQL 15 + Redis 7
- Nginx 1.27 (Docker Compose)
- Testes: PHPUnit 12

## Ambiente local

O ambiente oficial é o Docker Compose do projeto (o host não precisa ter PHP, Composer, Node ou PostgreSQL instalados).

```bash
docker compose up -d
docker compose ps
```

O tema visual do painel (`resources/css/filament/admin/theme.css`) é compilado pelo Vite. Sempre que alterar CSS/JS ou em uma instalação nova, gere os assets com `npm install && npm run build` (no servidor sem Node, usar um container Node com o projeto montado, ex.: `docker run --rm -u 1000:82 -e HOME=/tmp -v /opt/erp:/app -w /app node:24-alpine sh -lc "npm install && npm run build"`).

Os comandos Artisan devem rodar como `www-data` para manter corretamente a posse dos arquivos de cache:

```bash
docker compose exec -u www-data app php artisan about
docker compose exec -u www-data app php artisan test
docker compose exec -u www-data app php artisan migrate --force
```

- Aplicação: `http://localhost` (ou IP do servidor)
- Painel: `/admin`
- Health check: `/up`

> O container `app` de runtime não inclui Composer nem Node. O Composer foi usado de forma temporária no container durante a atualização de dependências; em produção, instale/compile no build/CI.

### Configuração

- Copie `.env.example` para `.env` apenas em desenvolvimento e ajuste os valores localmente.
- Nunca versione `.env`, `.env.production` ou credenciais.
- Para produção, use `.env.production.example` como modelo e siga `docs/RELEASE_0.md`.
- O primeiro administrador é criado pelo `DatabaseSeeder` com `ACOS_ADMIN_EMAIL`/`ACOS_ADMIN_PASSWORD` (e, em produção, `ACOS_COMPANY_CORPORATE_NAME`/`ACOS_COMPANY_CNPJ`). Se a senha não for definida em desenvolvimento, uma senha aleatória é gerada e mostrada uma vez no console.

## Estrutura principal

```text
app/
├── Models/                    # User (auth, membros de empresas)
├── Modules/
│   ├── Core/                  # empresas, pivot company_user, papéis, auditoria
│   ├── Estoque/               # armazéns, produtos, lotes, séries, movimentações, balança Toledo
│   ├── Financeiro/            # esqueleto
│   ├── OrdemServico/          # esqueleto
│   └── Fiscal/                # esqueleto
├── Providers/Filament/        # painel admin (tenant Company)
database/                      # migrations, factories, seeders
docs/                          # Documento Mestre e runbook da Release 0
scripts/                       # backup.sh, restore-db.sh
tests/                         # Feature e Unit
```

## Papéis e isolamento

- O vínculo usuário-empresa fica em `company_user` com papel por empresa (`admin`, `gestor`, `financeiro`, `tecnico`, `leitura`).
- O painel Filament lista apenas empresas ativas em que o usuário é membro; acesso a tenant de outra empresa é bloqueado.
- Policies por módulo restringem operações por papel; a autorização é sempre validada no backend.
- O módulo Estoque registra auditoria em `audit_logs` (criação, alteração, exclusão) e eventos de login/logout/falha de login.

## Backup e restauração

```bash
# backup do banco + storage/app
BACKUP_DIR=/var/backups/acos-erp scripts/backup.sh

# restauração (exige confirmação explícita)
scripts/restore-db.sh /caminho/backup.dump --yes
```

Detalhes, cron, teste de restauração e rollback estão em [docs/RELEASE_0.md](docs/RELEASE_0.md).
