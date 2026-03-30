<?php
/**
 * Blog Controller - Gestión de blogs
 */

namespace App\Controllers;

use App\Models\Blog;
use App\Middleware\AuthMiddleware;

class BlogController {
    private $blog;

    public function __construct() {
        $this->blog = new Blog();
    }

    /**
     * GET /api/blogs
     * Obtener todos los blogs (máx 6)
     */
    public function index() {
        try {
            $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 6;

            if ($limit < 1 || $limit > 100) {
                $limit = 6;
            }

            $blogs = $this->blog->getAll($limit);

            return $this->jsonResponse($blogs);

        } catch (\Exception $e) {
            error_log('[BLOGS INDEX ERROR] ' . $e->getMessage());
            return $this->jsonError('Error obteniendo blogs', 500);
        }
    }

    /**
     * GET /api/blogs/{id}
     * Obtener un blog específico
     */
    public function show($id) {
        try {
            if (!is_numeric($id)) {
                return $this->jsonError('ID inválido', 400);
            }

            $blog = $this->blog->getById($id);

            if (!$blog) {
                return $this->jsonError('Blog no encontrado', 404);
            }

            return $this->jsonResponse($blog);

        } catch (\Exception $e) {
            error_log('[BLOGS SHOW ERROR] ' . $e->getMessage());
            return $this->jsonError('Error obteniendo blog', 500);
        }
    }

    /**
     * POST /api/blogs
     * Crear nuevo blog (requiere autenticación)
     */
    public function store() {
        try {
            $user = AuthMiddleware::requireAuth();
            $input = json_decode(file_get_contents('php://input'), true);

            if (!is_array($input)) {
                return $this->jsonError('Datos inválidos', 400);
            }

            // Crear blog
            $id = $this->blog->create($input);
            $created = $this->blog->getById($id);

            error_log('[BLOGS] Nuevo blog creado por: ' . $user['username']);

            return $this->jsonResponse($created, 201);

        } catch (\Exception $e) {
            error_log('[BLOGS STORE ERROR] ' . $e->getMessage());
            return $this->jsonError($e->getMessage(), 400);
        }
    }

    /**
     * PUT /api/blogs/{id}
     * Actualizar blog (requiere autenticación)
     */
    public function update($id) {
        try {
            $user = AuthMiddleware::requireAuth();

            if (!is_numeric($id)) {
                return $this->jsonError('ID inválido', 400);
            }

            $blog = $this->blog->getById($id);
            if (!$blog) {
                return $this->jsonError('Blog no encontrado', 404);
            }

            $input = json_decode(file_get_contents('php://input'), true);

            if (!is_array($input)) {
                return $this->jsonError('Datos inválidos', 400);
            }

            // Actualizar blog
            $this->blog->update($id, $input);
            $updated = $this->blog->getById($id);

            error_log('[BLOGS] Blog ' . $id . ' actualizado por: ' . $user['username']);

            return $this->jsonResponse($updated);

        } catch (\Exception $e) {
            error_log('[BLOGS UPDATE ERROR] ' . $e->getMessage());
            return $this->jsonError($e->getMessage(), 400);
        }
    }

    /**
     * DELETE /api/blogs/{id}
     * Eliminar blog (requiere autenticación)
     */
    public function destroy($id) {
        try {
            $user = AuthMiddleware::requireAuth();

            if (!is_numeric($id)) {
                return $this->jsonError('ID inválido', 400);
            }

            $blog = $this->blog->getById($id);
            if (!$blog) {
                return $this->jsonError('Blog no encontrado', 404);
            }

            $this->blog->remove($id);

            error_log('[BLOGS] Blog ' . $id . ' eliminado por: ' . $user['username']);

            return $this->jsonResponse(['ok' => true]);

        } catch (\Exception $e) {
            error_log('[BLOGS DESTROY ERROR] ' . $e->getMessage());
            return $this->jsonError($e->getMessage(), 400);
        }
    }

    /**
     * GET /api/blogs/search
     * Buscar blogs por término
     */
    public function search() {
        try {
            $term = trim($_GET['q'] ?? '');

            if (empty($term) || strlen($term) < 2) {
                return $this->jsonError('Término de búsqueda inválido', 400);
            }

            $results = $this->blog->search($term);

            return $this->jsonResponse($results);

        } catch (\Exception $e) {
            error_log('[BLOGS SEARCH ERROR] ' . $e->getMessage());
            return $this->jsonError('Error en búsqueda', 500);
        }
    }

    /**
     * GET /api/blogs/count
     * Obtener cantidad de blogs
     */
    public function count() {
        try {
            $count = $this->blog->count();

            return $this->jsonResponse(['count' => $count]);

        } catch (\Exception $e) {
            error_log('[BLOGS COUNT ERROR] ' . $e->getMessage());
            return $this->jsonError('Error contando blogs', 500);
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