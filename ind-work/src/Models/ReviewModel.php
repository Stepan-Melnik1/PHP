<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

/**
 * Отзывы читателей о книгах (таблица reviews).
 */
final class ReviewModel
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
     * Все отзывы о книге с именами авторов.
     *
     * @param int $bookId Идентификатор книги.
     * @return array<int, array<string, mixed>> Отзывы, новые сверху.
     */
    public function forBook(int $bookId): array
    {
        $stmt = $this->db->prepare(
            'SELECT r.*, u.username FROM reviews r JOIN users u ON u.id = r.user_id
             WHERE r.book_id = :b ORDER BY r.created_at DESC, r.id DESC'
        );
        $stmt->execute([':b' => $bookId]);
        return $stmt->fetchAll();
    }

    /**
     * Находит отзыв по id.
     *
     * @param int $id Идентификатор отзыва.
     * @return array<string, mixed>|null Отзыв или null.
     */
    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM reviews WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Находит отзыв пользователя о книге.
     *
     * @param int $userId Идентификатор пользователя.
     * @param int $bookId Идентификатор книги.
     * @return array<string, mixed>|null Отзыв или null.
     */
    public function find(int $userId, int $bookId): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM reviews WHERE user_id = :u AND book_id = :b');
        $stmt->execute([':u' => $userId, ':b' => $bookId]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Сохраняет отзыв: создаёт новый или заменяет прежний отзыв пользователя на эту книгу.
     *
     * @param int    $userId Идентификатор пользователя.
     * @param int    $bookId Идентификатор книги.
     * @param int    $rating Оценка от 1 до 5.
     * @param string $body   Текст отзыва.
     * @return void
     */
    public function save(int $userId, int $bookId, int $rating, string $body): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO reviews (user_id, book_id, rating, body) VALUES (:u, :b, :r, :t)
             ON CONFLICT (user_id, book_id)
             DO UPDATE SET rating = EXCLUDED.rating, body = EXCLUDED.body, created_at = NOW()'
        );
        $stmt->execute([':u' => $userId, ':b' => $bookId, ':r' => $rating, ':t' => $body]);
    }

    /**
     * Удаляет отзыв.
     *
     * @param int $id Идентификатор отзыва.
     * @return void
     */
    public function delete(int $id): void
    {
        $stmt = $this->db->prepare('DELETE FROM reviews WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }

    /**
     * Общее количество отзывов.
     *
     * @return int Число записей.
     */
    public function count(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM reviews')->fetchColumn();
    }
}
