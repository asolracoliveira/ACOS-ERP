# Release 0 — Fundação segura e preparação de produção

**Projeto:** ACOS-ERP
**Status:** Preparação concluída no repositório; **implantação pendente** de domínio, hospedagem e credenciais reais.

Este documento é o runbook da Release 0. Ele descreve como validar, publicar, fazer backup, restaurar e reverter a fundação do ACOS-ERP sem publicar módulos de negócio incompletos.

---

## 1. Escopo da Release 0

Incluído na Release 0:

- Laravel 13 + Filament 5 + Livewire 4 + PostgreSQL 15 + Redis 7 em Docker Compose;
- login/logout nativos do Filament, sessão segura, rate limit de 5 tentativas/min por IP, registro público desativado;
- multiempresa com pivot `company_user` e papel por empresa (`admin`, `gestor`, `financeiro`, `tecnico`, `leitura`);
- Policies do módulo Estoque e auditoria inicial (`audit_logs`);
- módulo Estoque já implementado (produtos, armazéns, lotes, séries, movimentações, exportação Toledo);
- health check em `/up`;
- scripts de backup do PostgreSQL e de `storage/app` e restauração de banco;
- template de ambiente de produção `.env.production.example`.

Fora do escopo da Release 0:

- Financeiro, Ordens de Serviço e Fiscal (ainda apenas esqueletos);
- PDV, estoque completo, integrações fiscais, aplicativos mobile e SaaS;
- UI para gestão de usuários/empresas (faremos nas próximas fases).

---

## 2. Decisões de produção ainda pendentes

Nada é publicado antes de resolver estes pontos (ver seção 11.4 do Documento Mestre):

- domínio/subdomínio e DNS (Q-12);
- hospedagem/VPS e onde ficará o PostgreSQL (Q-13, Q-14);
- e-mail técnico/SMTP e destino externo dos backups (Q-16, Q-17);
- RPO/RTO e retenção de backups (Q-20);
- dados oficiais da primeira empresa/ACOtech e primeiro administrador;
- RLS do PostgreSQL (prevista como defesa adicional; ainda não implementada).

---

## 3. Checklist pré-deploy

### Código e ambiente

- [ ] `main` atualizada e sem alterações pendentes;
- [ ] `composer install --no-dev --prefer-dist --optimize-autoloader` executado no build/release;
- [ ] assets de frontend compilados (`npm ci && npm run build`) no build/CI quando aplicável;
- [ ] `php artisan test` passando (**25 testes / 141 asserções** na preparação);
- [ ] `php artisan about` confirmando `Environment: production`, `Debug Mode: OFF`, timezone `America/Sao_Paulo`, locale `pt_BR`.

### Servidor e banco

- [ ] VPS Linux com Nginx (ou proxy reverso) e HTTPS/TLS ativo para o domínio;
- [ ] document root apontando somente para `public/`;
- [ ] `APP_URL` com `https://` e `SESSION_SECURE_COOKIE=true`;
- [ ] PostgreSQL 15+ disponível apenas em rede privada, com banco e usuário exclusivos da aplicação;
- [ ] **pendência de hardening:** no compose atual o usuário do Postgres é o mesmo de bootstrap; em produção criar superusuário/bootstrap separado e usuário da aplicação sem privilégios de superusuário;
- [ ] Redis em rede privada (avaliar senha/ACL);
- [ ] `.env` de produção criado no servidor fora do Git, com permissões restritas (ex.: `640`, dono `erp`, grupo do processo PHP);
- [ ] `APP_KEY` única gerada para produção;
- [ ] `APP_ENV=production`, `APP_DEBUG=false`, `LOG_LEVEL=warning` ou superior;
- [ ] `.env.production.example` usado apenas como modelo.

### Segurança e operação

- [ ] primeiro administrador criado via `db:seed` com `ACOS_ADMIN_EMAIL`/`ACOS_ADMIN_PASSWORD`; nenhuma senha fixa versionada;
- [ ] seeder de produção exige `ACOS_COMPANY_CORPORATE_NAME` e `ACOS_COMPANY_CNPJ` (14 dígitos); em `local`, o seeder cria a Empresa Demo para desenvolvimento;
- [ ] `storage/` e `bootstrap/cache/` com permissão `775`/`664` (ou equivalente) e sem acesso público;
- [ ] logs graváveis e monitorados;
- [ ] backup automático agendado (seção 6) com retenção definida;
- [ ] restauração testada em banco separado (seção 7);
- [ ] `/up` monitorado externamente;
- [ ] plano de rollback conhecido (seção 8).

