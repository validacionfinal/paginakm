<?php
/**
 * Auth Middleware - Validación de JWT y autenticación
 */

namespace App\Middleware;

class AuthMiddleware {
    private static $secret = 'tu_clave_secreta_muy_segura';

    /**
     * Generar JWT token
     */
    public static function generateToken($data) {
        $header = json_encode(['typ' => 'JWT', 'alg' => 'HS256']);
        $payload = json_encode(array_merge($data, ['iat' => time(), 'exp' => time() + (7 * 24 * 60 * 60)]));

        $headerEncoded = self::base64UrlEncode($header);
        $payloadEncoded = self::base64UrlEncode($payload);

        $signature = self::base64UrlEncode(hash_hmac('sha256', "$headerEncoded.$payloadEncoded", self::$secret, true));

        return "$headerEncoded.$payloadEncoded.$signature";
    }

    /**
     * Validar JWT token
     */
    public static function validateToken($token) {
        $parts = explode('.', $token);

        if (count($parts) !== 3) {
            return null;
        }

        list($headerEncoded, $payloadEncoded, $signatureEncoded) = $parts;

        $signature = self::base64UrlEncode(hash_hmac('sha256', "$headerEncoded.$payloadEncoded", self::$secret, true));

        if ($signature !== $signatureEncoded) {
            return null;
        }

        $payload = json_decode(self::base64UrlDecode($payloadEncoded), true);

        // Verificar expiración
        if (isset($payload['exp']) && $payload['exp'] < time()) {
            return null;
        }

        return $payload;
    }

    /**
     * Requerir autenticación
     */
    public static function requireAuth() {
        $headers = getallheaders();
        $authHeader = $headers['Authorization'] ?? '';

        if (empty($authHeader)) {
            http_response_code(401);
            echo json_encode(['error' => 'Token requerido']);
            exit;
        }

        $token = str_replace('Bearer ', '', $authHeader);
        $payload = self::validateToken($token);

        if (!$payload) {
            http_response_code(401);
            echo json_encode(['error' => 'Token inválido']);
            exit;
        }

        return $payload;
    }

    /**
     * Base64 URL encode
     */
    private static function base64UrlEncode($data) {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    /**
     * Base64 URL decode
     */
    private static function base64UrlDecode($data) {
        return base64_decode(strtr($data, '-_', '+/') . str_repeat('=', 4 - strlen($data) % 4));
    }
}
?>