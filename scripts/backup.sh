#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT_DIR"

if [[ ! -f .env ]]; then
  echo "Erro: arquivo .env não encontrado em $ROOT_DIR." >&2
  exit 1
fi

BACKUP_DIR="${BACKUP_DIR:-$ROOT_DIR/backups}"
RETENTION_DAYS="${BACKUP_RETENTION_DAYS:-14}"
STAMP="$(date -u +%Y%m%d-%H%M%S)"
GPG_RECIPIENT="${BACKUP_GPG_RECIPIENT:-}"

umask 077
mkdir -p "$BACKUP_DIR"
chmod 700 "$BACKUP_DIR" 2>/dev/null || true

DB_BASE="$BACKUP_DIR/acos-erp-db-$STAMP.dump"
STORAGE_BASE="$BACKUP_DIR/acos-erp-storage-$STAMP.tar.gz"

if [[ -n "$GPG_RECIPIENT" ]]; then
  if ! command -v gpg >/dev/null 2>&1; then
    echo "Erro: BACKUP_GPG_RECIPIENT definido, mas gpg não está instalado." >&2
    exit 1
  fi

  DB_FILE="${DB_BASE}.gpg"
  STORAGE_FILE="${STORAGE_BASE}.gpg"

  docker compose exec -T postgres sh -lc 'pg_dump -U "$POSTGRES_USER" -d "$POSTGRES_DB" -Fc' \
    | gpg --batch --yes --quiet --encrypt --recipient "$GPG_RECIPIENT" --output "$DB_FILE"

  docker compose exec -T app tar -czf - -C /var/www/html storage/app \
    | gpg --batch --yes --quiet --encrypt --recipient "$GPG_RECIPIENT" --output "$STORAGE_FILE"
else
  DB_FILE="$DB_BASE"
  STORAGE_FILE="$STORAGE_BASE"

  docker compose exec -T postgres sh -lc 'pg_dump -U "$POSTGRES_USER" -d "$POSTGRES_DB" -Fc' > "$DB_FILE"

  docker compose exec -T app tar -czf - -C /var/www/html storage/app > "$STORAGE_FILE"
fi

if [[ ! -s "$DB_FILE" ]]; then
  echo "Erro: backup do banco vazio ou falhou." >&2
  exit 1
fi

chmod 600 "$DB_FILE" "$STORAGE_FILE" 2>/dev/null || true

if [[ "$RETENTION_DAYS" =~ ^[0-9]+$ ]] && [[ "$RETENTION_DAYS" -gt 0 ]]; then
  find "$BACKUP_DIR" -maxdepth 1 -type f \
    \( -name 'acos-erp-db-*.dump' -o -name 'acos-erp-db-*.dump.gpg' -o -name 'acos-erp-storage-*.tar.gz' -o -name 'acos-erp-storage-*.tar.gz.gpg' \) \
    -mtime +"$RETENTION_DAYS" -delete
fi

echo "Backup concluído:"
echo "  Banco:   $DB_FILE ($(du -h "$DB_FILE" | cut -f1))"
echo "  Storage: $STORAGE_FILE ($(du -h "$STORAGE_FILE" | cut -f1))"
