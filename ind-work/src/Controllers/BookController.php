<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Config;
use App\Core\View;
use App\Models\BookModel;
use App\Models\GenreModel;
use App\Models\LibraryModel;
use App\Models\ReviewModel;

/**
 * Публичный каталог: список книг с поиском и страница одной книги с отзывами.
 */
final class BookController
{
    /**
     * Показывает каталог с формой поиска, сортировкой и постраничным выводом.
     *
     * @return void
     */
    public function index(): void
    {
        $filters = $this->filters();
        $perPage = (int) Config::get('app.per_page', 9);
        $books = new BookModel();

        $total = $books->count($filters);
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, (int) get_string('page')), $pages);

        View::render('books/index', [
            'title'   => 'Каталог',
            'books'   => $books->search($filters, $perPage, ($page - 1) * $perPage),
            'filters' => $filters,
            'genres'  => (new GenreModel())->all(),
            'total'   => $total,
            'page'    => $page,
            'pages'   => $pages,
        ]);
    }

    /**
     * Показывает страницу книги: описание, отзывы и действия для вошедшего пользователя.
     *
     * @param int                  $id           Идентификатор книги.
     * @param array<string, string> $reviewErrors Ошибки формы отзыва (если форма была отправлена неверно).
     * @param array<string, string> $reviewValues Введённые значения формы отзыва.
     * @return void
     */
    public function show(int $id, array $reviewErrors = [], array $reviewValues = []): void
    {
        $book = (new BookModel())->find($id);
        if ($book === null) {
            abort(404, 'Такой книги нет в каталоге.');
        }

        $userId = Auth::id();
        $myReview = $userId ? (new ReviewModel())->find($userId, $id) : null;

        View::render('books/show', [
            'title'        => $book['title'],
            'book'         => $book,
            'reviews'      => (new ReviewModel())->forBook($id),
            'myReview'     => $myReview,
            'entry'        => $userId ? (new LibraryModel())->find($userId, $id) : null,
            'reviewErrors' => $reviewErrors,
            'reviewValues' => $reviewValues ?: ($myReview ?? []),
        ]);
    }

    /**
     * Читает и очищает параметры поиска из адресной строки.
     *
     * @return array<string, mixed> Фильтры: q, genre_id, language, year_from, year_to, sort.
     */
    private function filters(): array
    {
        $language = get_string('language');
        $sort = get_string('sort');

        return [
            'q'         => mb_substr(get_string('q'), 0, 100),
            'genre_id'  => (int) get_string('genre_id'),
            'language'  => isset(BookModel::LANGUAGES[$language]) ? $language : '',
            'year_from' => (int) get_string('year_from'),
            'year_to'   => (int) get_string('year_to'),
            'sort'      => isset(BookModel::SORTS[$sort]) ? $sort : 'new',
        ];
    }
}
