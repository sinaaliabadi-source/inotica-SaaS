<?php

declare(strict_types=1);

final class Router
{
    /** @var array<string, array<int, array{pattern:string, handler:callable}>> */
    private array $routes = [];

    public function get(string $path, callable $handler): void
    {
        $this->add('GET', $path, $handler);
    }

    public function post(string $path, callable $handler): void
    {
        $this->add('POST', $path, $handler);
    }

    public function add(string $method, string $path, callable $handler): void
    {
        $quoted = preg_quote('/' . trim($path, '/'), '#');
        $pattern = preg_replace('/\\\\\{([A-Za-z_][A-Za-z0-9_]*)\\\\\}/', '(?P<$1>[^/]+)', $quoted);
        $this->routes[strtoupper($method)][] = [
            'pattern' => '#^' . ($pattern === '\\/' ? '/' : $pattern) . '/?$#u',
            'handler' => $handler,
        ];
    }

    public function dispatch(string $method, string $uri): void
    {
        $path = rawurldecode((string) parse_url($uri, PHP_URL_PATH));
        foreach ($this->routes[strtoupper($method)] ?? [] as $route) {
            if (preg_match($route['pattern'], $path, $matches) !== 1) {
                continue;
            }
            $parameters = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
            call_user_func_array($route['handler'], $parameters);
            return;
        }

        http_response_code(404);
        echo 'صفحه موردنظر پیدا نشد.';
    }
}
