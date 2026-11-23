<?php

declare(strict_types=1);

namespace App\Support;

final class Text
{
    /** Нижний регистр с поддержкой кириллицы (если доступен mbstring). */
    public static function lower(string $value): string
    {
        return function_exists('mb_strtolower')
            ? mb_strtolower($value, 'UTF-8')
            : strtolower($value);
    }
}
