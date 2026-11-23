<?php

declare(strict_types=1);

namespace App\Routing;

use App\Http\Response;
use Closure;

final class Router
{
    /** @var list<Route> */
    private array $routes = [];
    private ?Closure $notFound = null;
    private ?Closure $methodNotAllowed = null;

    public function add(string $method, string $pattern, Closure $handler): void
    {
        $this->routes[] = new Route(strtoupper($method), $pattern, $handler);
    }

    public function get(string $pattern, Closure $handler): void
    {
        $this->add('GET', $pattern, $handler);
    }

    public function post(string $pattern, Closure $handler): void
    {
        $this->add('POST', $pattern, $handler);
    }

    /** Обработчик 404: fn (): Response */
    public function setNotFound(Closure $handler): void
    {
        $this->notFound = $handler;
    }

    /** Обработчик 405: fn (array $allowedMethods): Response */
    public function setMethodNotAllowed(Closure $handler): void
    {
        $this->methodNotAllowed = $handler;
    }

    public function dispatch(string $method, string $path): Response
    {
        $allowed = [];

        foreach ($this->routes as $route) {
            $parameters = $route->parameters($method, $path);
            if ($parameters !== null) {
                return ($route->handler)(...$parameters);
            }
            if ($route->match($path) !== null) {
                $allowed[] = $route->method; // путь известен, но метод другой
            }
        }

        if ($allowed !== []) {
            $allowed = array_values(array_unique($allowed));
            sort($allowed);
            $response = $this->methodNotAllowed !== null
                ? ($this->methodNotAllowed)($allowed)
                : Response::html('Метод не разрешён', 405);

            return $response->withHeader('Allow', implode(', ', $allowed));
        }

        return $this->notFound !== null
            ? ($this->notFound)()
            : Response::html('Страница не найдена', 404);
    }
}
