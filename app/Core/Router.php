<?php
class Router {
    private $routes = [];
    private $basePath = '';

    public function __construct($basePath = '') {
        $this->basePath = $basePath;
    }

    public function get($path, $handler) {
        $this->addRoute('GET', $path, $handler);
        return $this;
    }

    public function post($path, $handler) {
        $this->addRoute('POST', $path, $handler);
        return $this;
    }

    public function put($path, $handler) {
        $this->addRoute('PUT', $path, $handler);
        return $this;
    }

    public function delete($path, $handler) {
        $this->addRoute('DELETE', $path, $handler);
        return $this;
    }

    private function addRoute($method, $path, $handler) {
        $path = $this->basePath . $path;
        $this->routes[] = [
            'method' => $method,
            'path' => $path,
            'handler' => $handler,
        ];
    }

    public function dispatch($requestUri, $requestMethod) {
        $requestUri = parse_url($requestUri, PHP_URL_PATH);
        
        foreach ($this->routes as $route) {
            if ($route['method'] !== $requestMethod) {
                continue;
            }

            $params = $this->matchRoute($route['path'], $requestUri);
            if ($params !== false) {
                if (is_callable($route['handler'])) {
                    return call_user_func_array($route['handler'], array_values($params));
                }
                if (is_array($route['handler'])) {
                    $controller = new $route['handler'][0]();
                    return call_user_func_array([$controller, $route['handler'][1]], array_values($params));
                }
            }
        }

        Response::json(['success' => false, 'message' => '接口不存在'], 404);
    }

    private function matchRoute($pattern, $uri) {
        $patternParts = explode('/', trim($pattern, '/'));
        $uriParts = explode('/', trim($uri, '/'));

        if (count($patternParts) !== count($uriParts)) {
            return false;
        }

        $params = [];
        foreach ($patternParts as $i => $part) {
            if (strpos($part, '{') === 0) {
                $paramName = trim($part, '{}');
                $params[$paramName] = $uriParts[$i];
            } elseif ($part !== $uriParts[$i]) {
                return false;
            }
        }

        return $params;
    }
}