---

## 4. Variáveis de produção

Use `.env.production.example` como base no servidor de produção:

```bash
cp .env.production.example .env
chmod 640 .env
```

Preencha no servidor (nunca no Git, chat ou issues):

- `APP_KEY` — gere uma chave exclusiva:
  ```bash
  docker compose exec -u www-data app php artisan key:generate --show
  ```
  e cole o valor em `APP_KEY`.
- `APP_URL` — URL HTTPS final.
- `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` — credenciais exclusivas de produção.
- `MAIL_*` — dados SMTP quando o serviço de e-mail for definido.
- `ACOS_ADMIN_*` e `ACOS_COMPANY_*` — usados apenas no seed inicial.

> O `.env` de produção nunca deve ser copiado para desenvolvimento nem commitado. O `.gitignore` ignora `.env`, `.env.production` e `.env.backup`.

---

## 5. Primeiro deploy (quando o ambiente for definido)

O ambiente atual de desenvolvimento usa Docker Compose em `/opt/erp`. O fluxo abaixo é a referência para esse modelo; se a hospedagem escolhida for outra, adaptar mantendo as mesmas garantias.

```bash
cd /opt/erp

# 1. Atualizar código e dependências de produção (preferencialmente no build/CI)
git pull --ff-only
composer install --no-dev --prefer-dist --optimize-autoloader
npm ci && npm run build

# 2. Backup antes de qualquer migration
BACKUP_DIR=/var/backups/acos-erp scripts/backup.sh

# 3. Modo manutenção
docker compose exec -u www-data app php artisan down

# 4. Migrations (nunca migrate:fresh / db:wipe em produção)
docker compose exec -u www-data app php artisan migrate --force

# 5. Seed inicial apenas na primeira instalação (empresa + admin via environment)
docker compose exec -u www-data app php artisan db:seed --force

# 6. Otimizações e reinício de workers (se houver fila)
docker compose exec -u www-data app php artisan optimize
docker compose exec -u www-data app php artisan queue:restart || true

# 7. Voltar ao ar e validar
docker compose exec -u www-data app php artisan up
curl -fsS "$APP_URL/up"
```

Observações:

- O container `app` de runtime não possui Composer nem Node; instale/compile no build/CI ou use ferramentas temporárias fora do runtime.
- Não executar `php artisan storage:link` sem necessidade; links públicos só quando houver arquivos públicos.
- O scheduler só deve ser configurado quando houver tarefas agendadas.

---

## 6. Backup

Script: `scripts/backup.sh`

- gera dump do PostgreSQL em formato custom (`pg_dump -Fc`) via serviço `postgres`;
- gera arquivo `.tar.gz` de `storage/app` via container `app`;
- salva em `BACKUP_DIR` (padrão: `./backups`, fora do Git);
- retenção padrão de `RETENTION_DAYS=14` (configurável);
- opcionalmente criptografa com GPG se `BACKUP_GPG_RECIPIENT` estiver definido;
- permissões `umask 077` e arquivos `600`.

Uso manual:

```bash
cd /opt/erp
BACKUP_DIR=/var/backups/acos-erp scripts/backup.sh
```

Cron sugerido (ajustar horário e destino externo conforme RPO):

```cron
15 2 * * * cd /opt/erp && BACKUP_DIR=/var/backups/acos-erp scripts/backup.sh >> /var/log/acos-erp-backup.log 2>&1
```

O backup local não substitui cópia externa: sincronizar `/var/backups/acos-erp` para destino fora do servidor (quando definido) e testar restauração periodicamente.

---

## 7. Restauração

Script: `scripts/restore-db.sh`

- restaura um dump `.dump` (ou `.gpg` descriptografado com GPG) no banco do serviço `postgres` do Docker Compose;
- exige `--yes` porque substitui os objetos do banco de destino;
- aceita `--database=<nome>` para restaurar em um banco específico.

