<?php

declare(strict_types=1);

// Функции-помощники для шаблонов.

if (!function_exists('e')) {
    /** Экранирование значения для вывода в HTML. */
    function e(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('csrf_field')) {
    /** Скрытое поле с CSRF-токеном для изменяющих форм. */
    function csrf_field(): string
    {
        return '<input type="hidden" name="_csrf" value="' . e(\App\Support\Csrf::token()) . '">';
    }
}

if (!function_exists('money')) {
    function money(mixed $value): string
    {
        return number_format((float) $value, 2, '.', ' ');
    }
}
