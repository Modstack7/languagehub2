-- ===========================================
-- Language Hub — SQL Schema
-- База данных языкового центра
-- ===========================================

CREATE DATABASE IF NOT EXISTS language_center CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE language_center;

-- -------------------------------------------------------
-- Таблица 1: users — Пользователи сайта
-- Хранит всех зарегистрированных пользователей.
-- Используется при входе, регистрации и в личном кабинете.
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    username   VARCHAR(100) NOT NULL,
    email      VARCHAR(150) NOT NULL UNIQUE,
    password   VARCHAR(255) NOT NULL,
    phone      VARCHAR(20),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- -------------------------------------------------------
-- Таблица 2: languages — Языки обучения
-- Справочник языков, которые предлагает центр.
-- Используется при создании курсов.
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS languages (
    id   INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    flag VARCHAR(10)
);

INSERT IGNORE INTO languages (name, flag) VALUES
('Английский', '🇬🇧'),
('Немецкий',   '🇩🇪'),
('Испанский',  '🇪🇸'),
('Французский','🇫🇷'),
('Китайский',  '🇨🇳');

-- -------------------------------------------------------
-- Таблица 3: teachers — Преподаватели
-- Хранит информацию о преподавателях центра.
-- Привязывается к курсам.
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS teachers (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    full_name   VARCHAR(150) NOT NULL,
    bio         TEXT,
    experience  INT DEFAULT 0,   -- лет опыта
    language_id INT,
    FOREIGN KEY (language_id) REFERENCES languages(id)
);

INSERT IGNORE INTO teachers (id, full_name, bio, experience, language_id) VALUES
(1, 'Анна Смирнова',   'Сертифицированный преподаватель английского, CELTA', 8, 1),
(2, 'Дмитрий Волков',  'Магистр германской филологии, Берлин', 6, 2),
(3, 'Мария Кузнецова', 'Жила в Мадриде 5 лет, носитель уровня C2', 5, 3);

-- -------------------------------------------------------
-- Таблица 4: courses — Курсы
-- Каталог всех курсов языкового центра.
-- Связана с языком и преподавателем.
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS courses (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    title       VARCHAR(150) NOT NULL,
    language_id INT NOT NULL,
    teacher_id  INT,
    level       VARCHAR(20),    -- A1, A2, B1, B2, C1...
    duration    VARCHAR(50),    -- например "3 месяца"
    price       INT DEFAULT 0,
    description TEXT,
    FOREIGN KEY (language_id) REFERENCES languages(id),
    FOREIGN KEY (teacher_id)  REFERENCES teachers(id)
);

INSERT IGNORE INTO courses (id, title, language_id, teacher_id, level, duration, price, description) VALUES
(1, 'Английский для начинающих', 1, 1, 'A1-A2', '3 месяца', 12000, 'Базовый курс'),
(2, 'Деловой английский',        1, 1, 'B2-C1', '4 месяца', 18000, 'Для карьеры'),
(3, 'Немецкий с нуля',           2, 2, 'A1',    '3 месяца', 13000, 'Начальный уровень'),
(4, 'Испанский разговорный',     3, 3, 'A2-B1', '2 месяца', 10000, 'Разговорная практика');

-- -------------------------------------------------------
-- Таблица 5: enrollments — Записи на курсы
-- Фиксирует, какой пользователь на какой курс записался.
-- Связывает users и courses.
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS enrollments (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT NOT NULL,
    course_id   INT NOT NULL,
    enrolled_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status      VARCHAR(30) DEFAULT 'active',  -- active / completed / cancelled
    FOREIGN KEY (user_id)   REFERENCES users(id)   ON DELETE CASCADE,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
    UNIQUE KEY unique_enrollment (user_id, course_id)
);

-- -------------------------------------------------------
-- Таблица 6: lessons — Уроки
-- Каждый курс состоит из нескольких уроков.
-- Привязана к курсу.
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS lessons (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    course_id   INT NOT NULL,
    title       VARCHAR(200) NOT NULL,
    lesson_number INT NOT NULL,
    duration_min  INT DEFAULT 60,   -- длительность в минутах
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
);

INSERT IGNORE INTO lessons (course_id, title, lesson_number, duration_min) VALUES
(1, 'Алфавит и произношение', 1, 60),
(1, 'Базовые слова и приветствия', 2, 60),
(1, 'Числа и время', 3, 60),
(2, 'Деловая переписка', 1, 90),
(2, 'Переговоры и презентации', 2, 90);

-- -------------------------------------------------------
-- Таблица 7: progress — Прогресс пользователя
-- Хранит, какие уроки пользователь уже прошёл.
-- Связывает users и lessons.
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS progress (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT NOT NULL,
    lesson_id   INT NOT NULL,
    completed   TINYINT(1) DEFAULT 0,
    completed_at TIMESTAMP NULL,
    FOREIGN KEY (user_id)   REFERENCES users(id)   ON DELETE CASCADE,
    FOREIGN KEY (lesson_id) REFERENCES lessons(id) ON DELETE CASCADE,
    UNIQUE KEY unique_progress (user_id, lesson_id)
);

-- -------------------------------------------------------
-- Таблица 8: reviews — Отзывы
-- Отзывы пользователей о курсах.
-- Привязаны к пользователю и курсу.
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS reviews (
    id        INT AUTO_INCREMENT PRIMARY KEY,
    user_id   INT,
    course_id INT,
    username  VARCHAR(100) DEFAULT 'Гость',
    text      TEXT NOT NULL,
    rating    TINYINT DEFAULT 5,   -- оценка от 1 до 5
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id)   REFERENCES users(id)    ON DELETE SET NULL,
    FOREIGN KEY (course_id) REFERENCES courses(id)  ON DELETE SET NULL
);

-- -------------------------------------------------------
-- Таблица 9: requests — Заявки (обратная связь)
-- Заявки от посетителей сайта, которые ещё не зарегистрированы.
-- Хранит имя, email и желаемый курс.
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS requests (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(100) NOT NULL,
    email      VARCHAR(150) NOT NULL,
    course     VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- -------------------------------------------------------
-- Таблица 10: news — Новости центра
-- Статьи и объявления, которые публикует администрация.
-- Отображаются на главной странице.
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS news (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    title      VARCHAR(200) NOT NULL,
    content    TEXT,
    published_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT IGNORE INTO news (title, content) VALUES
('Открыт набор на весенние курсы', 'Приглашаем всех желающих записаться на курсы английского, немецкого и испанского языков. Занятия начинаются 1 мая.'),
('Новый преподаватель французского', 'В нашу команду присоединился опытный преподаватель французского языка. Скоро откроется набор на новый курс.'),
('Акция: скидка 15% при раннем бронировании', 'Запишитесь до конца месяца и получите скидку 15% на любой курс.');
