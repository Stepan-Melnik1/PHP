#!/usr/bin/env bash
#
# Открывает консоль PostgreSQL (psql) для базы проекта.
#   ./db.sh
#
# Полезные команды внутри:
#   \dt                 — список таблиц
#   \d books            — структура таблицы books
#   SELECT * FROM books;
#   \q                  — выход

set -euo pipefail
cd "$(dirname "$0")"

if ! docker compose ps --status running --quiet db >/dev/null 2>&1; then
    echo "База не запущена. Сначала выполни: ./start.sh (или docker compose up -d)" >&2
    exit 1
fi

exec docker compose exec db psql -U library -d library_db "$@"
