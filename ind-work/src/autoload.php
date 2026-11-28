<?php
declare(strict_types=1);

/**
 * Автозагрузчик классов в стиле PSR-4: пространство имён App\ соответствует папке src/.
 * Пример: App\Core\Database  →  src/Core/Database.php
 */
spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
        return;
    }
    $relative = substr($class, strlen($prefix));
    $file = __DIR__ . '/' . str_replace('\\', '/', $relative) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

require __DIR__ . '/helpers.php';
