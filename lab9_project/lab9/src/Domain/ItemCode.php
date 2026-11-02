<?php
declare(strict_types=1);

namespace App\Domain;

final readonly class ItemCode
{
    public function __construct(public string $value)
    {
        if (!preg_match('/^[A-Z]{2,4}-\d{2,3}$/', $value)) {
            throw new \InvalidArgumentException(
                'Формат кода блюда: две-четыре буквы, дефис и две-три цифры.'
            );
        }
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }
}
