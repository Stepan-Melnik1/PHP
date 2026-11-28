<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Простейший шаблонизатор: подключает PHP-файл из src/Views и оборачивает его в layout.
 */
final class View
{
    /**
     * Отрисовывает шаблон внутри общего макета и выводит результат.
     *
     * @param string               $template Имя шаблона без расширения, например "books/index".
     * @param array<string, mixed> $data     Переменные, доступные в шаблоне.
     * @param string               $layout   Имя макета.
     * @return void
     */
    public static function render(string $template, array $data = [], string $layout = 'layout'): void
    {
        $content = self::capture($template, $data);
        echo self::capture($layout, $data + ['content' => $content]);
    }

    /**
     * Выводит небольшой повторно используемый фрагмент страницы (например, карточку книги).
     *
     * @param string               $template Имя шаблона без расширения.
     * @param array<string, mixed> $data     Переменные шаблона.
     * @return void
     */
    public static function partial(string $template, array $data = []): void
    {
        echo self::capture($template, $data);
    }

    /**
     * Выполняет шаблон и возвращает его вывод строкой.
     *
     * @param string               $view Имя шаблона.
     * @param array<string, mixed> $vars Переменные шаблона.
     * @return string HTML-код.
     */
    private static function capture(string $view, array $vars): string
    {
        extract($vars, EXTR_SKIP);
        ob_start();
        require dirname(__DIR__) . '/Views/' . $view . '.php';
        return (string) ob_get_clean();
    }
}
