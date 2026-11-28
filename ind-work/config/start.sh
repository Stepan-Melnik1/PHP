#!/usr/bin/env bash
#
# ЗАПУСК ПРОЕКТА. Одна команда — и всё работает.
#
#   cd ~/Education/curs2/sem1/web-engineering-php/new-work/library
#   ./start.sh
#
# Потом открой в браузере http://localhost:8000
# Чтобы всё выключить — нажми Ctrl+C в этом же терминале.

set -euo pipefail
cd "$(dirname "$0")"

# Настройки подключения — те же, что в docker-compose.yml.
# config/config.php читает их из переменных окружения.
export DB_HOST=127.0.0.1
export DB_PORT=5432
export DB_NAME=library_db
export DB_USER=library
export DB_PASS=library_pass
export APP_DEBUG=1

# На Arch Linux расширение pdo_pgsql установлено, но выключено в php.ini.
# Подключаем его только для этого запуска, не меняя системные настройки.
PHP_EXT=()
if ! php -m | grep -q '^pdo_pgsql$'; then
    PHP_EXT=(-d extension=pdo_pgsql)
fi

# Ctrl+C или закрытие терминала → остановить и базу тоже.
cleanup() {
    docker compose stop >/dev/null 2>&1 || true
    echo
    echo "Проект остановлен. База тоже выключена."
}
trap cleanup EXIT

# 1. Поднимаем PostgreSQL и ждём, пока он будет готов.
echo "Запускаю базу данных..."
docker compose up -d --wait

# 2. Создаём таблицы (если база пустая) и добавляем тестовые данные.
#    Можно запускать повторно — данные не дублируются.
php "${PHP_EXT[@]}" scripts/seed.php

# 3. Запускаем сайт. Пока он работает, база тоже работает.
echo
echo "Сайт:  http://localhost:8000"
echo "Вход:  admin / Admin12345  (администратор)"
echo "       reader / Reader12345 (читатель)"
echo "Выключить всё: Ctrl+C"
echo
php "${PHP_EXT[@]}" -S localhost:8000 -t public
