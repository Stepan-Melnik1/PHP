#!/usr/bin/env bash
#
# Демонстрация СЕРВЕРНОЙ валидации: запросы отправляются напрямую через curl,
# без браузера и без JavaScript. Всё, что видно в ответах, — работа PHP.
#
# Запуск (проект должен быть запущен через ./start.sh):
#   ./scripts/demo-validation.sh

set -euo pipefail
cd "$(dirname "$0")/.."

BASE="${BASE:-http://localhost:8000}"
TMP="$(mktemp -d)"
trap 'rm -rf "$TMP"' EXIT

if ! curl -s -o /dev/null "$BASE/"; then
    echo "Сайт не отвечает на $BASE — сначала запусти ./start.sh" >&2
    exit 1
fi

# CSRF-токен нужен, потому что без него сервер отклонит любую форму (419).
token() {
    curl -s -c "$TMP/cookie" "$BASE/register" \
        | grep -o 'name="_csrf" value="[^"]*"' | head -1 \
        | sed 's/.*value="//;s/"//'
}

# Отправляет форму и печатает статус + ошибки, которые вернул сервер.
check() {
    local title="$1" data="$2" status
    status=$(curl -s -b "$TMP/cookie" -c "$TMP/cookie" -o "$TMP/out.html" \
        -w '%{http_code}' -d "$data" "$BASE/register")

    echo "── $title"
    echo "   Ответ сервера: HTTP $status"
    grep -o 'data-error-for="[^"]*">[^<]*' "$TMP/out.html" \
        | sed 's/data-error-for="\([^"]*\)">/   поле \1: /' \
        | grep -v 'поле [a-z_]*: $'
    echo
}

T="$(token)"

echo "Серверная валидация (браузер и JavaScript не участвуют)"
echo

check "Пустая форма" \
    "_csrf=$T&username=&email=&password=&password_confirm="

check "Неверные форматы" \
    "_csrf=$T&username=ab&email=not-an-email&password=12345678&password_confirm=12345679"

check "Занятый логин — клиент такое проверить не может" \
    "_csrf=$T&username=admin&email=demo@example.com&password=Demo12345&password_confirm=Demo12345"

echo "── Запрос без CSRF-токена"
status=$(curl -s -o /dev/null -w '%{http_code}' -d "username=x" "$BASE/register")
echo "   Ответ сервера: HTTP $status (форма отклонена до валидации)"
echo

echo "Вывод: сервер сам проверяет данные и возвращает 422 с сообщениями."
echo "Клиентская проверка (JS) лишь помогает пользователю и легко обходится —"
echo "поэтому серверная выполняется всегда."
