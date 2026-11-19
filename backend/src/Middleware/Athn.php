<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Env;
use App\Core\Request;
use App\Core\Response;

final class Athn
{
    public function __invoke(Request $request): void
    {
        $token = Env::get('API_TOKEN');
        $header = $request->header('Authorization') ?? '';

        if ($token === null
            || !preg_match('/^Bearer (.+)$/', $header, $m)
            || !hash_equals($token, $m[1])) {
            Response::json(['error' => 'Unauthorized'], 401);
        }
    }
}