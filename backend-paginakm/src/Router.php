<?php
/**
 * Router - Sistema de rutas REST API
 */

namespace App;

class Router {
    private $routes = [];
    private $params = [];

    public function __construct() {
        $this->routes = [
            'POST' => [],
            'GET' => [],
            'PUT' => [],
            'DELETE' => [],
            'PATCH' => [],
            'OPTIONS' => [],
        ];
    }

    /**
     * Registrar ruta POST
     */
    public function post($path, $callback) {
        $this->routes['POST'][$path] = $callback;
        return $this;
    }

    /**
     * Registrar ruta GET
     */
    public function get($path, $callback) {
        $this->routes['GET'][$path] = $callback;
        return $this;
    }

    /**
     * Registrar ruta PUT
     */
    public function put($path, $callback) {
        $this->routes['PUT'][$path] = $callback;
        return $this;
    }

    /**
     * Registrar ruta DELETE
     */
    public function delete($path, $callback) {
        $this->routes['DELETE'][$path] = $callback;
        return $this;
    }

    /**
     * Registrar ruta PATCH
     */
    public function patch($path, $callback) {
        $this->routes['PATCH'][$path] = $callback;
        return $this;
    }

    /**
     * Registrar ruta OPTIONS
     */
    public function options($path, $callback) {
        $this->routes['OPTIONS'][$path] = $callback;
        return $this;
    }

    /**
     * Disparar ruta
     */
    public function dispatch($method, $path) {
        // Normalizar path
        $path = rtrim($path, '/') ?: '/';

        // Buscar ruta exacta o parametrizada
        if (isset($this->routes[$method][$path])) {
            $this->executeCallback($this->routes[$method][$path], []);
            return;
        }

        // Buscar rutas con parámetros
        foreach ($this->routes[$method] ?? [] as $pattern => $callback) {
            $this->params = [];
            if ($this->matchRoute($pattern, $path, $this->params)) {
                $this->executeCallback($callback, $this->params);
                return;
            }
        }

        // Ruta no encontrada
        http_response_code(404);
        echo json_encode(['error' => 'Ruta no encontrada']);
        exit;
    }

    /**
     * Comparar patrón de ruta con path actual
     */
    private function matchRoute($pattern, $path, &$matches) {
        // Convertir {id} a expresión regular
        $regexPattern = preg_replace('/\{([^}]+)\}/', '(?P<$1>[^/]+)', $pattern);
        $regexPattern = '#^' . $regexPattern . '$#';
        
        if (preg_match($regexPattern, $path, $foundMatches)) {
            // Extraer solo los parámetros nombrados
            foreach ($foundMatches as $key => $value) {
                if (!is_numeric($key)) {
                    $matches[$key] = $value;
                }
            }
            return true;
        }
        return false;
    }

    /**
     * Ejecutar callback del controlador
     */
    private function executeCallback($callback, $params) {
        if (is_string($callback) && strpos($callback, '@') !== false) {
            list($class, $method) = explode('@', $callback);
            $controllerClass = 'App\\Controllers\\' . $class;

            if (!class_exists($controllerClass)) {
                http_response_code(500);
                echo json_encode(['error' => 'Controlador no encontrado: ' . $controllerClass]);
                exit;
            }

            $instance = new $controllerClass();

            if (!method_exists($instance, $method)) {
                http_response_code(500);
                echo json_encode(['error' => 'Método no encontrado: ' . $method]);
                exit;
            }

            // Llamar método con parámetros
            if (!empty($params)) {
                call_user_func_array([$instance, $method], array_values($params));
            } else {
                call_user_func([$instance, $method]);
            }
        } elseif (is_callable($callback)) {
            call_user_func_array($callback, array_values($params));
        } else {
            http_response_code(500);
            echo json_encode(['error' => 'Callback inválido']);
            exit;
        }
    }
}
?>