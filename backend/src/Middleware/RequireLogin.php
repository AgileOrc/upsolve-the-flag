<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;

final class RequireLogin
{
    public function __invoke(Request $request): void
    {
        if (Session::userId() === null) {
            Response::json(['error' => 'Unauthorized'], 401);
        }
    }
}