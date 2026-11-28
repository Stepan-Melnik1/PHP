<?php
declare(strict_types=1);

namespace App\Core;

use PDO;

/**
 * Единое подключение к PostgreSQL через PDO.
 * Все запросы в проекте используют подготовленные выражения (защита от SQL-инъекций).
 */
final class Database
{
    /** @var PDO|null Открытое соединение (создаётся при первом обращении). */
    private static ?PDO $pdo = null;

    /**
     * Возвращает подключение к БД, создавая его при первом вызове.
     *
     * @return PDO Готовое соединение с режимом исключений.
     */
    public static function connection(): PDO
    {
        if (self::$pdo === null) {
            $c = Config::get('db');
            $dsn = sprintf('pgsql:host=%s;port=%s;dbname=%s', $c['host'], $c['port'], $c['name']);
            self::$pdo = new PDO($dsn, $c['user'], $c['pass'], [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        }
        return self::$pdo;
    }
}
