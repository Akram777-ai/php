<?php
declare(strict_types=1);

namespace App\Domain;

enum OrderStatus: string
{
    case Open = 'Открыт';
    case Confirmed = 'Подтверждён';
    case Cancelled = 'Отменён';
}