Fluxo de restauração (com aplicação em manutenção):

```bash
cd /opt/erp
docker compose exec -u www-data app php artisan down
scripts/restore-db.sh /var/backups/acos-erp/acos-erp-db-AAAAmmdd-HHMMSS.dump --yes
docker compose exec -u www-data app php artisan migrate --force
docker compose exec -u www-data app php artisan optimize
docker compose exec -u www-data app php artisan up
curl -fsS "$APP_URL/up"
```

Teste de restauração em banco separado (recomendado antes de produção e periodicamente):

```bash
cd /opt/erp

docker compose exec -T postgres sh -lc 'createdb -U "$POSTGRES_USER" acos_restore_test'
scripts/restore-db.sh backups/acos-erp-db-AAAAmmdd-HHMMSS.dump --database=acos_restore_test --yes

docker compose exec -T postgres sh -lc 'psql -U "$POSTGRES_USER" -d acos_restore_test -tAc "select count(*) from companies;"'

docker compose exec -T postgres sh -lc 'dropdb -U "$POSTGRES_USER" acos_restore_test'
```

Restauração de `storage/app`: extrair o `.tar.gz` correspondente no servidor com a aplicação em manutenção e conferir permissões.

---

## 8. Rollback

Toda release deve registrar commit/tag, migrations aplicadas e backup anterior.

1. Identificar o commit/tag anterior e o backup feito antes do deploy.
2. Colocar a aplicação em manutenção (`php artisan down`).
3. Restaurar o código: `git checkout <tag-ou-commit-anterior>` e reinstalar dependências do build anterior.
4. Avaliar migrations: só usar `php artisan migrate:rollback` se a reversão preservar dados. Em migrations destrutivas ou incertas, restaurar o dump anterior com `scripts/restore-db.sh`.
5. Limpar/otimizar caches: `php artisan optimize:clear && php artisan optimize`.
6. Voltar ao ar (`php artisan up`) e validar `/up`, logs e login.

Não usar `migrate:fresh`, `db:wipe`, `reset --hard` ou `DROP DATABASE` em produção.

---

## 9. Health check e monitoramento

- Endpoint público: `GET /up` → `200 OK` (rota nativa do Laravel).
- Monitorar externamente a cada 1–5 minutos quando o domínio estiver definido.
- Verificar logs da aplicação e dos containers (`docker compose logs app nginx postgres redis`).
- `APP_DEBUG=false` em produção; stack traces nunca devem ser exibidos ao usuário final.

---

## 10. Riscos e pontos em aberto

- **HTTPS/proxy:** o compose de desenvolvimento publica a porta 80 em HTTP; em produção é obrigatório colocar proxy reverso com TLS e restringir acesso direto ao container.
- **PostgreSQL 15:** suportado, mas planejar upgrade para 17/18 antes de produção ou logo após a Release 0.
- **Usuário PostgreSQL:** separar bootstrap/superuser do usuário da aplicação em produção.
- **Redis sem senha:** aceitável somente em rede Docker privada; revisar ACL/senha conforme infraestrutura.
- **RLS:** ainda não implementada; isolamento atual é garantido por Policies, tenancy do Filament e escopos de consulta testados.
- **Domínio, hospedagem, SMTP, RPO/RTO e destino externo de backup** ainda precisam ser definidos.
- **Módulos de negócio:** Financeiro, OS e Fiscal são apenas esqueletos; não publicar funcionalidades incompletas.
- **Documento Mestre:** versão vigente versionada em `docs/ACOS-ERP_Documento_Mestre.md`.

---

## 11. Critérios de aceite da Release 0

- [ ] deploy em ambiente de produção definido com HTTPS válido;
- [ ] `APP_ENV=production`, `APP_DEBUG=false`, cookies seguros e `SESSION_SECURE_COOKIE=true`;
- [ ] login/logout/rate limit funcionando em produção;
- [ ] `/up` respondendo 200 e monitorado;
- [ ] backup automático funcionando e restauração testada com sucesso;
- [ ] rollback documentado e ensaiado;
- [ ] nenhum segredo versionado, nenhum usuário demo/senha padrão em produção.
