<?php
class Router {
    private $routes = [];

    public function get($path, $callback) {
        $this->addRoute('GET', $path, $callback);
    }

    public function post($path, $callback) {
        $this->addRoute('POST', $path, $callback);
    }

    public function put($path, $callback) {
        $this->addRoute('PUT', $path, $callback);
    }

    public function delete($path, $callback) {
        $this->addRoute('DELETE', $path, $callback);
    }

    private function addRoute($method, $path, $callback) {
        // Convert {param} to regex (?P<param>[^/]+)
        $pattern = preg_replace('/\{([a-zA-Z0-9_]+)\}/', '(?P<$1>[^/]+)', $path);
        // Add start and end delimiters
        $pattern = '#^' . $pattern . '$#';
        
        $this->routes[] = [
            'method' => $method,
            'pattern' => $pattern,
            'callback' => $callback
        ];
    }

    public function run() {
        $uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        $method = $_SERVER['REQUEST_METHOD'];

        // Normalize URI: remove trailing slash except for root
        // But for this simple API, strict matching to definitions is fine.
        
        // Iterate through registered routes
        foreach ($this->routes as $route) {
            if ($route['method'] === $method) {
                if (preg_match($route['pattern'], $uri, $matches)) {
                    
                    // Filter matches to only keep named parameters
                    $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
                    
                    // Handle callback
                    $callback = $route['callback'];

                    if (is_array($callback)) {
                        $controllerName = $callback[0];
                        $methodName = $callback[1];
                        
                        // Instantiate controller if it's a class name string
                        if (is_string($controllerName)) {
                            $controller = new $controllerName();
                        } else {
                            $controller = $controllerName;
                        }

                        // Call the method with params
                        call_user_func_array([$controller, $methodName], array_values($params));
                        return;
                    } else if (is_callable($callback)) {
                        call_user_func_array($callback, array_values($params));
                        return;
                    }
                }
            }
        }

        // 404 Not Found if no route matches
        $this->sendNotFound();
    }

    private function sendNotFound() {
        header("HTTP/1.1 404 Not Found");
        header("Content-Type: application/json");
        echo json_encode([
            "status" => "error", 
            "message" => "Endpoint not found."
        ]);
    }
}
?>
