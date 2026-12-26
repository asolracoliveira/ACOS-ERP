# ACOS-ERP — instruções para agentes de IA

Repositório do ERP próprio da ACOtech. Antes de qualquer alteração, leia `docs/ACOS-ERP_Documento_Mestre.md` (fonte da verdade) e, para deploy/backup, `docs/RELEASE_0.md`.

## Ambiente

- **Runtime oficial:** Docker Compose do projeto (`docker compose up -d`), container `app` com PHP 8.4. O host não precisa ter PHP/Composer/Node/PostgreSQL.
- **Artesanato/Testes:** executar sempre como `www-data` para preservar permissões dos caches:
  - `docker compose exec -u www-data app php artisan test`
  - `docker compose exec -u www-data app php artisan migrate --force`
  - `docker compose exec -u www-data app php artisan about`
- **Formatação:** `docker compose exec -u 1000:82 -e HOME=/tmp app php vendor/bin/pint ...`
- **Composer:** não está no container de runtime; usar de forma temporária (ex.: `composer.phar` em `/tmp` no container) ou no build/CI. Não instalar pacotes no sistema hospedeiro sem autorização.
- **Git:** repositório privado `https://github.com/asolracoliveira/ACOS-ERP`, branch `main`. Não commitar `.env`, segredos, `vendor/` ou `node_modules/`.

## Regras obrigatórias

- Responder em português do Brasil; UI em pt-BR; timezone `America/Sao_Paulo`; locale `pt_BR`.
- Não usar `sudo`, não alterar versões de PHP/PostgreSQL/Node/Docker sem autorização, não executar `migrate:fresh`/`db:wipe`/`DROP DATABASE` em ambiente com dados sem autorização explícita.
- Não iniciar nova fase/bloco sem aprovação; explicar plano, executar mudanças pequenas, rodar Pint e testes, mostrar resumo.
- Atualizar a documentação (e este arquivo, se necessário) quando decisões ou comandos mudarem.

## Arquitetura e convenções

- Monólito modular: `app/Modules/<Modulo>` com namespace `App\Modules\<Modulo>` (nwidart/laravel-modules). Módulos: Core, Estoque, Financeiro, OrdemServico, Fiscal.
- Banco: PostgreSQL; tabelas e colunas em **inglês, `snake_case`, plural**; chaves primárias **UUID**; chave estrangeira `<singular>_id`; pivot em ordem alfabética no singular (`company_user`).
- Toda tabela de domínio tem `company_id`; isolamento entre empresas é obrigatório e testado.
- Valores monetários em centavos (`bigInteger`, sufixo `_cents`), nunca `float`; timestamps em UTC (`timestamptz`), exibição em `America/Sao_Paulo`.
- Papéis por empresa: enum `App\Modules\Core\Enums\CompanyRole` no pivot `company_user` (`admin`, `gestor`, `financeiro`, `tecnico`, `leitura`). Autorização via Policies registradas no provider do módulo (não usar apenas botões ocultos).
- Regras de negócio em Actions/Services; controllers/recursos Filament pequenos; validação em Form Requests/regras Filament; nunca SQL concatenado.
- Models do Estoque usam trait `Auditable` (eventos de criação/alteração/exclusão em `audit_logs`); não registrar dados sensíveis.

## Testes e qualidade

- Suite atual: `docker compose exec -u www-data app php artisan test` — manter todos passando.
- Cobrir: isolamento entre empresas, acesso negado por papel, transações financeiras, cálculos e migrations reversíveis.
- Antes de concluir um bloco: testes passando, Pint no código alterado, `git status` limpo, commit/push na `main` e Documento Mestre atualizado.

## Decisões pendentes (não decidir sozinho)

Consultar seção 11.4 e demais decisões em aberto no Documento Mestre (ex.: Q-03 filial, Q-05 geração financeira pela OS, Q-07 numeração da OS, Q-10 anexos, Q-12 domínio, Q-13/14 hospedagem). Perguntar antes de criar regra/migration difícil de reverter.
