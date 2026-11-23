<?php

declare(strict_types=1);

/**
 * Автотесты без внешних библиотек. Запуск:  php tests/run.php
 * Используется SQLite в памяти — MySQL для тестов не нужен.
 */

use App\Application;
use App\Database\ConnectionFactory;
use App\Http\Request;
use App\Http\Response;
use App\Repository\ProductRepository;
use App\Routing\Router;
use App\Support\Csrf;

define('ROOT', dirname(__DIR__));

spl_autoload_register(static function (string $class): void {
    if (str_starts_with($class, 'App\\')) {
        $file = ROOT . '/src/' . str_replace('\\', '/', substr($class, 4)) . '.php';
        if (is_file($file)) {
            require $file;
        }
    }
});

ini_set('error_log', sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'lab13-tests.log');

$total = 0;
$failed = 0;

function check(string $name, bool $ok, string $detail = ''): void
{
    global $total, $failed;
    $total++;
    if (!$ok) {
        $failed++;
    }
    echo ($ok ? '[ OK ] ' : '[FAIL] ') . $name . ($ok || $detail === '' ? '' : '  -> ' . $detail) . PHP_EOL;
}

/** Новое приложение с чистой БД в памяти и чистой сессией. */
function fresh(): array
{
    $_SESSION = [];
    $pdo = ConnectionFactory::sqlite(':memory:', false);

    return [new Application($pdo, ROOT), $pdo, new ProductRepository($pdo)];
}

function call(Application $app, string $method, string $uri, array $post = []): Response
{
    $path = (string) parse_url($uri, PHP_URL_PATH);
    parse_str((string) parse_url($uri, PHP_URL_QUERY), $query);

    return $app->handle(new Request($method, $path, $query, $post));
}

function sample(ProductRepository $repo, string $sku = 'TST-001', string $name = 'Тестовый товар', int $stock = 5): int
{
    return $repo->create(['sku' => $sku, 'name' => $name, 'price' => '100.00', 'stock' => $stock]);
}

function valid(array $override = []): array
{
    return $override + ['_csrf' => Csrf::token(), 'sku' => 'NEW-100', 'name' => 'Новый товар', 'price' => '1500', 'stock' => '3'];
}

echo 'Лабораторная работа 13 — тесты' . PHP_EOL . str_repeat('-', 60) . PHP_EOL;

// 1. GET списка
[$app, $pdo, $repo] = fresh();
sample($repo);
$r = call($app, 'GET', '/products');
check('1. GET /products -> 200 и список', $r->status === 200 && str_contains($r->body, 'Тестовый товар'), (string) $r->status);

// 2. GET существующего id
$id = sample($repo, 'TST-002', 'Карточка товара');
$r = call($app, 'GET', "/products/$id");
check('2. GET /products/{id} -> 200 и карточка', $r->status === 200 && str_contains($r->body, 'Карточка товара'), (string) $r->status);

// 3. неизвестный id
$r = call($app, 'GET', '/products/99999');
check('3. GET неизвестного id -> 404', $r->status === 404, (string) $r->status);

// 4. неизвестный путь
$r = call($app, 'GET', '/no-such-page');
check('4. Неизвестный путь -> 404', $r->status === 404, (string) $r->status);

// 5. POST на GET-only URI
$r = call($app, 'POST', "/products/$id", valid());
check('5. POST на GET-only URI -> 405 + Allow: GET', $r->status === 405 && ($r->headers['Allow'] ?? '') === 'GET', $r->status . ' / ' . ($r->headers['Allow'] ?? '-'));

// 6. корректный create -> 303, затем GET
[$app, $pdo, $repo] = fresh();
$r = call($app, 'POST', '/products', valid());
$location = $r->headers['Location'] ?? '';
$page = call($app, 'GET', $location);
check('6. Корректный create -> 303, затем GET -> 200', $r->status === 303 && preg_match('~^/products/\d+$~', $location) === 1 && $page->status === 200 && str_contains($page->body, 'Новый товар'), $r->status . ' ' . $location);
check('6a. После create показано flash-сообщение', str_contains($page->body, 'Товар добавлен'));

// 7. некорректный create -> 422 и заполненная форма
[$app, $pdo, $repo] = fresh();
$r = call($app, 'POST', '/products', valid(['name' => '', 'price' => 'abc', 'sku' => 'KEEP-1']));
check('7. Некорректный create -> 422, форма заполнена, запись не создана',
    $r->status === 422 && str_contains($r->body, 'value="KEEP-1"') && count($repo->all()) === 0, (string) $r->status);

// 8. корректный update
[$app, $pdo, $repo] = fresh();
$id = sample($repo, 'UPD-001', 'Старое название');
$r = call($app, 'POST', "/products/$id/edit", valid(['sku' => 'UPD-001', 'name' => 'Новое название', 'price' => '250.50', 'stock' => '9']));
$row = $repo->find($id);
check('8. Корректный update -> 303 и новые данные', $r->status === 303 && $row !== null && $row['name'] === 'Новое название' && (int) $row['stock'] === 9, (string) $r->status);

