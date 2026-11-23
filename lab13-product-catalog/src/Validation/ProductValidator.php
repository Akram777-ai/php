<?php

declare(strict_types=1);

namespace App\Validation;

final class ProductValidator
{
    /**
     * @return array{0: array<string, string>, 1: array<string, mixed>}
     *         [ошибки по полям, данные]. При ошибках данные — введённые строки (для повторного
     *         заполнения формы), при успехе — нормализованные значения для записи в БД.
     */
    public static function validate(array $input): array
    {
        $sku = self::text($input['sku'] ?? '');
        $name = self::text($input['name'] ?? '');
        $price = self::text($input['price'] ?? '');
        $stock = self::text($input['stock'] ?? '');
        $errors = [];

        if ($sku === '') {
            $errors['sku'] = 'Укажите артикул.';
        } elseif (preg_match('/^[A-Za-z0-9-]{3,20}$/D', $sku) !== 1) {
            $errors['sku'] = 'Артикул: 3–20 символов, латиница, цифры и дефис.';
        }

        if ($name === '') {
            $errors['name'] = 'Укажите название.';
        } elseif (preg_match('/[\x00-\x1F\x7F]/', $name) === 1 || preg_match('/^.{1,180}$/us', $name) !== 1) {
            $errors['name'] = 'Название: от 1 до 180 символов без управляющих символов.';
        }

        $priceNorm = str_replace(',', '.', $price);
        if ($price === '') {
            $errors['price'] = 'Укажите цену.';
        } elseif (preg_match('/^\d{1,8}(\.\d{1,2})?$/D', $priceNorm) !== 1) {
            $errors['price'] = 'Цена должна быть числом (не более 2 знаков после точки).';
        } elseif ((float) $priceNorm <= 0) {
            $errors['price'] = 'Цена должна быть больше 0.';
        }

        if ($stock === '') {
            $errors['stock'] = 'Укажите остаток.';
        } elseif (preg_match('/^\d{1,7}$/D', $stock) !== 1) {
            $errors['stock'] = 'Остаток должен быть целым неотрицательным числом.';
        }

        if ($errors !== []) {
            return [$errors, ['sku' => $sku, 'name' => $name, 'price' => $price, 'stock' => $stock]];
        }

        return [[], [
            'sku' => strtoupper($sku),
            'name' => $name,
            'price' => number_format((float) $priceNorm, 2, '.', ''),
            'stock' => (int) $stock,
        ]];
    }

    private static function text(mixed $value): string
    {
        return is_string($value) ? trim($value) : '';
    }
}
