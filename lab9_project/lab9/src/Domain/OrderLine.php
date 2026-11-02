<?php
declare(strict_types=1);

namespace App\Domain;

final readonly class OrderLine
{
    public function __construct(
        public MenuItem $item,
        public int $quantity,
        public int $unitPrice,
    ) {
        if ($quantity < 1) {
            throw new \InvalidArgumentException('Количество должно быть положительным.');
        }
    }

    public function subtotal(): int
    {
        return $this->quantity * $this->unitPrice;
    }
}
