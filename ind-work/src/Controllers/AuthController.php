<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Validator;
use App\Core\View;
use App\Models\UserModel;

/**
 * Регистрация, вход и выход пользователей.
 */
final class AuthController
{
    /**
     * Показывает форму регистрации (вошедших пользователей отправляет на главную).
     *
     * @return void
     */
    public function showRegister(): void
    {
        if (Auth::check()) {
            redirect('/');
        }
        View::render('auth/register', ['title' => 'Регистрация', 'errors' => [], 'values' => []]);
    }

    /**
     * Обрабатывает регистрацию: проверяет данные, создаёт аккаунт и сразу выполняет вход.
     *
     * @return void
     */
    public function register(): void
    {
        Csrf::check();
        if (Auth::check()) {
            redirect('/');
        }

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
                $v->addError('email', 'Пользователь с таким e-mail уже зарегистрирован.');
            }
        }

        if ($v->fails()) {
            http_response_code(422);
            View::render('auth/register', ['title' => 'Регистрация', 'errors' => $v->errors(), 'values' => old_input()]);
            return;
        }

        $id = $users->create($v->value('username'), $v->value('email'), (string) $_POST['password']);
        Auth::login($id);
        flash('success', 'Аккаунт создан. Добро пожаловать!');
        redirect('/');
    }

    /**
     * Показывает форму входа.
     *
     * @return void
     */
    public function showLogin(): void
    {
        if (Auth::check()) {
            redirect('/');
        }
        View::render('auth/login', ['title' => 'Вход', 'errors' => [], 'values' => []]);
    }

    /**
     * Обрабатывает вход по логину (или e-mail) и паролю.
     * Сообщение об ошибке одинаково для неверного логина и пароля — это не раскрывает, какие аккаунты существуют.
     *
     * @return void
     */
    public function login(): void
    {
        Csrf::check();

        $login = post_string('login');
        $password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
        $user = $login !== '' ? (new UserModel())->findByLogin($login) : null;

        if ($user === null || !password_verify($password, $user['password_hash'])) {
            http_response_code(422);
            View::render('auth/login', [
                'title'  => 'Вход',
                'errors' => ['form' => 'Неверный логин или пароль.'],
                'values' => ['login' => $login],
            ]);
            return;
        }

        Auth::login((int) $user['id']);
        flash('success', 'Вы вошли как ' . $user['username'] . '.');

        $intended = $_SESSION['intended'] ?? '/';
        unset($_SESSION['intended']);
        redirect(is_string($intended) ? $intended : '/');
    }

    /**
     * Выполняет выход из аккаунта.
     *
     * @return void
     */
    public function logout(): void
    {
        Csrf::check();
        Auth::logout();
        flash('info', 'Вы вышли из аккаунта.');
        redirect('/');
    }
}
