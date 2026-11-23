<?php

declare(strict_types=1);

use App\Application;
use App\Database\ConnectionFactory;
use App\Http\Request;

$root = dirname(__DIR__);

if (is_file($root . '/vendor/autoload.php')) {
    require $root . '/vendor/autoload.php';          // Composer, PSR-4: App\ => src/
} else {
    spl_autoload_register(static function (string $class) use ($root): void { // то же без Composer
        if (!str_starts_with($class, 'App\\')) {
            return;
        }
        $file = $root . '/src/' . str_replace('\\', '/', substr($class, 4)) . '.php';
        if (is_file($file)) {
            require $file;
        }
    });
}

session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax']);

try {
    $app = new Application(ConnectionFactory::create(), $root);
    $response = $app->handle(Request::fromGlobals());
} catch (Throwable $error) {
    error_log((string) $error);
    $response = Application::serverError($error);
}

$response->send();