// 9. delete без CSRF
[$app, $pdo, $repo] = fresh();
$id = sample($repo);
$r = call($app, 'POST', "/products/$id/delete", []);
check('9. Delete без CSRF -> 403, строка сохранена', $r->status === 403 && $repo->find($id) !== null, (string) $r->status);

// 10. корректный delete
$r = call($app, 'POST', "/products/$id/delete", ['_csrf' => Csrf::token()]);
check('10. Корректный delete -> 303, строка отсутствует', $r->status === 303 && $repo->find($id) === null, (string) $r->status);

// 11. script в названии выводится как текст
[$app, $pdo, $repo] = fresh();
$r = call($app, 'POST', '/products', valid(['name' => '<script>alert(1)</script>']));
$page = call($app, 'GET', $r->headers['Location'] ?? '/products');
check('11. <script> в названии выведен как текст (экранирование)',
    str_contains($page->body, '&lt;script&gt;alert(1)&lt;/script&gt;') && !str_contains($page->body, '<script>alert(1)'));

// 12. обновление страницы после POST не повторяет операцию
[$app, $pdo, $repo] = fresh();
$r = call($app, 'POST', '/products', valid());
$first = call($app, 'GET', $r->headers['Location']);
$second = call($app, 'GET', $r->headers['Location']);
check('12. Обновление после POST не повторяет INSERT, flash показан один раз',
    count($repo->all()) === 1 && str_contains($first->body, 'Товар добавлен') && !str_contains($second->body, 'Товар добавлен'));

// 13. дубликат артикула
$r = call($app, 'POST', '/products', valid());
check('13. Повторный артикул -> 422, дубль не создан', $r->status === 422 && count($repo->all()) === 1, (string) $r->status);

// 14. create без CSRF
$r = call($app, 'POST', '/products', ['sku' => 'ZZZ-999', 'name' => 'Без токена', 'price' => '10', 'stock' => '1']);
check('14. Create без CSRF -> 403, запись не создана', $r->status === 403 && count($repo->all()) === 1, (string) $r->status);

// 15. поиск и фильтр по наличию
[$app, $pdo, $repo] = fresh();
sample($repo, 'AAA-111', 'Ноутбук Acer', 4);
sample($repo, 'BBB-222', 'Мышь Logitech', 0);
$out = call($app, 'GET', '/products?stock=out');
$in = call($app, 'GET', '/products?stock=in');
$search = call($app, 'GET', '/products?q=' . rawurlencode('ноутбук'));
check('15. Фильтр «нет в наличии»', str_contains($out->body, 'Мышь Logitech') && !str_contains($out->body, 'Ноутбук Acer'));
check('15a. Фильтр «в наличии»', str_contains($in->body, 'Ноутбук Acer') && !str_contains($in->body, 'Мышь Logitech'));
check('15b. Поиск по названию без учёта регистра (кириллица)', str_contains($search->body, 'Ноутбук Acer') && !str_contains($search->body, 'Мышь Logitech'));

// 16. нечисловой и нулевой id
$r1 = call($app, 'GET', '/products/abc');
$r2 = call($app, 'GET', '/products/0');
check('16. /products/abc и /products/0 -> 404', $r1->status === 404 && $r2->status === 404, $r1->status . '/' . $r2->status);

// 17. update/delete несуществующей записи
$r1 = call($app, 'POST', '/products/99999/edit', valid());
$r2 = call($app, 'POST', '/products/99999/delete', ['_csrf' => Csrf::token()]);
check('17. update/delete несуществующего id -> 404', $r1->status === 404 && $r2->status === 404, $r1->status . '/' . $r2->status);

// 18. ошибка БД -> 500 без утечки подробностей
$pdo->exec('DROP TABLE products');
$r = call($app, 'GET', '/products');
check('18. Ошибка БД -> 500 без технических подробностей', $r->status === 500 && !str_contains($r->body, 'products') && !str_contains($r->body, 'SQL'), (string) $r->status);

// 19. Router без БД: параметры, 404, 405
$router = new Router();
$router->get('/items/{id}', fn (string $id) => Response::html('id=' . $id));
check('19. Router: динамический параметр', $router->dispatch('GET', '/items/12')->body === 'id=12');
check('19a. Router: /items/0 и /items/x -> 404', $router->dispatch('GET', '/items/0')->status === 404 && $router->dispatch('GET', '/items/x')->status === 404);
check('19b. Router: POST на GET-маршрут -> 405', $router->dispatch('POST', '/items/12')->status === 405);

echo str_repeat('-', 60) . PHP_EOL;
echo "Всего: $total, успешно: " . ($total - $failed) . ", ошибок: $failed" . PHP_EOL;
exit($failed === 0 ? 0 : 1);
