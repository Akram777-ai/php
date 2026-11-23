<?php

declare(strict_types=1);

namespace App;

use App\Controller\ProductController;
use App\Http\Request;
use App\Http\Response;
use App\Repository\ProductRepository;
use App\Routing\Router;
use App\Support\Env;
use App\View\Renderer;
use PDO;

/** Собирает приложение: Renderer, Repository, Controller, Router — и обрабатывает запрос. */
final class Application
{
    private readonly Renderer $views;
    private readonly ProductController $controller;

    public function __construct(PDO $pdo, private readonly string $root)
    {
        $this->views = new Renderer($root . '/templates');
        $this->controller = new ProductController(new ProductRepository($pdo), $this->views);
    }

    public function handle(Request $request): Response
    {
        try {
            $views = $this->views;
            $controller = $this->controller;

            $router = new Router();
            $router->setNotFound(fn (): Response => Response::html(
                $views->render('errors/404', ['title' => 'Не найдено']),
                404
            ));
            $router->setMethodNotAllowed(fn (array $allowed): Response => Response::html(
                $views->render('errors/405', ['title' => 'Метод не разрешён', 'allowed' => $allowed]),
                405
            ));

            require $this->root . '/config/routes.php'; // использует $router, $controller, $request

            return $router->dispatch($request->method, $request->path);
        } catch (\Throwable $error) {
            error_log((string) $error);

            return self::serverError($error);
        }
    }

    /** Страница 500: подробности — только в лог (на экран — лишь при APP_DEBUG=1). */
    public static function serverError(\Throwable $error): Response
    {
        $html = '<!doctype html><html lang="ru"><head><meta charset="utf-8"><title>500</title></head>'
            . '<body style="font-family:sans-serif;max-width:640px;margin:3rem auto">'
            . '<h1>500 — Внутренняя ошибка</h1><p>Что-то пошло не так. Попробуйте позже.</p>';
        if (Env::get('APP_DEBUG') === '1') {
            $html .= '<pre>' . htmlspecialchars($error->getMessage(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</pre>';
        }

        return Response::html($html . '</body></html>', 500);
    }
}
