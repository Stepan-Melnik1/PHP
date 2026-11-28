<?php
declare(strict_types=1);

use App\Core\Csrf;
use App\Core\View;

/**
 * Экранирует строку для безопасного вывода в HTML (защита от XSS).
 *
 * @param string|null $value Исходное значение.
 * @return string Экранированная строка.
 */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Формирует внутреннюю ссылку приложения (лишние «/» в начале убираются).
 *
 * @param string $path Путь, например "/books".
 * @return string Путь, начинающийся ровно с одного «/».
 */
function url(string $path = '/'): string
{
    return '/' . ltrim($path, '/');
}

/**
 * Выполняет перенаправление и завершает работу скрипта.
 *
 * @param string $path Внутренний путь.
 * @return never
 */
function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

/**
 * Возвращает скрытое поле с CSRF-токеном для вставки в форму.
 *
 * @return string HTML-код поля.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(Csrf::token()) . '">';
}

/**
 * Добавляет одноразовое сообщение, которое будет показано на следующей странице.
 *
 * @param string $type    Тип: "success", "error" или "info".
 * @param string $message Текст сообщения.
 * @return void
 */
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

/**
 * Забирает накопленные сообщения и очищает их.
 *
 * @return array<int, array{type:string, message:string}> Список сообщений.
 */
function pull_flash(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

/**
 * Прерывает обработку запроса и показывает страницу с ошибкой.
 *
 * @param int    $code    HTTP-код (403, 404, 419, 500 ...).
 * @param string $message Пояснение для пользователя.
 * @return never
 */
function abort(int $code, string $message = ''): never
{
    http_response_code($code);
    View::render('errors/error', [
        'title'   => 'Ошибка ' . $code,
        'code'    => $code,
        'message' => $message,
    ]);
    exit;
}

/**
 * Форматирует дату из БД в вид дд.мм.гггг.
 *
 * @param string|null $timestamp Дата или дата-время из PostgreSQL.
 * @return string Отформатированная дата или пустая строка.
 */
function format_date(?string $timestamp): string
{
    if ($timestamp === null || $timestamp === '') {
        return '';
    }
    return date('d.m.Y', strtotime($timestamp));
}

/**
 * Безопасно читает строковое поле из POST (массивы и отсутствующие поля дают пустую строку).
 *
 * @param string $key Имя поля.
 * @return string Значение без пробелов по краям.
 */
function post_string(string $key): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

/**
 * Безопасно читает строковый параметр из адресной строки (GET).
 *
 * @param string $key Имя параметра.
 * @return string Значение без пробелов по краям.
 */
function get_string(string $key): string
{
    $value = $_GET[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

/**
 * Возвращает отправленные значения формы, чтобы заново показать их после ошибки.
 * Пароли и служебные поля не возвращаются.
 *
 * @return array<string, string> Значения полей.
 */
function old_input(): array
{
    $skip = ['password', 'password_confirm', '_csrf'];
    $values = [];
    foreach ($_POST as $key => $value) {
        if (is_string($value) && !in_array($key, $skip, true)) {
            $values[$key] = $value;
        }
    }
    return $values;
}

/**
 * Формирует место для сообщения об ошибке под полем формы.
 * Одно и то же место использует и сервер, и JavaScript-проверка.
 *
 * @param array<string, string> $errors Ошибки вида «поле => сообщение».
 * @param string                $name   Имя поля.
 * @return string HTML-код элемента.
 */
function field_error(array $errors, string $name): string
{
    return '<span class="error" data-error-for="' . e($name) . '">' . e($errors[$name] ?? '') . '</span>';
}
