<?php

declare(strict_types=1);

spl_autoload_register(static function (string $class): void {
    if (!str_starts_with($class, 'App\\')) {
        return;
    }
    $file = __DIR__ . '/../src/' . str_replace('\\', '/', substr($class, 4)) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

use App\Core\Request;
use App\Core\Router;

$router = new Router();
require __DIR__ . '/../routes/api.php';
require __DIR__ . '/../vendor/autoload.php';

$router->dispatch(Request::capture());