<?php

declare(strict_types=1);

namespace App\Support;

/** Читает настройки из переменных среды, а если их нет — из файла .env в корне проекта. */
final class Env
{
    private static ?array $file = null;

    public static function get(string $key, string $default = ''): string
    {
        $value = getenv($key);
        if (is_string($value) && $value !== '') {
            return $value;
        }

        self::$file ??= self::load();

        return self::$file[$key] ?? $default;
    }

    private static function load(): array
    {
        $path = dirname(__DIR__, 2) . '/.env';
        if (!is_file($path)) {
            return [];
        }

        $result = [];
        foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
            $line = trim((string) preg_replace('/^\xEF\xBB\xBF/', '', $line));
            if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) {
                continue;
            }
            [$name, $value] = explode('=', $line, 2);
            $result[trim($name)] = trim(trim($value), "\"'");
        }

        return $result;
    }
}
