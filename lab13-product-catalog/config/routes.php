<?php

declare(strict_types=1);

/**
 * Таблица маршрутов. Подключается из Application::handle(),
 * где доступны $router, $controller и $request.
 * Статический /products/create регистрируется раньше /products/{id}.
 */

$router->get('/', fn () => \App\Http\Response::redirect('/products'));

$router->add('GET', '/products', fn () => $controller->index($request->query));
$router->add('GET', '/products/create', fn () => $controller->create());
$router->add('POST', '/products', fn () => $controller->store($request->post));
$router->add('GET', '/products/{id}', fn (string $id) => $controller->show($id));
$router->add('GET', '/products/{id}/edit', fn (string $id) => $controller->edit($id));
$router->add('POST', '/products/{id}/edit',
    fn (string $id) => $controller->update($id, $request->post));
$router->add('POST', '/products/{id}/delete',
    fn (string $id) => $controller->destroy($id, $request->post));
