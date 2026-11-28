<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Доступ к настройкам из config/config.php.
 */
final class Config
{
    /** @var array<string, mixed>|null Загруженные настройки (кэш). */
    private static ?array $items = null;

    /**
     * Возвращает значение настройки по ключу вида "раздел.параметр".
     *
     * @param string $key     Ключ, например "db.host".
     * @param mixed  $default Значение по умолчанию, если ключ не найден.
     * @return mixed Значение настройки.
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        if (self::$items === null) {
            self::$items = require dirname(__DIR__, 2) . '/config/config.php';
        }

        $value = self::$items;
        foreach (explode('.', $key) as $part) {
            if (!is_array($value) || !array_key_exists($part, $value)) {
                return $default;
            }
            $value = $value[$part];
        }
        return $value;
    }
}
