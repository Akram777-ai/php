<?php

declare(strict_types=1);

namespace App\Database;

use App\Support\Env;
use App\Support\Text;
use PDO;

final class ConnectionFactory
{
    private const OPTIONS = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ];

    /** Параметры берутся из переменных среды (или файла .env). */
    public static function create(): PDO
    {
        $driver = Env::get('DB_DRIVER', 'mysql');

        if ($driver === 'sqlite') {
            $path = Env::get('DB_SQLITE_PATH');
            if ($path === '') {
                $path = self::root() . '/database/app.sqlite';
            }

            return self::sqlite($path, true);
        }

        if ($driver !== 'mysql') {
            throw new \InvalidArgumentException('Неизвестное значение DB_DRIVER');
        }

        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            Env::get('DB_HOST', '127.0.0.1'),
            Env::get('DB_PORT', '3306'),
            Env::get('DB_NAME', 'php_course'),
        );

        return new PDO(
            $dsn,
            Env::get('DB_USER', 'root'),
            Env::get('DB_PASSWORD'),
            self::OPTIONS + [PDO::ATTR_EMULATE_PREPARES => false],
        );
    }

    /** SQLite-подключение: создаёт таблицу и (при $seed) демо-данные, если таблица пуста. */
    public static function sqlite(string $path, bool $seed): PDO
    {
        $lower = static fn (mixed $value): string => Text::lower((string) $value);

        if (PHP_VERSION_ID >= 80500) {
            $pdo = PDO::connect('sqlite:' . $path, null, null, self::OPTIONS);
            $pdo->createFunction('LOWER', $lower, 1); // LOWER() с поддержкой кириллицы
        } else {
            $pdo = new PDO('sqlite:' . $path, null, null, self::OPTIONS);
            $pdo->sqliteCreateFunction('LOWER', $lower, 1);
        }

        $pdo->exec((string) file_get_contents(self::root() . '/database/schema.sqlite.sql'));

        if ($seed && (int) $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn() === 0) {
            $pdo->exec((string) file_get_contents(self::root() . '/database/seed.sql'));
        }

        return $pdo;
    }

    private static function root(): string
    {
        return dirname(__DIR__, 2);
    }
}
