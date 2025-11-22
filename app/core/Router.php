// FILE: /app/core/Router.php
<?php

class Router {
    private $routes = [];

    public function get($path, $callback) {
        $this->addRoute('GET', $path, $callback);
    }

    public function post($path, $callback) {
        $this->addRoute('POST', $path, $callback);
    }

    private function addRoute($method, $path, $callback) {
        $this->routes[] = [
            'method' => $method,
            'path' => $path,
            'callback' => $callback
        ];
    }

    public function dispatch() {
        $requestMethod = $_SERVER['REQUEST_METHOD'];
        $requestUri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

        foreach ($this->routes as $route) {
            if ($route['method'] === $requestMethod) {
                $pattern = $this->convertToRegex($route['path']);

                if (preg_match($pattern, $requestUri, $matches)) {
                    array_shift($matches);

                    if (is_array($route['callback'])) {
                        $controller = new $route['callback'][0]();
                        $method = $route['callback'][1];
                        call_user_func_array([$controller, $method], $matches);
                    } else {
                        call_user_func_array($route['callback'], $matches);
                    }
                    return;
                }
            }
        }

        http_response_code(404);
        echo "404 - Page Not Found";
    }

    private function convertToRegex($path) {
        $path = preg_replace('/\{([a-zA-Z0-9_]+)\}/', '([a-zA-Z0-9_-]+)', $path);
        return '#^' . $path . '$#';
    }
}
