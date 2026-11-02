<?php
declare(strict_types=1);

namespace App\Domain;

final class Order
{
    private const MAX_QUANTITY = 10;
    private const MAX_LINES = 5;

    /** @var list<OrderLine> */
    private array $lines = [];

    private OrderStatus $status = OrderStatus::Open;

    public function __construct(
        public readonly int $id,
        public readonly User $customer,
    ) {
        if ($id < 1) {
            throw new \InvalidArgumentException('ID заказа должен быть положительным.');
        }
    }

    public function add(MenuItem $item, int $quantity): void
    {
        $this->assertOpen();

        if ($quantity < 1 || $quantity > self::MAX_QUANTITY) {
            throw new \InvalidArgumentException(
                'Количество должно быть от 1 до ' . self::MAX_QUANTITY . '.'
            );
        }
        foreach ($this->lines as $line) {
            if ($line->item->code->equals($item->code)) {
                throw new \DomainException('Блюдо уже есть в заказе.');
            }
        }
        if (count($this->lines) >= self::MAX_LINES) {
            throw new \DomainException('В заказе не более ' . self::MAX_LINES . ' позиций.');
        }
        if (!$item->isAvailable($quantity)) {
            throw new \DomainException("Недостаточно блюда «{$item->name}» в наличии.");
        }

        $this->lines[] = new OrderLine($item, $quantity, $item->price);
    }

    public function confirm(): void
    {
        $this->assertOpen();

        if ($this->lines === []) {
            throw new \DomainException('Нельзя подтвердить пустой заказ.');
        }
        // Сначала проверяем все позиции, затем меняем остатки.
        foreach ($this->lines as $line) {
            if (!$line->item->isAvailable($line->quantity)) {
                throw new \DomainException("Блюдо «{$line->item->name}» закончилось.");
            }
        }
        foreach ($this->lines as $line) {
            $line->item->take($line->quantity);
        }
        $this->status = OrderStatus::Confirmed;
    }

    public function cancel(): void
    {
        if ($this->status === OrderStatus::Confirmed) {
            throw new \DomainException('Подтверждённый заказ отменить нельзя.');
        }
        $this->status = OrderStatus::Cancelled;
    }

    public function subtotal(): int
    {
        $sum = 0;
        foreach ($this->lines as $line) {
            $sum += $line->subtotal();
        }

        return $sum;
    }

    /** Итог с учётом скидки, зависящей от типа пользователя (полиморфизм). */
    public function total(): int
    {
        return intdiv($this->subtotal() * (100 - $this->customer->discountPercent()), 100);
    }

    public function status(): OrderStatus
    {
        return $this->status;
    }

    /** @return list<OrderLine> */
    public function lines(): array
    {
        return $this->lines;
    }

    private function assertOpen(): void
    {
        if ($this->status !== OrderStatus::Open) {
            throw new \DomainException('Заказ уже закрыт для изменений.');
        }
    }
}
