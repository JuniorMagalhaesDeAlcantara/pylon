<?php
declare(strict_types=1);

class Router
{
    public function __construct(private array $routes) {}

    public function dispatch(string $method, string $uri): void
    {
        $base = rtrim((string) env('APP_BASE', ''), '/');
        if ($base !== '' && str_starts_with($uri, $base)) {
            $uri = substr($uri, strlen($base));
        }
        $uri = '/' . trim($uri, '/');

        foreach ($this->routes as $route => $handler) {
            [$m, $pattern] = explode(' ', $route, 2);
            if ($m !== $method) {
                continue;
            }
            $regex = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>[0-9]+)', $pattern) . '$#';
            if (preg_match($regex, $uri, $matches)) {
                [$controller, $action] = explode('@', $handler);
                $params = array_map('intval', array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY));
                (new $controller())->$action(...$params);
                return;
            }
        }
        Controller::renderError(404);
    }
}
