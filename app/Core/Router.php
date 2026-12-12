<?php

declare(strict_types=1);

namespace App\Core;

final class Router
{
    private array $routes = [];

    public function get(string $path, array|callable $handler, array $middleware = []): void
    {
        $this->add('GET', $path, $handler, $middleware);
    }

    public function post(string $path, array|callable $handler, array $middleware = []): void
    {
        $this->add('POST', $path, $handler, $middleware);
    }

    private function add(string $method, string $path, array|callable $handler, array $middleware): void
    {
        $this->routes[] = [
            'method' => $method,
            'path' => $path === '/' ? '/' : rtrim($path, '/'),
            'handler' => $handler,
            'middleware' => $middleware,
        ];
    }

    public function dispatch(Request $request): void
    {
        $path = $request->path();
        foreach ($this->routes as $route) {
            if ($route['method'] !== $request->method()) {
                continue;
            }
            $params = $this->match($route['path'], $path);
            if ($params === null) {
                continue;
            }
            $handler = $route['handler'];
            $pipeline = array_reverse($route['middleware']);
            $next = function (Request $req) use ($handler, $params) {
                return $this->invoke($handler, $req, $params);
            };
            foreach ($pipeline as $middleware) {
                $current = $next;
                $next = function (Request $req) use ($middleware, $current) {
                    return $this->runMiddleware($middleware, $req, $current);
                };
            }
            $next($request);
            return;
        }
        abort(404, 'That page could not be found.');
    }

    private function match(string $pattern, string $path): ?array
    {
        $names = [];
        $regex = preg_replace_callback('/\{([a-zA-Z_]+)\}/', function (array $m) use (&$names) {
            $names[] = $m[1];
            return '([^/]+)';
        }, $pattern);
        $regex = '#^' . $regex . '$#';
        if (!preg_match($regex, $path, $matches)) {
            return null;
        }
        array_shift($matches);
        $params = [];
        foreach ($names as $index => $name) {
            $params[$name] = rawurldecode($matches[$index] ?? '');
        }
        return $params;
    }

    private function invoke(array|callable $handler, Request $request, array $params): void
    {
        if (is_array($handler)) {
            [$class, $method] = $handler;
            $controller = new $class();
            $controller->{$method}($request, $params);
            return;
        }
        $handler($request, $params);
    }

    private function runMiddleware(string $definition, Request $request, callable $next): void
    {
        [$name, $argument] = array_pad(explode(':', $definition, 2), 2, null);
        $map = [
            'auth' => \App\Middleware\AuthMiddleware::class,
            'guest' => \App\Middleware\GuestMiddleware::class,
            'staff' => \App\Middleware\StaffMiddleware::class,
            'verified' => \App\Middleware\VerifiedMiddleware::class,
            'permission' => \App\Middleware\PermissionMiddleware::class,
            'role' => \App\Middleware\RoleMiddleware::class,
        ];
        if (!isset($map[$name])) {
            throw new \RuntimeException('Unknown middleware: ' . $name);
        }
        $class = $map[$name];
        (new $class())->handle($request, $next, $argument);
    }
}
