<?php

declare(strict_types=1);

use App\Controllers\AthnController;
use App\Controllers\EventsController;
use App\Controllers\ScoreboardController;
use App\Middleware\Cors;
use App\Controllers\ChallengesController;
use App\Controllers\ProfileController;
use App\Middleware\RequireLogin;
use App\Controllers\SubmissionsController;

/** @var App\Core\Router $router */

$router->use(new Cors());

$router->post('/api/register', [AthnController::class, 'register']);
$router->post('/api/login',    [AthnController::class, 'login']);
$router->post('/api/logout',   [AthnController::class, 'logout']);
$router->get('/api/events', [EventsController::class, 'index']);
$router->get('/api/events/{id}', [EventsController::class, 'show']);
$router->post('/api/forgot-password', [AthnController::class, 'forgotPassword']);
$router->post('/api/reset-password',  [AthnController::class, 'resetPassword']);
$router->get('/api/scoreboard', [ScoreboardController::class, 'index']);
$router->get('/api/events/{id}/scoreboard', [ScoreboardController::class, 'event']);
$router->get('/api/events/{id}/challenges', [ChallengesController::class, 'index']);
$router->get('/api/challenges/{id}',        [ChallengesController::class, 'show']);
$router->post('/api/challenges/{id}/submit', [ChallengesController::class, 'submit'], [new RequireLogin()]);
$router->get('/api/profile', [ProfileController::class, 'show'], [new RequireLogin()]);
$router->get('/api/submissions', [SubmissionsController::class, 'index'], [new RequireLogin()]);
