<?php
declare(strict_types=1);

/**
 * A tiny router: matches method + path, passes {placeholders} as arguments.
 */
final class Router
{
    /** @var array<int, array{string, string, callable}> */
    private array $routes = [];

    public function add(string $method, string $pattern, callable $handler): void
    {
        $this->routes[] = [$method, $pattern, $handler];
    }

    public function dispatch(string $method, string $path): void
    {
        $pathExists = false;

        foreach ($this->routes as [$routeMethod, $pattern, $handler]) {
            $regex = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>[^/]+)', $pattern) . '$#';

            if (!preg_match($regex, $path, $matches)) {
                continue;
            }
            $pathExists = true;

            if ($routeMethod !== $method) {
                continue;
            }

            $args = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
            $handler(...array_values($args));
            return;
        }

        respond($pathExists ? 405 : 404, [
            'error' => $pathExists ? 'Method not allowed.' : 'Not found.',
        ]);
    }
}
