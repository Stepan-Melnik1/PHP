<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Validator;
use App\Core\View;
use App\Models\BookModel;
use App\Models\GenreModel;
use App\Models\ReviewModel;
use App\Models\UserModel;

/**
 * Админ-панель: сводка, список пользователей, смена ролей, создание администраторов.
 * Все методы доступны только роли admin.
 */
final class AdminController
{
    /**
     * Показывает сводку по системе.
     *
     * @return void
     */
    public function index(): void
    {
        Auth::requireAdmin();
        View::render('admin/dashboard', [
            'title' => 'Админ-панель',
            'stats' => [
                'users'   => (new UserModel())->count(),
                'books'   => (new BookModel())->count(),
                'genres'  => count((new GenreModel())->all()),
                'reviews' => (new ReviewModel())->count(),
            ],
        ]);
    }

    /**
     * Показывает список пользователей с количеством добавленных ими книг.
     *
     * @return void
     */
    public function users(): void
    {
        Auth::requireAdmin();
        View::render('admin/users', [
            'title' => 'Пользователи',
            'users' => (new UserModel())->allWithBookCount(),
        ]);
    }

    /**
     * Меняет роль пользователя. Свою роль менять нельзя, чтобы не потерять доступ.
     *
     * @param int $id Идентификатор пользователя.
     * @return void
     */
    public function changeRole(int $id): void
    {
        Auth::requireAdmin();
        Csrf::check();

        $role = post_string('role');
        $users = new UserModel();

        if ($id === Auth::id()) {
            flash('error', 'Свою роль изменить нельзя.');
        } elseif ($users->findById($id) === null) {
            flash('error', 'Пользователь не найден.');
        } elseif (!in_array($role, ['user', 'admin'], true)) {
            flash('error', 'Некорректная роль.');
        } else {
            $users->updateRole($id, $role);
            flash('success', 'Роль пользователя обновлена.');
        }
        redirect('/admin/users');
    }

    /**
     * Удаляет пользователя вместе с его библиотекой и отзывами. Себя удалить нельзя.
     *
     * @param int $id Идентификатор пользователя.
     * @return void
     */
    public function deleteUser(int $id): void
    {
        Auth::requireAdmin();
        Csrf::check();

        $users = new UserModel();
        if ($id === Auth::id()) {
            flash('error', 'Нельзя удалить свой собственный аккаунт.');
        } elseif ($users->findById($id) === null) {
            flash('error', 'Пользователь не найден.');
        } else {
            $users->delete($id);
            flash('success', 'Пользователь удалён.');
        }
        redirect('/admin/users');
    }

    /**
     * Показывает форму создания учётной записи администратора.
     *
     * @return void
     */
    public function createAdminForm(): void
    {
        Auth::requireAdmin();
        View::render('admin/user_create', ['title' => 'Новый администратор', 'errors' => [], 'values' => []]);
    }

    /**
     * Создаёт нового администратора.
     *
     * @return void
     */
    public function createAdmin(): void
    {
        Auth::requireAdmin();
        Csrf::check();

        $v = new Validator($_POST);
        $v->required('username', 'Логин');
        $v->length('username', 'Логин', 3, 30);
        $v->pattern('username', '/^[A-Za-z0-9_]+$/', 'Логин: только латинские буквы, цифры и знак «_».');
        $v->required('email', 'E-mail');
        $v->email('email');
        $v->length('email', 'E-mail', 5, 120);
        $v->password('password');
        $v->matches('password_confirm', 'password', 'Пароли не совпадают.');

        $users = new UserModel();
        if (!$v->fails()) {
            if ($users->usernameExists($v->value('username'))) {
                $v->addError('username', 'Этот логин уже занят.');
            }
            if ($users->emailExists($v->value('email'))) {
                $v->addError('email', 'Пользователь с таким e-mail уже есть.');
            }
        }
        if ($v->fails()) {
            http_response_code(422);
            View::render('admin/user_create', [
                'title'  => 'Новый администратор',
                'errors' => $v->errors(),
                'values' => old_input(),
            ]);
            return;
        }

        $users->create($v->value('username'), $v->value('email'), (string) $_POST['password'], 'admin');
        flash('success', 'Администратор «' . $v->value('username') . '» создан.');
        redirect('/admin/users');
    }
}
