<?php
/**
 * PáginaKM Blog API - Entry Point
 * Production-ready PHP backend
 */

// 🔒 Errores en modo desarrollo/producción
if (getenv('APP_ENV') === 'development') {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(E_ALL);
    ini_set('display_errors', 0);
    ini_set('log_errors', 1);
    ini_set('error_log', __DIR__ . '/logs/error.log');
}

// 🔧 Headers seguros
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('X-XSS-Protection: 1; mode=block');
header('Strict-Transport-Security: max-age=31536000; includeSubDomains');

// ✅ Cargar .env
$envFile = __DIR__ . DIRECTORY_SEPARATOR . '.env';
if (file_exists($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    
    foreach ($lines as $line) {
        if (strpos($line, '=') !== false && strpos($line, '#') !== 0) {
            list($key, $value) = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value);
            
            if (!empty($key)) {
                $_ENV[$key] = $value;
                putenv("$key=$value");
            }
        }
    }
}

// ✅ Cargar Database desde config/
$dbPath = __DIR__ . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'database.php';
if (!file_exists($dbPath)) {
    http_response_code(500);
    die(json_encode(['error' => 'database.php no encontrado', 'ruta' => $dbPath]));
}
require_once $dbPath;

// ✅ Autoloader PSR-4
spl_autoload_register(function ($class) {
    $prefix = 'App\\';
    $base_dir = __DIR__ . DIRECTORY_SEPARATOR . 'src' . DIRECTORY_SEPARATOR;

    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }

    $relative_class = substr($class, $len);
    $file = $base_dir . str_replace('\\', DIRECTORY_SEPARATOR, $relative_class) . '.php';

    if (file_exists($file)) {
        require $file;
    }
});

use App\Router;
use App\Middleware\CorsMiddleware;

// 🌐 CORS
$corsMiddleware = new CorsMiddleware();
$corsMiddleware->handle();

// 🚀 Router - CLAVE: Inicializar ANTES de cargar rutas
$router = new Router();

// 📋 Cargar rutas de API (aquí $router está disponible)
$routesPath = __DIR__ . DIRECTORY_SEPARATOR . 'routes' . DIRECTORY_SEPARATOR . 'api.php';
if (!file_exists($routesPath)) {
    http_response_code(500);
    die(json_encode(['error' => 'api.php no encontrado']));
}
require_once $routesPath;

// 🎯 Ejecutar
$method = $_SERVER['REQUEST_METHOD'];
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// Remover el prefijo de la raíz si existe
$basePath = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');
if ($basePath !== '' && strpos($path, $basePath) === 0) {
    $path = substr($path, strlen($basePath));
}

$path = rtrim($path, '/') ?: '/';

// 🚀 Despachar
$router->dispatch($method, $path);
?>