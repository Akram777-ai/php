<?php
declare(strict_types=1);

namespace App\Domain;

final class Employee extends User
{
    public function __construct(
        int $id,
        string $fullName,
        string $email,
        public readonly string $position,
    ) {
        parent::__construct($id, $fullName, $email);
        if (trim($position) === '') {
            throw new \InvalidArgumentException('Должность обязательна.');
        }
    }

    #[\Override]
    public function roleLabel(): string
    {
        return 'Сотрудник: ' . $this->position;
    }

    #[\Override]
    public function discountPercent(): int
    {
        return 20;
    }
}
