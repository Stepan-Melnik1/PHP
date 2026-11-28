<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Validator;
use App\Models\BookModel;
use App\Models\ReviewModel;

/**
 * Отзывы о книгах: создание, замена и удаление.
 */
final class ReviewController
{
    /**
     * Сохраняет отзыв текущего пользователя о книге (повторная отправка заменяет прежний отзыв).
     *
     * @param int $bookId Идентификатор книги.
     * @return void
     */
    public function store(int $bookId): void
    {
        Auth::requireLogin();
        Csrf::check();

        if ((new BookModel())->find($bookId) === null) {
            abort(404, 'Такой книги нет в каталоге.');
        }

        $v = new Validator($_POST);
        $v->integer('rating', 'Оценка', 1, 5);
        $v->required('body', 'Отзыв');
        $v->length('body', 'Отзыв', 10, 2000);

        if ($v->fails()) {
            http_response_code(422);
            (new BookController())->show($bookId, $v->errors(), old_input());
            return;
        }

        (new ReviewModel())->save((int) Auth::id(), $bookId, (int) $v->value('rating'), $v->value('body'));
        flash('success', 'Спасибо! Ваш отзыв сохранён.');
        redirect('/books/' . $bookId);
    }

    /**
     * Удаляет отзыв. Это может сделать автор отзыва или администратор.
     *
     * @param int $id Идентификатор отзыва.
     * @return void
     */
    public function destroy(int $id): void
    {
        Auth::requireLogin();
        Csrf::check();

        $reviews = new ReviewModel();
        $review = $reviews->findById($id);
        if ($review === null) {
            abort(404, 'Отзыв не найден.');
        }
        if (!Auth::isAdmin() && (int) $review['user_id'] !== Auth::id()) {
            abort(403, 'Нельзя удалить чужой отзыв.');
        }

        $reviews->delete($id);
        flash('success', 'Отзыв удалён.');
        redirect('/books/' . (int) $review['book_id']);
    }
}
