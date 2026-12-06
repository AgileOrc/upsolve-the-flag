<?php

declare(strict_types=1);

namespace App\Core;

final class Router {
    private array $routes = [];
    private array $middleware = [];

    public function use(callable $middleware): void
    {
        $this->middleware[] = $middleware;
    }

    public function add(string $method, string $pattern, callable|array $handler, array $middleware = []): void
    {
        $this->routes[] = [$method, $pattern, $handler, $middleware];
    }

    public function get(string $p, callable|array $h, array $m = []): void { $this->add('GET', $p, $h, $m); }
    public function post(string $p, callable|array $h, array $m = []): void { $this->add('POST', $p, $h, $m); }
    public function put(string $p, callable|array $h, array $m = []): void { $this->add('PUT', $p, $h, $m); }
    public function patch(string $p, callable|array $h, array $m = []): void { $this->add('PATCH', $p, $h, $m); }
    public function delete(string $p, callable|array $h, array $m = []): void { $this->add('DELETE', $p, $h, $m); }

    public function dispatch(Request $request): never {
        foreach ($this->middleware as $mw) {
            $mw($request);
        }
    
        $pathMatched = false;
        foreach ($this->routes as [$method, $pattern, $handler, $middleware]) {
            $regex = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>[^/]+)', $pattern) . '$#';
            if (!preg_match($regex, $request->path, $m)) {
                continue;
            }

            $pathMatched = true;
            if ($method !== $request->method) {
                continue;
            }

            $request->params = array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY);

            foreach ($middleware as $mw) {
                $mw($request);
            }
            if (is_array($handler)) {
                [$class, $action] = $handler;
                $handler = [new $class(), $action];
            }
            Response::json($handler($request));
        }
        if ($pathMatched) {
            Response::json(['error' => 'Method Not Allowed'], 405);
        }
        Response::json(['error' => 'Not Found'], 404);
    }
}