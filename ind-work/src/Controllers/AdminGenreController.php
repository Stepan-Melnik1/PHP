<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Validator;
use App\Core\View;
use App\Models\GenreModel;

/**
 * Управление справочником жанров. Только для администратора.
 */
final class AdminGenreController
{
    /**
     * Показывает список жанров с количеством книг и форму добавления.
     *
     * @return void
     */
    public function index(): void
    {
        Auth::requireAdmin();
        View::render('admin/genres', [
            'title'  => 'Жанры',
            'genres' => (new GenreModel())->allWithCounts(),
        ]);
    }

    /**
     * Добавляет новый жанр.
     *
     * @return void
     */
    public function store(): void
    {
        Auth::requireAdmin();
        Csrf::check();

        $error = $this->checkName(0);
        if ($error === null) {
            (new GenreModel())->create(post_string('name'));
            flash('success', 'Жанр добавлен.');
        } else {
            flash('error', $error);
        }
        redirect('/admin/genres');
    }

    /**
     * Переименовывает жанр.
     *
     * @param int $id Идентификатор жанра.
     * @return void
     */
    public function update(int $id): void
    {
        Auth::requireAdmin();
        Csrf::check();

        $genres = new GenreModel();
        if ($genres->find($id) === null) {
            abort(404, 'Жанр не найден.');
        }

        $error = $this->checkName($id);
        if ($error === null) {
            $genres->rename($id, post_string('name'));
            flash('success', 'Жанр переименован.');
        } else {
            flash('error', $error);
        }
        redirect('/admin/genres');
    }

    /**
     * Удаляет жанр. У книг этого жанра поле жанра становится пустым.
     *
     * @param int $id Идентификатор жанра.
     * @return void
     */
    public function destroy(int $id): void
    {
        Auth::requireAdmin();
        Csrf::check();
        (new GenreModel())->delete($id);
        flash('success', 'Жанр удалён.');
        redirect('/admin/genres');
    }

    /**
     * Проверяет название жанра из формы: длина и уникальность.
     *
     * @param int $excludeId Идентификатор жанра, который не учитывается при проверке уникальности.
     * @return string|null Текст ошибки или null, если название корректно.
     */
    private function checkName(int $excludeId): ?string
    {
        $v = new Validator($_POST);
        $v->required('name', 'Название жанра');
        $v->length('name', 'Название жанра', 2, 50);
        if ($v->fails()) {
            return $v->errors()['name'];
        }
        if ((new GenreModel())->nameExists($v->value('name'), $excludeId)) {
            return 'Жанр с таким названием уже существует.';
        }
        return null;
    }
}
