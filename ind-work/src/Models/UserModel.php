<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

/**
 * Работа с таблицей users.
 */
final class UserModel
{
    /** @var PDO Соединение с БД. */
    private PDO $db;

    /**
     * Получает общее подключение к базе данных.
     */
    public function __construct()
    {
        $this->db = Database::connection();
    }

    /**
     * Ищет пользователя по id.
     *
     * @param int $id Идентификатор.
     * @return array<string, mixed>|null Строка таблицы или null.
     */
    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Ищет пользователя по логину или e-mail (без учёта регистра).
     *
     * @param string $login Логин или e-mail.
     * @return array<string, mixed>|null Строка таблицы или null.
     */
    public function findByLogin(string $login): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM users WHERE LOWER(username) = LOWER(:l1) OR LOWER(email) = LOWER(:l2)'
        );
        $stmt->execute([':l1' => $login, ':l2' => $login]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Ищет пользователя по e-mail.
     *
     * @param string $email Адрес почты.
     * @return array<string, mixed>|null Строка таблицы или null.
     */
    public function findByEmail(string $email): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE LOWER(email) = LOWER(:e)');
        $stmt->execute([':e' => $email]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Занят ли логин.
     *
     * @param string $username Логин.
     * @return bool true, если такой логин уже есть.
     */
    public function usernameExists(string $username): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM users WHERE LOWER(username) = LOWER(:u)');
        $stmt->execute([':u' => $username]);
        return (bool) $stmt->fetchColumn();
    }

    /**
     * Занят ли e-mail.
     *
     * @param string $email Адрес почты.
     * @return bool true, если такой e-mail уже есть.
     */
    public function emailExists(string $email): bool
    {
        return $this->findByEmail($email) !== null;
    }

    /**
     * Создаёт пользователя; пароль сохраняется только в виде хеша.
     *
     * @param string $username Логин.
     * @param string $email    E-mail.
     * @param string $password Пароль в открытом виде (будет захеширован).
     * @param string $role     Роль: "user" или "admin".
     * @return int Идентификатор нового пользователя.
     */
    public function create(string $username, string $email, string $password, string $role = 'user'): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO users (username, email, password_hash, role)
             VALUES (:u, :e, :h, :r) RETURNING id'
        );
        $stmt->execute([
            ':u' => $username,
            ':e' => $email,
            ':h' => password_hash($password, PASSWORD_DEFAULT),
            ':r' => $role,
        ]);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Возвращает всех пользователей с количеством книг в их библиотеках.
     *
     * @return array<int, array<string, mixed>> Список пользователей.
     */
    public function allWithBookCount(): array
    {
        return $this->db->query(
            'SELECT u.id, u.username, u.email, u.role, u.created_at, COUNT(ub.id) AS books_count
             FROM users u LEFT JOIN user_books ub ON ub.user_id = u.id
             GROUP BY u.id ORDER BY u.id'
        )->fetchAll();
    }

    /**
     * Меняет роль пользователя.
     *
     * @param int    $id   Идентификатор пользователя.
     * @param string $role Новая роль: "user" или "admin".
     * @return void
     */
    public function updateRole(int $id, string $role): void
    {
        $stmt = $this->db->prepare('UPDATE users SET role = :r WHERE id = :id');
        $stmt->execute([':r' => $role, ':id' => $id]);
    }

    /**
     * Устанавливает новый пароль (сохраняется хеш).
     *
     * @param int    $id       Идентификатор пользователя.
     * @param string $password Новый пароль в открытом виде.
     * @return void
     */
    public function updatePassword(int $id, string $password): void
    {
        $stmt = $this->db->prepare('UPDATE users SET password_hash = :h WHERE id = :id');
        $stmt->execute([':h' => password_hash($password, PASSWORD_DEFAULT), ':id' => $id]);
    }

    /**
     * Удаляет пользователя (его книги удаляются каскадно).
     *
     * @param int $id Идентификатор пользователя.
     * @return void
     */
    public function delete(int $id): void
    {
        $stmt = $this->db->prepare('DELETE FROM users WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }

    /**
     * Количество пользователей.
     *
     * @return int Всего записей в таблице.
     */
    public function count(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM users')->fetchColumn();
    }
}
