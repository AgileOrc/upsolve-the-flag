<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Env;
use App\Core\Request;

final class Cors
{
    public function __invoke(Request $request): void
    {
        $allowed = array_map('trim', explode(',', Env::get('CORS_ORIGINS', 'http://localhost:6767')));
        $origin = $request->header('Origin');

        if ($origin !== null && in_array($origin, $allowed, true)) {
            header("Access-Control-Allow-Origin: $origin");
            header('Vary: Origin');
            header('Access-Control-Allow-Credentials: true');
            header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
            header('Access-Control-Allow-Headers: Content-Type, Authorization');
        }

        if ($request->method === 'OPTIONS') {
            http_response_code(204);
            exit;
        }
    }
}