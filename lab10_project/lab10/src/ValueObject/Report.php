<?php
declare(strict_types=1);

namespace App\ValueObject;

final readonly class Report
{
    /**
     * @param list<string>                 $columns
     * @param list<list<string|int|float>> $rows
     */
    public function __construct(
        public string $title,
        public array $columns,
        public array $rows,
    ) {
        if (trim($title) === '') {
            throw new \InvalidArgumentException('Название отчёта обязательно.');
        }
    }
}
