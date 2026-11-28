<?php
declare(strict_types=1);

/**
 * Заполняет базу стартовыми данными: администратор, тестовый читатель, книги и отзывы.
 * Запуск из корня проекта: php scripts/seed.php
 * Скрипт безопасно запускать повторно: уже существующие данные не дублируются.
 */

require dirname(__DIR__) . '/src/autoload.php';

use App\Core\Database;
use App\Models\BookModel;
use App\Models\GenreModel;
use App\Models\LibraryModel;
use App\Models\ReviewModel;
use App\Models\UserModel;

$db = Database::connection();
$users = new UserModel();

/** Учётные записи для входа после установки. */
$accounts = [
    ['admin', 'admin@example.com', 'Admin12345', 'admin'],
    ['reader', 'reader@example.com', 'Reader12345', 'user'],
];
$ids = [];
foreach ($accounts as [$username, $email, $password, $role]) {
    $found = $users->findByLogin($username);
    $ids[$username] = $found ? (int) $found['id'] : $users->create($username, $email, $password, $role);
}

$books = new BookModel();
if ($books->count() === 0) {
    $genreIds = array_column((new GenreModel())->all(), 'id', 'name');

    // [название, автор, жанр, год, страниц, язык, описание]
    $catalog = [
        ['Преступление и наказание', 'Фёдор Достоевский', 'Классика', 1866, 672, 'ru', 'Роман о студенте Раскольникове, совершившем убийство, и о цене этого поступка.'],
        ['Мастер и Маргарита', 'Михаил Булгаков', 'Роман', 1967, 480, 'ru', 'Визит дьявола в Москву 1930-х и история любви Мастера и Маргариты.'],
        ['Dune', 'Frank Herbert', 'Фантастика', 1965, 688, 'en', 'Эпос о пустынной планете Арракис и борьбе за пряность.'],
        ['Гарри Поттер и философский камень', 'Дж. К. Роулинг', 'Фэнтези', 1997, 432, 'ru', 'Первая книга о мальчике-волшебнике и школе Хогвартс.'],
        ['Убийство в «Восточном экспрессе»', 'Агата Кристи', 'Детектив', 1934, 320, 'ru', 'Эркюль Пуаро расследует убийство в заснеженном поезде.'],
        ['Краткая история времени', 'Стивен Хокинг', 'Научпоп', 1988, 256, 'ru', 'Популярный рассказ о Вселенной, чёрных дырах и природе времени.'],
        ['Clean Code', 'Robert C. Martin', 'Программирование', 2008, 464, 'en', 'Как писать читаемый и поддерживаемый код.'],
        ['PHP и MySQL. Исчерпывающее руководство', 'Ларри Ульман', 'Программирование', 2012, 616, 'ru', 'Подробное практическое руководство по веб-разработке на PHP.'],
        ['Война и мир', 'Лев Толстой', 'Классика', 1869, 1300, 'ru', 'Эпопея о русском обществе эпохи наполеоновских войн.'],
        ['Sapiens', 'Yuval Noah Harari', 'История', 2011, 512, 'en', 'Краткая история человечества от древности до наших дней.'],
        ['1984', 'George Orwell', 'Фантастика', 1949, 328, 'en', 'Антиутопия о тотальном контроле и переписывании истории.'],
        ['Властелин колец', 'Дж. Р. Р. Толкин', 'Фэнтези', 1954, 1180, 'ru', 'Путешествие хоббита Фродо, чтобы уничтожить Кольцо Всевластья.'],
    ];

    $bookIds = [];
    foreach ($catalog as [$title, $author, $genre, $year, $pages, $lang, $description]) {
        $bookIds[$title] = $books->create([
            'genre_id'         => $genreIds[$genre] ?? null,
            'title'            => $title,
            'author'           => $author,
            'publication_year' => $year,
            'pages'            => $pages,
            'language'         => $lang,
            'description'      => $description,
        ]);
    }

    // Демонстрационная библиотека и отзывы читателя.
    $library = new LibraryModel();
    $library->add($ids['reader'], ['book_id' => $bookIds['Dune'], 'status' => 'reading', 'current_page' => 210, 'started_at' => date('Y-m-d', strtotime('-10 days')), 'note' => 'Очень затягивает']);
    $library->add($ids['reader'], ['book_id' => $bookIds['1984'], 'status' => 'finished', 'current_page' => 328, 'started_at' => date('Y-m-d', strtotime('-40 days')), 'note' => null]);
    $library->add($ids['reader'], ['book_id' => $bookIds['Clean Code'], 'status' => 'planned', 'current_page' => 0, 'started_at' => null, 'note' => null]);

    $reviews = new ReviewModel();
    $reviews->save($ids['reader'], $bookIds['1984'], 5, 'Страшная и очень актуальная книга. Читается на одном дыхании.');
    $reviews->save($ids['admin'], $bookIds['Dune'], 5, 'Лучшая научная фантастика, которую я читал.');
    $reviews->save($ids['reader'], $bookIds['Dune'], 4, 'Мир проработан великолепно, но начало читается тяжело.');
}

echo "Готово.\n";
echo "Администратор: admin / Admin12345\n";
echo "Читатель:      reader / Reader12345\n";
