<?php
/**
 * Настройки приложения.
 *
 * Значения можно переопределять переменными окружения, чтобы не хранить пароли в коде:
 * DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASS, APP_DEBUG.
 */
return [
    'db' => [
        'host' => getenv('DB_HOST') ?: 'localhost',
        'port' => getenv('DB_PORT') ?: '5432',
        'name' => getenv('DB_NAME') ?: 'library_db',
        'user' => getenv('DB_USER') ?: 'postgres',
        'pass' => getenv('DB_PASS') ?: '',
    ],
    'app' => [
        'name'       => 'Библиотека книг',
        'per_page'   => 9,
        // Показывать подробности ошибок (только для разработки).
        'debug'      => getenv('APP_DEBUG') === '1',
        // Демо-режим почты: письмо пишется в storage/mail.log, а ссылка сброса
        // пароля дополнительно показывается на странице. В продакшене отключить.
        'demo_mail'  => true,
    ],
];
