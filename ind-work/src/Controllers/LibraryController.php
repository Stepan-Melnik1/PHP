<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Validator;
use App\Core\View;
use App\Models\BookModel;
use App\Models\LibraryModel;

/**
 * «Моя библиотека»: книги пользователя, статус и прогресс чтения. Только для вошедших.
 */
final class LibraryController
{
    /**
     * Показывает библиотеку пользователя с прогрессом по каждой книге.
     *
     * @return void
     */
    public function index(): void
    {
        Auth::requireLogin();
        $library = new LibraryModel();

        View::render('library/index', [
            'title'   => 'Моя библиотека',
            'entries' => $library->forUser((int) Auth::id()),
            'counts'  => $library->statusCounts((int) Auth::id()),
        ]);
    }

    /**
     * Показывает форму добавления книги в библиотеку (книга может быть выбрана заранее через ?book=id).
     *
     * @return void
     */
    public function create(): void
    {
        Auth::requireLogin();
        $this->renderForm(null, [
            'book_id'      => (string) (int) get_string('book'),
            'status'       => 'planned',
            'current_page' => '0',
        ], []);
    }

    /**
     * Сохраняет новую запись в библиотеке.
     *
     * @return void
     */
    public function store(): void
    {
        Auth::requireLogin();
        Csrf::check();

        $bookId = (int) post_string('book_id');
        $book = $bookId > 0 ? (new BookModel())->find($bookId) : null;
        $v = $this->validate($_POST, $book);

        if (!$v->fails() && (new LibraryModel())->find((int) Auth::id(), $bookId) !== null) {
            $v->addError('book_id', 'Эта книга уже есть в вашей библиотеке.');
        }
        if ($v->fails()) {
            http_response_code(422);
            $this->renderForm(null, old_input(), $v->errors());
            return;
        }

        $data = $this->normalize($v, $book) + ['book_id' => $bookId];
        (new LibraryModel())->add((int) Auth::id(), $data);
        flash('success', 'Книга добавлена в вашу библиотеку.');
        redirect('/library');
    }

    /**
     * Показывает форму редактирования записи (статус, страница, заметка).
     *
     * @param int $id Идентификатор записи библиотеки.
     * @return void
     */
    public function edit(int $id): void
    {
        $entry = $this->ownEntry($id);
        $this->renderForm($entry, [
            'status'       => $entry['status'],
            'current_page' => (string) $entry['current_page'],
            'started_at'   => (string) ($entry['started_at'] ?? ''),
            'note'         => (string) ($entry['note'] ?? ''),
        ], []);
    }

    /**
     * Сохраняет изменения записи.
     *
     * @param int $id Идентификатор записи библиотеки.
     * @return void
     */
    public function update(int $id): void
    {
        $entry = $this->ownEntry($id);
        Csrf::check();

        $book = (new BookModel())->find((int) $entry['book_id']);
        $v = $this->validate($_POST, $book);
        if ($v->fails()) {
            http_response_code(422);
            $this->renderForm($entry, old_input(), $v->errors());
            return;
        }

        (new LibraryModel())->update($id, $this->normalize($v, $book));
        flash('success', 'Прогресс сохранён.');
        redirect('/library');
    }

    /**
     * Убирает книгу из библиотеки.
     *
     * @param int $id Идентификатор записи библиотеки.
     * @return void
     */
    public function destroy(int $id): void
    {
        $this->ownEntry($id);
        Csrf::check();
        (new LibraryModel())->delete($id);
        flash('success', 'Книга убрана из вашей библиотеки.');
        redirect('/library');
    }

    /**
     * Загружает запись и проверяет, что она принадлежит текущему пользователю.
     *
     * @param int $id Идентификатор записи.
     * @return array<string, mixed> Запись библиотеки.
     */
    private function ownEntry(int $id): array
    {
        Auth::requireLogin();
        $entry = (new LibraryModel())->findById($id);
        if ($entry === null) {
            abort(404, 'Запись не найдена.');
        }
        if ((int) $entry['user_id'] !== Auth::id()) {
            abort(403, 'Это не ваша запись.');
        }
        return $entry;
    }

    /**
     * Проверяет данные формы библиотеки.
     *
     * @param array<string, mixed>     $input Данные формы.
     * @param array<string, mixed>|null $book  Выбранная книга каталога (null, если не найдена).
     * @return Validator Результат проверки.
     */
    private function validate(array $input, ?array $book): Validator
    {
        $v = new Validator($input);
        if ($book === null) {
            $v->addError('book_id', 'Выберите книгу из каталога.');
        }
        $v->inArray('status', 'Статус', array_keys(LibraryModel::STATUSES));
        $max = $book !== null ? (int) $book['pages'] : 10000;
        $v->integer('current_page', 'Текущая страница', 0, $max, false);
        $v->date('started_at', 'Дата начала');
        $v->length('note', 'Заметка', 0, 500);
        return $v;
    }

    /**
     * Приводит проверенные данные к виду для БД:
     * «Прочитано» = последняя страница, «В планах» = страница 0.
     *
     * @param Validator                $v    Проверенные данные формы.
     * @param array<string, mixed>|null $book Книга каталога.
     * @return array<string, mixed> Поля status, current_page, started_at, note.
     */
    private function normalize(Validator $v, ?array $book): array
    {
        $status = $v->value('status');
        $page = (int) $v->value('current_page');
        if ($status === 'finished' && $book !== null) {
            $page = (int) $book['pages'];
        } elseif ($status === 'planned') {
            $page = 0;
        }

        return [
            'status'       => $status,
            'current_page' => $page,
            'started_at'   => $v->value('started_at') ?: null,
            'note'         => $v->value('note') ?: null,
        ];
    }

    /**
     * Выводит форму добавления или редактирования.
     *
     * @param array<string, mixed>|null $entry  Редактируемая запись (null при добавлении).
     * @param array<string, string>     $values Значения полей.
     * @param array<string, string>     $errors Ошибки полей.
     * @return void
     */
    private function renderForm(?array $entry, array $values, array $errors): void
    {
        View::render('library/form', [
            'title'  => $entry ? 'Прогресс чтения' : 'Добавить в библиотеку',
            'entry'  => $entry,
            'books'  => (new BookModel())->options(),
            'values' => $values,
            'errors' => $errors,
        ]);
    }
}
