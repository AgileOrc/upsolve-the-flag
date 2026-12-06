<?php

declare(strict_types=1);

use App\Controllers\AthnController;
use App\Controllers\ChallengesController;
use App\Controllers\EventsController;
use App\Controllers\ProfileController;
use App\Controllers\ScoreboardController;
use App\Controllers\SubmissionsController;
use App\Controllers\TeamsController;
use App\Controllers\WriteupCommentsController;
use App\Controllers\WriteupsController;
use App\Middleware\Cors;
use App\Middleware\RequireLogin;

/** @var App\Core\Router $router */

$router->use(new Cors());

// auth
$router->post('/api/register',        [AthnController::class, 'register']);
$router->post('/api/login',           [AthnController::class, 'login']);
$router->post('/api/logout',          [AthnController::class, 'logout']);
$router->post('/api/forgot-password', [AthnController::class, 'forgotPassword']);
$router->post('/api/reset-password',  [AthnController::class, 'resetPassword']);

// events
$router->get('/api/events',      [EventsController::class, 'index']);
$router->get('/api/events/{id}', [EventsController::class, 'show']);

// scoreboard
$router->get('/api/scoreboard',             [ScoreboardController::class, 'index']);
$router->get('/api/events/{id}/scoreboard', [ScoreboardController::class, 'event']);

// challenges
$router->get('/api/events/{id}/challenges',  [ChallengesController::class, 'index']);
$router->get('/api/challenges/{id}',         [ChallengesController::class, 'show']);
$router->get('/api/challenges/{id}/file',    [ChallengesController::class, 'download'], [new RequireLogin()]);
$router->post('/api/challenges/{id}/submit', [ChallengesController::class, 'submit'], [new RequireLogin()]);

// profile & submission history
$router->get('/api/profile',                  [ProfileController::class, 'show'],                [new RequireLogin()]);
$router->patch('/api/profile',                [ProfileController::class, 'update'],              [new RequireLogin()]);
$router->delete('/api/profile',               [ProfileController::class, 'destroy'],             [new RequireLogin()]);
$router->patch('/api/profile/password',       [ProfileController::class, 'changePassword'],      [new RequireLogin()]);
$router->patch('/api/profile/notifications',  [ProfileController::class, 'updateNotifications'], [new RequireLogin()]);
$router->get('/api/submissions', [SubmissionsController::class, 'index'], [new RequireLogin()]);

// write-ups
$router->get('/api/events/{id}/writeups', [WriteupsController::class, 'index']);
$router->get('/api/writeups/{id}',        [WriteupsController::class, 'show']);
$router->post('/api/writeups',            [WriteupsController::class, 'store'],   [new RequireLogin()]);
$router->put('/api/writeups/{id}',        [WriteupsController::class, 'update'],  [new RequireLogin()]);
$router->delete('/api/writeups/{id}',     [WriteupsController::class, 'destroy'], [new RequireLogin()]);

// write-up comments
$router->get('/api/writeups/{id}/comments',  [WriteupCommentsController::class, 'index']);
$router->post('/api/writeups/{id}/comments', [WriteupCommentsController::class, 'store'], [new RequireLogin()]);
$router->delete('/api/comments/{id}',        [WriteupCommentsController::class, 'destroy'], [new RequireLogin()]);

// teams (one team per user, max 5 members)
$router->get('/api/teams/me',                    [TeamsController::class, 'me'],             [new RequireLogin()]);
$router->post('/api/teams',                      [TeamsController::class, 'create'],         [new RequireLogin()]);
$router->post('/api/teams/join',                 [TeamsController::class, 'join'],           [new RequireLogin()]);
$router->put('/api/teams/me',                    [TeamsController::class, 'update'],         [new RequireLogin()]);
$router->post('/api/teams/me/invite-code',       [TeamsController::class, 'regenerateCode'], [new RequireLogin()]);
$router->post('/api/teams/me/leave',             [TeamsController::class, 'leave'],          [new RequireLogin()]);
$router->delete('/api/teams/me',                 [TeamsController::class, 'disband'],        [new RequireLogin()]);
$router->delete('/api/teams/me/members/{userId}', [TeamsController::class, 'kick'],          [new RequireLogin()]);
