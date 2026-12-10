<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Front-controller regex router.
 * Placeholders: {id} = digits, {slug} = lowercase slug, {any} = anything but "/".
 */
final class Router
{
    private array $routes = [];

    public function get(string $path, array $handler, array $middleware = []): void
    {
        $this->add('GET', $path, $handler, $middleware);
    }

    public function post(string $path, array $handler, array $middleware = []): void
    {
        $this->add('POST', $path, $handler, $middleware);
    }

    public function add(string $method, string $path, array $handler, array $middleware = []): void
    {
        $regex = preg_replace_callback('/\{(\w+)\}/', static function (array $m): string {
            $pattern = match ($m[1]) {
                'id' => '\d+',
                'slug' => '[a-z0-9]+(?:-[a-z0-9]+)*',
                default => '[^/]+',
            };
            return '(?P<' . $m[1] . '>' . $pattern . ')';
        }, rtrim($path, '/') ?: '/');
        $this->routes[] = [$method, '#^' . $regex . '$#', $handler, $middleware];
    }

    public function dispatch(Request $request): void
    {
        $path = rtrim($request->path(), '/') ?: '/';
        $method = $request->method();
        $allowed = false;

        foreach ($this->routes as [$m, $regex, $handler, $middleware]) {
            if (!preg_match($regex, $path, $matches)) {
                continue;
            }
            if ($m !== $method && !($m === 'GET' && $method === 'HEAD')) {
                $allowed = true;
                continue;
            }
            $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
            foreach ($middleware as $mw) {
                (new $mw())->handle($request);
            }
            [$class, $action] = $handler;
            (new $class($request))->$action(...array_values($params));
            return;
        }

        if ($allowed) {
            Response::abort(405);
        }
        Response::abort(404);
    }
}
