<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

/**
 * Работа с каталогом книг (таблица books) и поиском по нему.
 */
final class BookModel
{
    /** Допустимые языки книги: код => название. */
    public const LANGUAGES = ['ru' => 'Русский', 'en' => 'English', 'ro' => 'Română'];

    /** Варианты сортировки: ключ => [название, фрагмент ORDER BY]. */
    public const SORTS = [
        'new'    => ['Сначала новые', 'b.created_at DESC, b.id DESC'],
        'title'  => ['По названию', 'b.title ASC'],
        'author' => ['По автору', 'b.author ASC, b.title ASC'],
        'year'   => ['По году (новые)', 'b.publication_year DESC, b.title ASC'],
        'rating' => ['По рейтингу', 'r.avg_rating DESC NULLS LAST, b.title ASC'],
    ];

    /** Общая часть запроса: книга + жанр + средняя оценка по отзывам. */
    private const BASE_SELECT =
        'SELECT b.*, g.name AS genre_name, r.avg_rating, COALESCE(r.reviews_count, 0) AS reviews_count
         FROM books b
         LEFT JOIN genres g ON g.id = b.genre_id
         LEFT JOIN (
             SELECT book_id, ROUND(AVG(rating), 1) AS avg_rating, COUNT(*) AS reviews_count
             FROM reviews GROUP BY book_id
         ) r ON r.book_id = b.id';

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
     * Ищет книги по фильтрам с сортировкой и постраничным выводом.
     *
     * @param array<string, mixed> $filters Фильтры: q, genre_id, language, year_from, year_to, sort.
     * @param int                  $limit   Сколько записей вернуть.
     * @param int                  $offset  Сколько записей пропустить.
     * @return array<int, array<string, mixed>> Найденные книги.
     */
    public function search(array $filters, int $limit, int $offset): array
    {
        $params = [];
        $where = $this->buildWhere($filters, $params);
        $sortKey = (string) ($filters['sort'] ?? 'new');
        $order = (self::SORTS[$sortKey] ?? self::SORTS['new'])[1]; // только из белого списка

        $stmt = $this->db->prepare(self::BASE_SELECT . " $where ORDER BY $order LIMIT :limit OFFSET :offset");
        $this->bind($stmt, $params);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Считает книги, подходящие под фильтры.
     *
     * @param array<string, mixed> $filters Те же фильтры, что и в search().
     * @return int Количество книг.
     */
    public function count(array $filters = []): int
    {
        $params = [];
        $where = $this->buildWhere($filters, $params);
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM books b $where");
        $this->bind($stmt, $params);
        $stmt->execute();
        return (int) $stmt->fetchColumn();
    }

    /**
     * Книги с самой высокой средней оценкой.
     *
     * @param int $limit Сколько книг вернуть.
     * @return array<int, array<string, mixed>> Книги, у которых есть отзывы.
     */
    public function topRated(int $limit): array
    {
        $stmt = $this->db->prepare(
            self::BASE_SELECT . ' WHERE r.avg_rating IS NOT NULL
             ORDER BY r.avg_rating DESC, r.reviews_count DESC, b.title LIMIT :limit'
        );
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Находит книгу по id.
     *
     * @param int $id Идентификатор книги.
     * @return array<string, mixed>|null Книга со жанром и рейтингом или null.
     */
    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare(self::BASE_SELECT . ' WHERE b.id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Короткий список всех книг для выпадающих списков.
     *
     * @return array<int, array<string, mixed>> Поля id, title, author, pages.
     */
    public function options(): array
    {
        return $this->db->query('SELECT id, title, author, pages FROM books ORDER BY title')->fetchAll();
    }

    /**
     * Добавляет книгу в каталог.
     *
     * @param array<string, mixed> $d Поля: genre_id, title, author, publication_year, pages, language, description.
     * @return int Идентификатор новой книги.
     */
    public function create(array $d): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO books (genre_id, title, author, publication_year, pages, language, description)
             VALUES (:genre_id, :title, :author, :year, :pages, :language, :description) RETURNING id'
        );
        $stmt->execute($this->fields($d));
        return (int) $stmt->fetchColumn();
    }

    /**
     * Обновляет данные книги.
     *
     * @param int                  $id Идентификатор книги.
     * @param array<string, mixed> $d  Те же поля, что и в create().
     * @return void
     */
    public function update(int $id, array $d): void
    {
        $stmt = $this->db->prepare(
            'UPDATE books SET genre_id = :genre_id, title = :title, author = :author,
                 publication_year = :year, pages = :pages, language = :language, description = :description
             WHERE id = :id'
        );
        $stmt->execute($this->fields($d) + [':id' => $id]);
    }

    /**
     * Удаляет книгу (вместе с отзывами и записями в библиотеках пользователей).
     *
     * @param int $id Идентификатор книги.
     * @return void
     */
    public function delete(int $id): void
    {
        $stmt = $this->db->prepare('DELETE FROM books WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }

    /**
     * Собирает условие WHERE и параметры для поиска.
     *
     * @param array<string, mixed> $filters Фильтры поиска.
     * @param array<string, mixed> $params  Сюда добавляются значения параметров (по ссылке).
     * @return string Строка WHERE или пустая строка.
     */
    private function buildWhere(array $filters, array &$params): string
    {
        $conditions = [];

        $q = trim((string) ($filters['q'] ?? ''));
        if ($q !== '') {
            $like = '%' . addcslashes($q, '\\%_') . '%'; // спецсимволы LIKE экранируются
            $conditions[] = '(b.title ILIKE :q1 OR b.author ILIKE :q2)';
            $params[':q1'] = $like;
            $params[':q2'] = $like;
        }
        if (!empty($filters['genre_id'])) {
            $conditions[] = 'b.genre_id = :genre_id';
            $params[':genre_id'] = (int) $filters['genre_id'];
        }
        if (!empty($filters['language']) && isset(self::LANGUAGES[$filters['language']])) {
            $conditions[] = 'b.language = :language';
            $params[':language'] = (string) $filters['language'];
        }
        if (!empty($filters['year_from'])) {
            $conditions[] = 'b.publication_year >= :year_from';
            $params[':year_from'] = (int) $filters['year_from'];
        }
        if (!empty($filters['year_to'])) {
            $conditions[] = 'b.publication_year <= :year_to';
            $params[':year_to'] = (int) $filters['year_to'];
        }

        return $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';
    }

    /**
     * Привязывает параметры к запросу с учётом их типа.
     *
     * @param \PDOStatement        $stmt   Подготовленный запрос.
     * @param array<string, mixed> $params Параметры вида «:имя => значение».
     * @return void
     */
    private function bind(\PDOStatement $stmt, array $params): void
    {
        foreach ($params as $name => $value) {
            $stmt->bindValue($name, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
    }

    /**
     * Готовит массив параметров для INSERT/UPDATE.
     *
     * @param array<string, mixed> $d Данные книги.
     * @return array<string, mixed> Параметры запроса.
     */
    private function fields(array $d): array
    {
        return [
            ':genre_id'    => $d['genre_id'],
            ':title'       => $d['title'],
            ':author'      => $d['author'],
            ':year'        => $d['publication_year'],
            ':pages'       => $d['pages'],
            ':language'    => $d['language'],
            ':description' => $d['description'],
        ];
    }
}
