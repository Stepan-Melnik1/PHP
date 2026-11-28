<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

/**
 * «Моя библиотека»: книги пользователя со статусом и прогрессом чтения (таблица user_books).
 */
final class LibraryModel
{
    /** Статусы чтения: код => название. */
    public const STATUSES = ['planned' => 'В планах', 'reading' => 'Читаю', 'finished' => 'Прочитано'];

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
     * Все записи библиотеки пользователя вместе с данными о книгах.
     *
     * @param int $userId Идентификатор пользователя.
     * @return array<int, array<string, mixed>> Записи, новые сверху.
     */
    public function forUser(int $userId): array
    {
        $stmt = $this->db->prepare(
            'SELECT ub.*, b.title, b.author, b.pages
             FROM user_books ub JOIN books b ON b.id = ub.book_id
             WHERE ub.user_id = :u ORDER BY ub.id DESC'
        );
        $stmt->execute([':u' => $userId]);
        return $stmt->fetchAll();
    }

    /**
     * Находит запись по её id (с данными книги).
     *
     * @param int $id Идентификатор записи.
     * @return array<string, mixed>|null Запись или null.
     */
    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT ub.*, b.title, b.author, b.pages
             FROM user_books ub JOIN books b ON b.id = ub.book_id WHERE ub.id = :id'
        );
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Находит запись пользователя о конкретной книге.
     *
     * @param int $userId Идентификатор пользователя.
     * @param int $bookId Идентификатор книги.
     * @return array<string, mixed>|null Запись или null, если книги нет в библиотеке.
     */
    public function find(int $userId, int $bookId): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM user_books WHERE user_id = :u AND book_id = :b');
        $stmt->execute([':u' => $userId, ':b' => $bookId]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Сколько книг в каждом статусе у пользователя.
     *
     * @param int $userId Идентификатор пользователя.
     * @return array<string, int> Массив «статус => количество» для всех статусов.
     */
    public function statusCounts(int $userId): array
    {
        $counts = array_fill_keys(array_keys(self::STATUSES), 0);
        $stmt = $this->db->prepare('SELECT status, COUNT(*) AS cnt FROM user_books WHERE user_id = :u GROUP BY status');
        $stmt->execute([':u' => $userId]);
        foreach ($stmt->fetchAll() as $row) {
            $counts[$row['status']] = (int) $row['cnt'];
        }
        return $counts;
    }

    /**
     * Добавляет книгу в библиотеку пользователя.
     *
     * @param int                  $userId Идентификатор пользователя.
     * @param array<string, mixed> $d      Поля: book_id, status, current_page, started_at, note.
     * @return int Идентификатор записи.
     */
    public function add(int $userId, array $d): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO user_books (user_id, book_id, status, current_page, started_at, note)
             VALUES (:u, :b, :s, :p, :d, :n) RETURNING id'
        );
        $stmt->execute([
            ':u' => $userId,
            ':b' => $d['book_id'],
            ':s' => $d['status'],
            ':p' => $d['current_page'],
            ':d' => $d['started_at'],
            ':n' => $d['note'],
        ]);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Обновляет статус, страницу, дату начала и заметку.
     *
     * @param int                  $id Идентификатор записи.
     * @param array<string, mixed> $d  Поля: status, current_page, started_at, note.
     * @return void
     */
    public function update(int $id, array $d): void
    {
        $stmt = $this->db->prepare(
            'UPDATE user_books SET status = :s, current_page = :p, started_at = :d, note = :n WHERE id = :id'
        );
        $stmt->execute([
            ':s'  => $d['status'],
            ':p'  => $d['current_page'],
            ':d'  => $d['started_at'],
            ':n'  => $d['note'],
            ':id' => $id,
        ]);
    }

    /**
     * Убирает книгу из библиотеки пользователя.
     *
     * @param int $id Идентификатор записи.
     * @return void
     */
    public function delete(int $id): void
    {
        $stmt = $this->db->prepare('DELETE FROM user_books WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }
}
