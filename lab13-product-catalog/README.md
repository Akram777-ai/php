# Лабораторная работа 13 — CRUD-приложение: архитектура, маршрутизация и шаблоны

Вариант 3 «Магазин» (Product: sku, name, price, stock; фильтр по наличию).
Автор: Анваров Акрам, группа ИС 24-22.

## Быстрый запуск (Windows, VS Code / XAMPP)
1. Нужен PHP 8.4+ с расширениями `pdo_sqlite` и `mbstring` (в XAMPP они включены).
2. Откройте папку проекта в VS Code → терминал → `php -S localhost:8000 -t public`
   (или двойной щелчок по `run.bat`).
3. Откройте в браузере http://localhost:8000/products

По умолчанию (`.env` → `DB_DRIVER=sqlite`) база создаётся сама в `database/app.sqlite`
вместе с демо-данными — ничего устанавливать не нужно. Корень сервера — папка `public`.
Composer не обязателен: без `vendor/` включается встроенный PSR-4 автозагрузчик.
С Composer: `composer install` (или `composer dump-autoload`).

## Режим MySQL (как в методичке)
1. Выполните `database/schema.sql`, затем один раз `database/seed.sql` (phpMyAdmin → «Импорт»
   или `mysql -u root -p < database/schema.sql`).
2. В `.env` поставьте `DB_DRIVER=mysql` и укажите `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASSWORD`.
   (Переменные среды, если заданы, имеют приоритет над `.env`.)

## Тесты
`php tests/run.php` (или `composer check`) — 19 проверок, используется SQLite в памяти.
В конце выводится «Всего / успешно / ошибок».

## Если «could not find driver» или не работает кириллица в поиске
В `php.ini` (для XAMPP: `C:\xampp\php\php.ini`) включите `extension=pdo_sqlite`,
`extension=pdo_mysql`, `extension=mbstring` (уберите `;` в начале строки) и перезапустите сервер.

## Маршруты
| Действие | Метод | URI |
|---|---|---|
| Список (+ поиск `?q=`, фильтр `?stock=in\|out`) | GET | /products |
| Форма создания | GET | /products/create |
| Создание | POST | /products |
| Карточка | GET | /products/{id} |
| Форма изменения | GET | /products/{id}/edit |
| Изменение | POST | /products/{id}/edit |
| Удаление | POST | /products/{id}/delete |

(Служебный GET `/` перенаправляет на `/products`.)
