<?php
declare(strict_types=1);

namespace App\Domain;

final class MenuItem
{
    public function __construct(
        public readonly ItemCode $code,
        public readonly string $name,
        public readonly int $price,
        private int $stock,
    ) {
        if (trim($name) === '') {
            throw new \InvalidArgumentException('Название блюда обязательно.');
        }
        if ($price < 1) {
            throw new \InvalidArgumentException('Цена должна быть положительной.');
        }
        if ($stock < 0) {
            throw new \InvalidArgumentException('Остаток не может быть отрицательным.');
        }
    }

    public function stock(): int
    {
        return $this->stock;
    }

    public function isAvailable(int $quantity = 1): bool
    {
        return $this->stock >= $quantity;
    }

    public function take(int $quantity): void
    {
        if ($quantity < 1) {
            throw new \InvalidArgumentException('Количество должно быть положительным.');
        }
        if ($quantity > $this->stock) {
            throw new \DomainException("Недостаточно блюда «{$this->name}» на складе.");
        }
        $this->stock -= $quantity;
    }

    public function restock(int $quantity): void
    {
        if ($quantity < 1) {
            throw new \InvalidArgumentException('Количество должно быть положительным.');
        }
        $this->stock += $quantity;
    }
}
