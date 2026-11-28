<?php
declare(strict_types=1);

/**
 * Единая точка входа: сюда попадают все запросы. Здесь запускается сессия и описаны маршруты.
 */

use App\Controllers\AdminBookController;
use App\Controllers\AdminController;
use App\Controllers\AdminGenreController;
use App\Controllers\AuthController;
use App\Controllers\BookController;
use App\Controllers\HomeController;
use App\Controllers\LibraryController;
use App\Controllers\ReviewController;
use App\Core\Config;
use App\Core\Router;

require dirname(__DIR__) . '/src/autoload.php';

// Заголовки безопасности и защищённые cookie сессии.
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'");
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();

$router = new Router();

// Публичная часть
$router->get('/', [HomeController::class, 'index']);
$router->get('/books', [BookController::class, 'index']);
$router->get('/books/{id}', [BookController::class, 'show']);

// Аутентификация
$router->get('/register', [AuthController::class, 'showRegister']);
$router->post('/register', [AuthController::class, 'register']);
$router->get('/login', [AuthController::class, 'showLogin']);
$router->post('/login', [AuthController::class, 'login']);
$router->post('/logout', [AuthController::class, 'logout']);

// Отзывы
$router->post('/books/{id}/review', [ReviewController::class, 'store']);
$router->post('/reviews/{id}/delete', [ReviewController::class, 'destroy']);

// Моя библиотека (только для вошедших)
$router->get('/library', [LibraryController::class, 'index']);
$router->get('/library/create', [LibraryController::class, 'create']);
$router->post('/library/create', [LibraryController::class, 'store']);
$router->get('/library/{id}/edit', [LibraryController::class, 'edit']);
$router->post('/library/{id}/edit', [LibraryController::class, 'update']);
$router->post('/library/{id}/delete', [LibraryController::class, 'destroy']);

// Админ-панель (только для роли admin)
$router->get('/admin', [AdminController::class, 'index']);
$router->get('/admin/users', [AdminController::class, 'users']);
$router->get('/admin/users/create', [AdminController::class, 'createAdminForm']);
$router->post('/admin/users/create', [AdminController::class, 'createAdmin']);
$router->post('/admin/users/{id}/role', [AdminController::class, 'changeRole']);
$router->post('/admin/users/{id}/delete', [AdminController::class, 'deleteUser']);

$router->get('/admin/books', [AdminBookController::class, 'index']);
$router->get('/admin/books/create', [AdminBookController::class, 'create']);
$router->post('/admin/books/create', [AdminBookController::class, 'store']);
$router->get('/admin/books/{id}/edit', [AdminBookController::class, 'edit']);
$router->post('/admin/books/{id}/edit', [AdminBookController::class, 'update']);
$router->post('/admin/books/{id}/delete', [AdminBookController::class, 'destroy']);

$router->get('/admin/genres', [AdminGenreController::class, 'index']);
$router->post('/admin/genres/create', [AdminGenreController::class, 'store']);
$router->post('/admin/genres/{id}/edit', [AdminGenreController::class, 'update']);
$router->post('/admin/genres/{id}/delete', [AdminGenreController::class, 'destroy']);

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

try {
    $router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $path);
} catch (Throwable $e) {
    error_log((string) $e);
    abort(500, Config::get('app.debug') ? $e->getMessage() : 'Внутренняя ошибка сервера. Попробуйте позже.');
}
