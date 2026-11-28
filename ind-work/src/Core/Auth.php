<?php
declare(strict_types=1);

namespace App\Core;

use App\Models\UserModel;

/**
 * Работа с текущим пользователем: вход, выход, проверка прав доступа.
 * В сессии хранится только id пользователя; остальные данные берутся из БД,
 * поэтому смена роли или удаление аккаунта действуют сразу.
 */
final class Auth
{
    /** @var array<string, mixed>|null Данные текущего пользователя (кэш на время запроса). */
    private static ?array $user = null;

    /** @var bool Загружался ли пользователь из БД в этом запросе. */
    private static bool $loaded = false;

    /**
     * Выполняет вход: обновляет идентификатор сессии (защита от фиксации сессии).
     *
     * @param int $userId Идентификатор пользователя.
     * @return void
     */
    public static function login(int $userId): void
    {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $userId;
        self::$loaded = false;
    }

    /**
     * Выполняет выход: очищает данные сессии и меняет её идентификатор.
     *
     * @return void
     */
    public static function logout(): void
    {
        $_SESSION = [];
        session_regenerate_id(true);
        self::$user = null;
        self::$loaded = true;
    }

    /**
     * Возвращает данные текущего пользователя или null для гостя.
     *
     * @return array<string, mixed>|null Строка из таблицы users.
     */
    public static function user(): ?array
    {
        if (!self::$loaded) {
            self::$loaded = true;
            $id = $_SESSION['user_id'] ?? null;
            self::$user = $id ? (new UserModel())->findById((int) $id) : null;
            if ($id && self::$user === null) {
                unset($_SESSION['user_id']); // аккаунт удалён
            }
        }
        return self::$user;
    }

    /**
     * Проверяет, авторизован ли пользователь.
     *
     * @return bool true для вошедшего пользователя.
     */
    public static function check(): bool
    {
        return self::user() !== null;
    }

    /**
     * Возвращает id текущего пользователя.
     *
     * @return int|null id или null для гостя.
     */
    public static function id(): ?int
    {
        $user = self::user();
        return $user ? (int) $user['id'] : null;
    }

    /**
     * Проверяет, является ли текущий пользователь администратором.
     *
     * @return bool true для роли admin.
     */
    public static function isAdmin(): bool
    {
        $user = self::user();
        return $user !== null && $user['role'] === 'admin';
    }

    /**
     * Пропускает только вошедших пользователей, остальных отправляет на страницу входа.
     *
     * @return void
     */
    public static function requireLogin(): void
    {
        if (!self::check()) {
            $_SESSION['intended'] = $_SERVER['REQUEST_URI'] ?? '/';
            flash('error', 'Для этого действия нужно войти в аккаунт.');
            redirect('/login');
        }
    }

    /**
     * Пропускает только администраторов (иначе ошибка 403).
     *
     * @return void
     */
    public static function requireAdmin(): void
    {
        self::requireLogin();
        if (!self::isAdmin()) {
            abort(403, 'Этот раздел доступен только администраторам.');
        }
    }

    /**
     * Может ли текущий пользователь изменять или удалять книгу.
     *
     * @param array<string, mixed> $book Строка из таблицы books.
     * @return bool true для владельца книги и администратора.
     */
    public static function canManageBook(array $book): bool
    {
        return self::isAdmin() || self::id() === (int) $book['user_id'];
    }
}
