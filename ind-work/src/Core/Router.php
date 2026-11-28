<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Маршрутизатор: сопоставляет метод и путь запроса с методом контроллера.
 * В шаблоне пути {id} заменяется на число и передаётся аргументом в метод.
 */
final class Router
{
    /** @var array<int, array{method:string, regex:string, handler:array{0:class-string,1:string}}> */
    private array $routes = [];

    /**
     * Регистрирует маршрут для GET-запросов.
     *
     * @param string                       $pattern Путь, например "/books/{id}".
     * @param array{0:class-string,1:string} $handler [Класс контроллера, имя метода].
     * @return void
     */
    public function get(string $pattern, array $handler): void
    {
        $this->add('GET', $pattern, $handler);
    }

    /**
     * Регистрирует маршрут для POST-запросов.
     *
     * @param string                       $pattern Путь.
     * @param array{0:class-string,1:string} $handler [Класс контроллера, имя метода].
     * @return void
     */
    public function post(string $pattern, array $handler): void
    {
        $this->add('POST', $pattern, $handler);
    }

    /**
     * Находит подходящий маршрут и вызывает контроллер; если не найден — ошибка 404.
     *
     * @param string $method HTTP-метод запроса.
     * @param string $uri    Путь запроса без строки параметров.
     * @return void
     */
    public function dispatch(string $method, string $uri): void
    {
        $uri = '/' . trim($uri, '/');

        foreach ($this->routes as $route) {
            if ($route['method'] === $method && preg_match($route['regex'], $uri, $m)) {
                array_shift($m);
                [$class, $action] = $route['handler'];
                (new $class())->$action(...array_map('intval', $m));
                return;
            }
        }
        abort(404, 'Страница не найдена.');
    }

    /**
     * Добавляет маршрут в таблицу.
     *
     * @param string                       $method  HTTP-метод.
     * @param string                       $pattern Шаблон пути.
     * @param array{0:class-string,1:string} $handler Обработчик.
     * @return void
     */
    private function add(string $method, string $pattern, array $handler): void
    {
        $regex = '#^' . preg_replace('#\{[a-z_]+\}#', '(\d+)', $pattern) . '$#';
        $this->routes[] = ['method' => $method, 'regex' => $regex, 'handler' => $handler];
    }
}
