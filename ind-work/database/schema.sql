-- Схема базы данных проекта «Библиотека книг» (PostgreSQL)
-- Запуск: psql -U postgres -d library_db -f database/schema.sql

DROP TABLE IF EXISTS reviews, user_books, books, genres, users CASCADE;

-- Пользователи. Пароль хранится только в виде хеша (password_hash).
CREATE TABLE users (
    id            SERIAL PRIMARY KEY,
    username      VARCHAR(30)  NOT NULL,
    email         VARCHAR(120) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role          VARCHAR(10)  NOT NULL DEFAULT 'user' CHECK (role IN ('user', 'admin')),
    created_at    TIMESTAMP    NOT NULL DEFAULT NOW()
);

-- Уникальность без учёта регистра: Ivan и ivan считаются одним логином.
CREATE UNIQUE INDEX users_username_lower_uq ON users (LOWER(username));
CREATE UNIQUE INDEX users_email_lower_uq    ON users (LOWER(email));

-- Справочник жанров (источник для выпадающих списков).
CREATE TABLE genres (
    id   SERIAL PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE
);

-- Каталог книг. Добавлять и менять книги может только администратор.
CREATE TABLE books (
    id               SERIAL PRIMARY KEY,
    genre_id         INTEGER      REFERENCES genres (id) ON DELETE SET NULL,
    title            VARCHAR(150) NOT NULL,
    author           VARCHAR(100) NOT NULL,
    publication_year SMALLINT     NOT NULL CHECK (publication_year BETWEEN 1000 AND 2100),
    pages            INTEGER      NOT NULL CHECK (pages BETWEEN 1 AND 10000),
    language         VARCHAR(2)   NOT NULL DEFAULT 'ru' CHECK (language IN ('ru', 'en', 'ro')),
    description      TEXT,
    created_at       TIMESTAMP    NOT NULL DEFAULT NOW()
);

CREATE INDEX books_genre_idx ON books (genre_id);

-- «Моя библиотека»: книга пользователя со статусом и прогрессом чтения.
CREATE TABLE user_books (
    id           SERIAL PRIMARY KEY,
    user_id      INTEGER     NOT NULL REFERENCES users (id) ON DELETE CASCADE,
    book_id      INTEGER     NOT NULL REFERENCES books (id) ON DELETE CASCADE,
    status       VARCHAR(10) NOT NULL DEFAULT 'planned' CHECK (status IN ('planned', 'reading', 'finished')),
    current_page INTEGER     NOT NULL DEFAULT 0 CHECK (current_page >= 0),
    started_at   DATE,
    note         VARCHAR(500),
    UNIQUE (user_id, book_id)
);

-- Отзывы: один отзыв пользователя на книгу.
CREATE TABLE reviews (
    id         SERIAL PRIMARY KEY,
    user_id    INTEGER   NOT NULL REFERENCES users (id) ON DELETE CASCADE,
    book_id    INTEGER   NOT NULL REFERENCES books (id) ON DELETE CASCADE,
    rating     SMALLINT  NOT NULL CHECK (rating BETWEEN 1 AND 5),
    body       TEXT      NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT NOW(),
    UNIQUE (user_id, book_id)
);

INSERT INTO genres (name) VALUES
    ('Фантастика'),
    ('Фэнтези'),
    ('Детектив'),
    ('Классика'),
    ('Научпоп'),
    ('Программирование'),
    ('История'),
    ('Роман');
