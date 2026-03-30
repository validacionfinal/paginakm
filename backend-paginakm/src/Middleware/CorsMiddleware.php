<?php
/**
 * CORS Middleware - Manejo de solicitudes CORS
 */

namespace App\Middleware;

class CorsMiddleware {
    /**
     * Manejar CORS
     */
    public function handle() {
        $corsOrigin = $_ENV['CORS_ORIGIN'] ?? 'http://192.168.50.14:5173';

        // Headers CORS
        header('Access-Control-Allow-Origin: ' . $corsOrigin);
        header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, PATCH, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Admin-Token, X-Requested-With');
        header('Access-Control-Allow-Credentials: true');
        header('Access-Control-Max-Age: 86400');

        // Responder a OPTIONS preflight
        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(200);
            exit();
        }
    }

    /**
     * Validar origen
     */
    public static function validateOrigin($origin) {
        $allowedOrigins = explode(',', $_ENV['CORS_ORIGIN'] ?? 'http://192.168.50.14:5173');
        $allowedOrigins = array_map('trim', $allowedOrigins);

        return in_array($origin, $allowedOrigins);
    }
}
?>