<?php
declare(strict_types=1);

require dirname(__DIR__) . '/src/bootstrap.php';

use App\Domain\{Employee, ItemCode, MenuItem, Order, Student, User};

function printUserCard(User $user): void
{
    printf(
        "#%d %s — %s <%s>, скидка %d%%\n",
        $user->id,
        $user->fullName(),
        $user->roleLabel(),
        $user->email,
        $user->discountPercent(),
    );
}

$student = new Student(10, 'Алия Нур', 'aliya@example.kz', 'ИС');
$employee = new Employee(1, 'Анна Ким', 'a.kim@atu.edu.kz', 'Лаборант');

$soup = new MenuItem(new ItemCode('SOUP-01'), 'Борщ', 1200, 20);
$tea = new MenuItem(new ItemCode('TEA-01'), 'Чай', 300, 50);

foreach ([$student, $employee] as $user) {
    printUserCard($user);
}

$order = new Order(1, $student);
$order->add($soup, 2);
$order->add($tea, 1);

echo "\nЗаказ №{$order->id}\n";
foreach ($order->lines() as $line) {
    printf("  %s × %d = %d тг\n", $line->item->name, $line->quantity, $line->subtotal());
}
echo "Сумма: {$order->subtotal()} тг, к оплате: {$order->total()} тг\n";

$order->confirm();
echo 'Статус: ' . $order->status()->value . PHP_EOL;
echo 'Остаток борща: ' . $soup->stock() . PHP_EOL;

// Обработанная ошибка: повторное изменение подтверждённого заказа
try {
    $order->add($tea, 1);
} catch (DomainException $e) {
    echo 'Ошибка бизнес-правила: ' . $e->getMessage() . PHP_EOL;
}
