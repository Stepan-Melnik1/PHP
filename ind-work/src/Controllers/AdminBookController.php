<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Validator;
use App\Core\View;
use App\Models\BookModel;
use App\Models\GenreModel;

/**
 * Управление каталогом книг (добавление, изменение, удаление). Только для администратора.
 */
final class AdminBookController
{
    /**
     * Показывает таблицу всех книг каталога.
     *
     * @return void
     */
    public function index(): void
    {
        Auth::requireAdmin();
        View::render('admin/books', [
            'title' => 'Книги каталога',
            'books' => (new BookModel())->search(['sort' => 'new'], 500, 0),
        ]);
    }

    /**
     * Показывает пустую форму новой книги.
     *
     * @return void
     */
    public function create(): void
    {
        Auth::requireAdmin();
        $this->renderForm('Новая книга', '/admin/books/create', ['language' => 'ru'], []);
    }

    /**
     * Проверяет форму и добавляет книгу в каталог.
     *
     * @return void
     */
    public function store(): void
    {
        Auth::requireAdmin();
        Csrf::check();

        $v = $this->validate();
        if ($v->fails()) {
            http_response_code(422);
            $this->renderForm('Новая книга', '/admin/books/create', old_input(), $v->errors());
            return;
        }

        $id = (new BookModel())->create($this->data($v));
        flash('success', 'Книга добавлена в каталог.');
        redirect('/books/' . $id);
    }

    /**
     * Показывает форму редактирования книги.
     *
     * @param int $id Идентификатор книги.
     * @return void
     */
    public function edit(int $id): void
    {
        Auth::requireAdmin();
        $book = (new BookModel())->find($id);
        if ($book === null) {
            abort(404, 'Книга не найдена.');
        }
        $values = array_map(static fn($x) => (string) $x, $book);
        $this->renderForm('Редактирование книги', "/admin/books/$id/edit", $values, []);
    }

    /**
     * Проверяет форму и сохраняет изменения книги.
     *
     * @param int $id Идентификатор книги.
     * @return void
     */
    public function update(int $id): void
    {
        Auth::requireAdmin();
        Csrf::check();

        $books = new BookModel();
        if ($books->find($id) === null) {
            abort(404, 'Книга не найдена.');
        }

        $v = $this->validate();
        if ($v->fails()) {
            http_response_code(422);
            $this->renderForm('Редактирование книги', "/admin/books/$id/edit", old_input(), $v->errors());
            return;
        }

        $books->update($id, $this->data($v));
        flash('success', 'Изменения сохранены.');
        redirect('/books/' . $id);
    }

    /**
     * Удаляет книгу из каталога (вместе с отзывами и записями в библиотеках).
     *
     * @param int $id Идентификатор книги.
     * @return void
     */
    public function destroy(int $id): void
    {
        Auth::requireAdmin();
        Csrf::check();
        (new BookModel())->delete($id);
        flash('success', 'Книга удалена из каталога.');
        redirect('/admin/books');
    }

    /**
     * Серверная проверка формы книги.
     *
     * @return Validator Результат проверки данных из $_POST.
     */
    private function validate(): Validator
    {
        $genreIds = array_column((new GenreModel())->all(), 'id');

        $v = new Validator($_POST);
        $v->required('title', 'Название');
        $v->length('title', 'Название', 1, 150);
        $v->required('author', 'Автор');
        $v->length('author', 'Автор', 2, 100);
        $v->inArray('genre_id', 'Жанр', $genreIds);
        $v->integer('publication_year', 'Год издания', 1000, (int) date('Y') + 1);
        $v->integer('pages', 'Количество страниц', 1, 10000);
        $v->inArray('language', 'Язык', array_keys(BookModel::LANGUAGES));
        $v->length('description', 'Описание', 0, 3000);
        return $v;
    }

    /**
     * Преобразует проверенные данные формы в поля для БД.
     *
     * @param Validator $v Успешно проверенные данные.
     * @return array<string, mixed> Поля книги.
     */
    private function data(Validator $v): array
    {
        return [
            'genre_id'         => (int) $v->value('genre_id'),
            'title'            => $v->value('title'),
            'author'           => $v->value('author'),
            'publication_year' => (int) $v->value('publication_year'),
            'pages'            => (int) $v->value('pages'),
            'language'         => $v->value('language'),
            'description'      => $v->value('description') ?: null,
        ];
    }

    /**
     * Выводит форму книги.
     *
     * @param string                $title  Заголовок страницы.
     * @param string                $action Адрес, на который отправляется форма.
     * @param array<string, string> $values Значения полей.
     * @param array<string, string> $errors Ошибки полей.
     * @return void
     */
    private function renderForm(string $title, string $action, array $values, array $errors): void
    {
        View::render('admin/book_form', [
            'title'  => $title,
            'action' => $action,
            'values' => $values,
            'errors' => $errors,
            'genres' => (new GenreModel())->all(),
        ]);
    }
}
