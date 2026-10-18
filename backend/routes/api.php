<?php

declare(strict_types=1);

use App\Controllers\AthnController;
use App\Middleware\Cors;

/** @var App\Core\Router $router */

$router->use(new Cors());

$router->post('/api/register', [AthnController::class, 'register']);
=======
$router->post('/api/register', [AthnController::class, 'register']);

