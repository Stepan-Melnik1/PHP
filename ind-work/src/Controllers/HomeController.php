<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\View;
use App\Models\BookModel;
use App\Models\GenreModel;
use App\Models\ReviewModel;
use App\Models\UserModel;

/**
 * Главная страница: общедоступный раздел, все блоки берутся из базы данных.
 */
final class HomeController
{
    /**
     * Показывает главную: новые книги, лучшие по оценкам, популярные жанры и счётчики.
     *
     * @return void
     */
    public function index(): void
    {
        $books = new BookModel();

        View::render('home', [
            'title'   => 'Главная',
            'latest'  => $books->search(['sort' => 'new'], 6, 0),
            'top'     => $books->topRated(3),
            'genres'  => (new GenreModel())->popular(5),
            'stats'   => [
                'books'   => $books->count(),
                'users'   => (new UserModel())->count(),
                'reviews' => (new ReviewModel())->count(),
            ],
        ]);
    }
}
