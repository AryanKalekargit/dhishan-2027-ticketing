<?php
namespace App\Core;

class Router {
    private array $routes = [];

    public function get(string $pattern, $handler): void {
        $this->add('GET', $pattern, $handler);
    }

    public function post(string $pattern, $handler): void {
        $this->add('POST', $pattern, $handler);
    }

    private function add(string $method, string $pattern, $handler): void {
        $regex = preg_replace('#\{([a-zA-Z0-9_]+)\}#', '(?P<$1>[^/]+)', $pattern);
        $this->routes[] = [
            'method' => $method,
            'pattern' => $pattern,
            'regex' => '#^' . $regex . '$#',
            'handler' => $handler,
        ];
    }

    public function dispatch(string $method, string $uri): void {
        $path = parse_url($uri, PHP_URL_PATH) ?? '/';
        $prefix = base_path();
        if ($prefix !== '' && strpos($path, $prefix) === 0) {
            $path = substr($path, strlen($prefix));
        }
        $path = '/' . ltrim($path, '/');
        if ($path !== '/' && substr($path, -1) === '/') {
            $path = rtrim($path, '/');
        }

        foreach ($this->routes as $route) {
            if ($route['method'] !== strtoupper($method)) {
                continue;
            }
            if (preg_match($route['regex'], $path, $matches)) {
                $params = [];
                foreach ($matches as $k => $v) {
                    if (!is_int($k)) {
                        $params[$k] = urldecode($v);
                    }
                }
                [$class, $action] = $route['handler'];
                $controller = new $class();
                $controller->$action($params);
                return;
            }
        }

        if (strpos($path, '/api/') === 0) {
            json_response(['error' => 'Endpoint not found.', 'code' => 'NOT_FOUND'], 404);
        }

        http_response_code(404);
        $title = 'Page Not Found — DHISHAN';
        require __DIR__ . '/../../views/public/404.php';
    }
}
