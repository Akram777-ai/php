<?php
declare(strict_types=1);

require dirname(__DIR__) . '/src/bootstrap.php';

use App\Domain\{Employee, ItemCode, MenuItem, Order, OrderStatus, Student, User};

$passed = 0;
$total = 0;

function check(string $label, bool $condition): void
{
    global $passed, $total;
    $total++;
    if ($condition) {
        $passed++;
    }
    echo ($condition ? 'OK  ' : 'FAIL') . ": $label\n";
}

/** @param class-string<Throwable> $expected */
function expectException(callable $action, string $expected, string $label): void
{
    try {
        $action();
        check($label . ' (исключение не выброшено)', false);
    } catch (Throwable $e) {
        check($label . ' — ' . $e::class, $e instanceof $expected);
    }
}

function roleOf(User $user): string
{
    return $user->roleLabel();
}

function newSoup(int $stock = 20): MenuItem
{
    return new MenuItem(new ItemCode('SOUP-01'), 'Борщ', 1200, $stock);
}

$student = new Student(10, 'Алия Нур', 'aliya@example.kz', 'ИС');
$employee = new Employee(1, 'Анна Ким', 'a.kim@atu.edu.kz', 'Лаборант');
$tea = new MenuItem(new ItemCode('TEA-01'), 'Чай', 300, 50);

// 1
check('1. Корректные Student и Employee созданы', $student->id === 10 && $employee->id === 1);

// 2
expectException(fn() => new Student(11, '', 'a@example.kz', 'ИС'), InvalidArgumentException::class, '2. Пустое имя');

// 3
expectException(fn() => new Student(12, 'Данияр Серик', 'bad-email', 'ИС'), InvalidArgumentException::class, '3. Неверный email');

// 4
expectException(fn() => new MenuItem(new ItemCode('SOUP-01'), 'Борщ', 0, 5), InvalidArgumentException::class, '4. Цена блюда = 0');
expectException(fn() => new ItemCode('soup1'), InvalidArgumentException::class, '4a. Неверный код блюда');

// 5. Добавление позиции и итог со скидкой студента (10 %)
$order = new Order(1, $student);
$order->add(newSoup(), 2);
$order->add($tea, 1);
check('5. Подсчёт: 2×1200 + 300 = 2700, студент платит 2430', $order->subtotal() === 2700 && $order->total() === 2430);

// 6. Дубликат позиции
expectException(fn() => $order->add(newSoup(), 1), DomainException::class, '6. Повторное добавление блюда');

// 7. Количество больше остатка
$small = new MenuItem(new ItemCode('MAIN-01'), 'Плов', 1500, 1);
expectException(fn() => (new Order(2, $student))->add($small, 2), DomainException::class, '7. Количество больше остатка');

// 8. Полиморфизм: разные подписи ролей
check('8. roleOf(): разные подписи', roleOf($student) !== roleOf($employee) && str_starts_with(roleOf($employee), 'Сотрудник'));

// 9. readonly id
expectException(function () use ($student): void { $student->id = 99; }, Error::class, '9. Запись в readonly id');

// 10. Скидка сотрудника (20 %) на ту же сумму
$orderE = new Order(3, $employee);
$orderE->add(newSoup(), 2);
$orderE->add($tea, 1);
check('10. Сотрудник платит 2160', $orderE->total() === 2160);

// 11. Подтверждение уменьшает остаток
$soup = newSoup(5);
$o = new Order(4, $student);
$o->add($soup, 3);
$o->confirm();
check('11. confirm(): остаток 5 → 2, статус «Подтверждён»', $soup->stock() === 2 && $o->status() === OrderStatus::Confirmed);

// 12. Пустой заказ
expectException(fn() => (new Order(5, $student))->confirm(), DomainException::class, '12. Подтверждение пустого заказа');

// 13. Изменение после подтверждения
expectException(fn() => $o->add($tea, 1), DomainException::class, '13. add() после confirm()');

// 14. Отмена подтверждённого
expectException(fn() => $o->cancel(), DomainException::class, '14. Отмена подтверждённого заказа');

// 15. Лимит позиций (6-я позиция)
$many = new Order(6, $student);
for ($i = 1; $i <= 5; $i++) {
    $many->add(new MenuItem(new ItemCode("DSH-0$i"), "Блюдо $i", 100, 5), 1);
}
expectException(
    fn() => $many->add(new MenuItem(new ItemCode('DSH-06'), 'Блюдо 6', 100, 5), 1),
    DomainException::class,
    '15. Шестая позиция в заказе'
);

// 16. Нельзя оформить заказ, если остаток исчез до подтверждения; состояние не меняется
$low = new MenuItem(new ItemCode('SALD-01'), 'Салат', 500, 2);
$other = new MenuItem(new ItemCode('JUC-01'), 'Сок', 400, 3);
$race = new Order(7, $student);
$race->add($other, 2);
$race->add($low, 2);
$low->take(2); // кто-то другой забрал блюдо
expectException(fn() => $race->confirm(), DomainException::class, '16. Блюдо закончилось до confirm()');
check('16a. Остаток сока не изменился (проверка до изменения)', $other->stock() === 3 && $race->status() === OrderStatus::Open);

echo "\nИтого: $passed из $total\n";
exit($passed === $total ? 0 : 1);
