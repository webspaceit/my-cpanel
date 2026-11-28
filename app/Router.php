<?php
class Router {
    private $routes = [];

    public function addRoute($method, $path, $controller, $action) {
        $pattern = $this->convertPathToRegex($path);
        $this->routes[] = [
            'method' => strtoupper($method),
            'pattern' => $pattern,
            'controller' => $controller,
            'action' => $action
        ];
    }

    public function dispatch() {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        
        if (!$uri) $uri = '/';
        
        $parsedUri = parse_url($uri, PHP_URL_PATH);
        if (!$parsedUri) $parsedUri = '/';

        $basePath = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
        if ($basePath === '.' || $basePath === '/') $basePath = '';
        if ($basePath !== '' && strpos($parsedUri, $basePath) === 0) {
            $parsedUri = substr($parsedUri, strlen($basePath));
        }
        if ($parsedUri === '' ) $parsedUri = '/';
        $parsedUri = rtrim($parsedUri, '/');
        if ($parsedUri === '') $parsedUri = '/';

        foreach ($this->routes as $route) {
            if ($route['method'] === $method && preg_match($route['pattern'], $parsedUri, $matches)) {
                $controllerClass = $route['controller'];
                $action = $route['action'];
                $controller = new $controllerClass();
                return $controller->$action($matches);
            }
        }

        http_response_code(404);
        echo "404 Not Found";
    }

    private function convertPathToRegex($path) {
        if (empty($path)) $path = '/';
        $pattern = preg_replace('/\{([^}]+)\}/', '(?P<$1>[^\/]+)', $path);
        return '@^' . $pattern . '$@i';
    }
}

$router = new Router();
