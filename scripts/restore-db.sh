#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT_DIR"

usage() {
  cat <<'EOF'
Uso: scripts/restore-db.sh <arquivo.dump[.gpg]> [--database=<nome>] --yes

Restaura um dump PostgreSQL gerado por scripts/backup.sh.
Por padrão restaura no banco do serviço postgres do Docker Compose (POSTGRES_DB).
Use --database=... para restaurar em um banco existente específico (ex.: banco de teste).
A restauração substitui os objetos do banco de destino; faça backup antes e coloque a aplicação em manutenção.
EOF
}

DUMP_FILE=""
TARGET_DB=""
ASSUME_YES=0

while [[ $# -gt 0 ]]; do
  case "$1" in
    --yes)
      ASSUME_YES=1
      shift
      ;;
    --database=*)
      TARGET_DB="${1#*=}"
      shift
      ;;
    --database)
      TARGET_DB="${2:-}"
      shift 2
      ;;
    -h|--help)
      usage
      exit 0
      ;;
    -*)
      echo "Opção desconhecida: $1" >&2
      usage >&2
      exit 1
      ;;
    *)
      if [[ -z "$DUMP_FILE" ]]; then
        DUMP_FILE="$1"
        shift
      else
        echo "Argumento extra: $1" >&2
        exit 1
      fi
      ;;
  esac
done

if [[ -z "$DUMP_FILE" || ! -f "$DUMP_FILE" ]]; then
  echo "Erro: informe um arquivo de dump existente." >&2
  usage >&2
  exit 1
fi

if [[ "$ASSUME_YES" -ne 1 ]]; then
  echo "Restauração NÃO executada: o comando substitui os dados do banco de destino." >&2
  echo "Use --yes após conferir o backup atual e colocar a aplicação em manutenção." >&2
  exit 1
fi

restore_stream() {
  docker compose exec -T postgres sh -lc '
    set -e
    db="${1:-$POSTGRES_DB}"
    pg_restore -U "$POSTGRES_USER" -d "$db" --clean --if-exists --no-owner --no-acl --exit-on-error
  ' sh "${TARGET_DB:-}"
}

if [[ "$DUMP_FILE" == *.gpg ]]; then
  if ! command -v gpg >/dev/null 2>&1; then
    echo "Erro: dump .gpg requer gpg instalado." >&2
    exit 1
  fi

  gpg --batch --quiet --decrypt "$DUMP_FILE" | restore_stream
else
  restore_stream < "$DUMP_FILE"
fi

echo "Restauração concluída${TARGET_DB:+ no banco $TARGET_DB}."
