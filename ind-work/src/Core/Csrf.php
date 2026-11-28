<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Защита от CSRF: каждая POST-форма содержит секретный токен из сессии.
 */
final class Csrf
{
    /**
     * Возвращает токен текущей сессии (создаёт, если его ещё нет).
     *
     * @return string Случайный токен в hex-виде.
     */
    public static function token(): string
    {
        if (empty($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf'];
    }

    /**
     * Проверяет токен из POST-запроса; при несовпадении прекращает выполнение с ошибкой 419.
     *
     * @return void
     */
    public static function check(): void
    {
        $sent = $_POST['_csrf'] ?? '';
        if (!is_string($sent) || !hash_equals(self::token(), $sent)) {
            abort(419, 'Срок действия формы истёк. Обновите страницу и попробуйте снова.');
        }
    }
}
