<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

/**
 * Работа с таблицей genres (справочник жанров).
 */
final class GenreModel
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
     * Все жанры по алфавиту.
     *
     * @return array<int, array<string, mixed>> Список жанров.
     */
    public function all(): array
    {
        return $this->db->query('SELECT id, name FROM genres ORDER BY name')->fetchAll();
    }

    /**
     * Все жанры с количеством книг (для админ-панели).
     *
     * @return array<int, array<string, mixed>> Список жанров с полем books_count.
     */
    public function allWithCounts(): array
    {
        return $this->db->query(
            'SELECT g.id, g.name, COUNT(b.id) AS books_count
             FROM genres g LEFT JOIN books b ON b.genre_id = g.id
             GROUP BY g.id ORDER BY g.name'
        )->fetchAll();
    }

    /**
     * Самые популярные жанры (по числу книг), только непустые.
     *
     * @param int $limit Сколько жанров вернуть.
     * @return array<int, array<string, mixed>> Жанры с полем books_count.
     */
    public function popular(int $limit): array
    {
        $stmt = $this->db->prepare(
            'SELECT g.id, g.name, COUNT(b.id) AS books_count
             FROM genres g JOIN books b ON b.genre_id = g.id
             GROUP BY g.id ORDER BY books_count DESC, g.name LIMIT :limit'
        );
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Находит жанр по id.
     *
     * @param int $id Идентификатор.
     * @return array<string, mixed>|null Строка таблицы или null.
     */
    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT id, name FROM genres WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Существует ли жанр с таким названием (без учёта регистра).
     *
     * @param string $name      Название.
     * @param int    $excludeId id жанра, который не учитывать (при переименовании).
     * @return bool true, если название занято.
     */
    public function nameExists(string $name, int $excludeId = 0): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM genres WHERE LOWER(name) = LOWER(:n) AND id <> :id');
        $stmt->execute([':n' => $name, ':id' => $excludeId]);
        return (bool) $stmt->fetchColumn();
    }

    /**
     * Добавляет жанр.
     *
     * @param string $name Название.
     * @return int id нового жанра.
     */
    public function create(string $name): int
    {
        $stmt = $this->db->prepare('INSERT INTO genres (name) VALUES (:n) RETURNING id');
        $stmt->execute([':n' => $name]);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Переименовывает жанр.
     *
     * @param int    $id   Идентификатор.
     * @param string $name Новое название.
     * @return void
     */
    public function rename(int $id, string $name): void
    {
        $stmt = $this->db->prepare('UPDATE genres SET name = :n WHERE id = :id');
        $stmt->execute([':n' => $name, ':id' => $id]);
    }

    /**
     * Удаляет жанр (у его книг жанр станет пустым).
     *
     * @param int $id Идентификатор.
     * @return void
     */
    public function delete(int $id): void
    {
        $stmt = $this->db->prepare('DELETE FROM genres WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }
}
