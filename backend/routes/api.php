<?php

declare(strict_types=1);

use App\Controllers\AthnController;
use App\Controllers\EventsController;
use App\Middleware\Cors;

/** @var App\Core\Router $router */

$router->use(new Cors());

$router->post('/api/register', [AthnController::class, 'register']);
$router->get('/api/events', [EventsController::class, 'index']);
$router->get('/api/events/{id}', [EventsController::class, 'show']);
$router->post('/api/forgot-password', [AthnController::class, 'forgotPassword']);
$router->post('/api/reset-password',  [AthnController::class, 'resetPassword']);