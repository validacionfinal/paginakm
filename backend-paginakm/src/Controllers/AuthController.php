<?php
/**
 * Auth Controller - Autenticación y registro
 */

namespace App\Controllers;

use App\Models\User;
use App\Middleware\AuthMiddleware;

class AuthController {
    private $user;

    public function __construct() {
        $this->user = new User();
    }

    /**
     * POST /api/login
     * Iniciar sesión y obtener JWT
     */
    public function login() {
        try {
            $input = json_decode(file_get_contents('php://input'), true);

            if (empty($input['username']) || empty($input['password'])) {
                return $this->jsonError('Usuario y contraseña requeridos', 400);
            }

            $username = trim($input['username']);
            $password = trim($input['password']);

            // Validar entrada
            if (strlen($username) < 3) {
                return $this->jsonError('Usuario inválido', 400);
            }

            // Buscar usuario
            $user = $this->user->findByUsername($username);

            if (!$user || !$this->user->verifyPassword($user['password'], $password)) {
                // Log de intento fallido
                error_log('[AUTH] Intento de login fallido para: ' . $username);
                return $this->jsonError('Usuario o contraseña incorrectos', 401);
            }

            // Generar JWT token
            $token = AuthMiddleware::generateToken([
                'id' => $user['id'],
                'username' => $user['username']
            ]);

            error_log('[AUTH] Login exitoso para: ' . $username);

            return $this->jsonResponse([
                'token' => $token,
                'username' => $user['username'],
                'id' => $user['id']
            ]);

        } catch (\Exception $e) {
            error_log('[LOGIN ERROR] ' . $e->getMessage());
            return $this->jsonError('Error interno del servidor', 500);
        }
    }

    /**
     * POST /api/register
     * Registrar nuevo usuario
     */
    public function register() {
        try {
            $input = json_decode(file_get_contents('php://input'), true);

            if (empty($input['username']) || empty($input['password'])) {
                return $this->jsonError('Usuario y contraseña requeridos', 400);
            }

            $username = trim($input['username']);
            $password = trim($input['password']);

            // Validar entrada
            if (strlen($username) < 3) {
                return $this->jsonError('El usuario debe tener al menos 3 caracteres', 400);
            }

            if (strlen($password) < 6) {
                return $this->jsonError('La contraseña debe tener al menos 6 caracteres', 400);
            }

            // Verificar si el usuario ya existe
            $exists = $this->user->findByUsername($username);
            if ($exists) {
                return $this->jsonError('El usuario ya existe', 409);
            }

            // Crear usuario
            $userId = $this->user->create($username, $password);

            error_log('[AUTH] Nuevo usuario registrado: ' . $username);

            return $this->jsonResponse([
                'ok' => true,
                'id' => $userId,
                'username' => $username
            ], 201);

        } catch (\Exception $e) {
            error_log('[REGISTER ERROR] ' . $e->getMessage());
            return $this->jsonError($e->getMessage(), 400);
        }
    }

    /**
     * GET /api/me
     * Obtener datos del usuario autenticado
     */
    public function me() {
        try {
            $user = AuthMiddleware::requireAuth();

            if (isset($user['admin']) && $user['admin']) {
                return $this->jsonResponse([
                    'id' => 0,
                    'username' => 'admin',
                    'admin' => true
                ]);
            }

            $userData = $this->user->findById($user['id']);

            if (!$userData) {
                return $this->jsonError('Usuario no encontrado', 404);
            }

            return $this->jsonResponse([
                'id' => $userData['id'],
                'username' => $userData['username'],
                'created_at' => $userData['created_at']
            ]);

        } catch (\Exception $e) {
            error_log('[ME ERROR] ' . $e->getMessage());
            return $this->jsonError('Error interno del servidor', 500);
        }
    }

    /**
     * POST /api/logout
     * Cerrar sesión (lado del cliente)
     */
    public function logout() {
        try {
            AuthMiddleware::requireAuth();

            // En realidad, JWT no tiene logout del lado del servidor
            // El cliente debe eliminar el token
            return $this->jsonResponse([
                'ok' => true,
                'message' => 'Sesión cerrada. Elimina el token del cliente.'
            ]);

        } catch (\Exception $e) {
            return $this->jsonError('Error cerrando sesión', 500);
        }
    }

    /**
     * POST /api/change-password
     * Cambiar contraseña
     */
    public function changePassword() {
        try {
            $user = AuthMiddleware::requireAuth();
            $input = json_decode(file_get_contents('php://input'), true);

            if (empty($input['currentPassword']) || empty($input['newPassword'])) {
                return $this->jsonError('Contraseña actual y nueva requeridas', 400);
            }

            $userData = $this->user->findById($user['id']);

            if (!$userData) {
                return $this->jsonError('Usuario no encontrado', 404);
            }

            // Verificar contraseña actual
            if (!$this->user->verifyPassword($userData['password'], $input['currentPassword'])) {
                return $this->jsonError('Contraseña actual incorrecta', 401);
            }

            // Actualizar contraseña
            $this->user->updatePassword($user['id'], $input['newPassword']);

            error_log('[AUTH] Contraseña cambiada para: ' . $user['username']);

            return $this->jsonResponse([
                'ok' => true,
                'message' => 'Contraseña actualizada'
            ]);

        } catch (\Exception $e) {
            error_log('[CHANGE PASSWORD ERROR] ' . $e->getMessage());
            return $this->jsonError($e->getMessage(), 400);
        }
    }

    /**
     * Respuesta JSON exitosa
     */
    protected function jsonResponse($data, $code = 200) {
        http_response_code($code);
        echo json_encode($data);
        exit;
    }

    /**
     * Respuesta JSON con error
     */
    protected function jsonError($message, $code = 500) {
        http_response_code($code);
        echo json_encode(['error' => $message]);
        exit;
    }
}
?>