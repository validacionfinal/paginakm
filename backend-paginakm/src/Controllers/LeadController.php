<?php
/**
 * Lead Controller - Gestión de leads
 */

namespace App\Controllers;

use App\Models\Lead;
use App\Middleware\AuthMiddleware;

class LeadController {
    private $lead;

    public function __construct() {
        $this->lead = new Lead();
    }

    /**
     * GET /api/leads
     * Obtener todos los leads (requiere autenticación)
     */
    public function index() {
        try {
            $user = AuthMiddleware::requireAuth();

            $leads = $this->lead->getAll();

            return $this->jsonResponse($leads);

        } catch (\Exception $e) {
            error_log('[LEADS INDEX ERROR] ' . $e->getMessage());
            return $this->jsonError('Error interno', 500);
        }
    }

    /**
     * GET /api/leads/{id}
     * Obtener un lead específico
     */
    public function show($id) {
        try {
            $user = AuthMiddleware::requireAuth();

            if (!is_numeric($id)) {
                return $this->jsonError('ID inválido', 400);
            }

            $lead = $this->lead->getById($id);

            if (!$lead) {
                return $this->jsonError('Lead no encontrado', 404);
            }

            return $this->jsonResponse($lead);

        } catch (\Exception $e) {
            error_log('[LEADS SHOW ERROR] ' . $e->getMessage());
            return $this->jsonError('Error interno', 500);
        }
    }

    /**
     * GET /api/leads/count
     * Obtener contador de leads
     */
    public function count() {
        try {
            $user = AuthMiddleware::requireAuth();

            $count = $this->lead->count();
            $unread = $this->lead->countUnread();

            return $this->jsonResponse([
                'count' => $count,
                'unread' => $unread
            ]);

        } catch (\Exception $e) {
            error_log('[LEADS COUNT ERROR] ' . $e->getMessage());
            return $this->jsonError('Error interno', 500);
        }
    }

    /**
     * GET /api/leads/stream
     * SSE Stream para actualizaciones en tiempo real
     */
    public function stream() {
        try {
            $user = AuthMiddleware::requireAuth();

            // Headers para SSE
            header('Content-Type: text/event-stream');
            header('Cache-Control: no-cache, no-transform');
            header('Connection: keep-alive');
            header('X-Accel-Buffering: no');
            header('Access-Control-Allow-Origin: ' . ($_ENV['CORS_ORIGIN'] ?? '*'));

            // Enviar contador inicial
            $count = $this->lead->count();
            $unread = $this->lead->countUnread();

            $this->sendSseEvent('counts', [
                'count' => $count,
                'unread' => $unread
            ]);

            // Heartbeat para mantener conexión viva
            $startTime = time();
            $maxDuration = 3600; // 1 hora máximo

            while ((time() - $startTime) < $maxDuration) {
                sleep(15);

                // Enviar heartbeat
                echo ": keep-alive\n\n";
                flush();

                // Verificar si el cliente desconectó
                if (connection_aborted()) {
                    break;
                }
            }

            exit;

        } catch (\Exception $e) {
            error_log('[LEADS STREAM ERROR] ' . $e->getMessage());
            exit;
        }
    }

    /**
     * POST /api/leads
     * Crear nuevo lead (público)
     */
    public function store() {
        try {
            $input = json_decode(file_get_contents('php://input'), true);

            if (!is_array($input)) {
                return $this->jsonError('Datos inválidos', 400);
            }

            // Crear lead
            $id = $this->lead->create($input);
            $created = $this->lead->getById($id);

            // Log
            error_log('[LEADS] Nuevo lead creado: ' . ($input['nombre'] ?? 'desconocido'));

            return $this->jsonResponse($created, 201);

        } catch (\Exception $e) {
            error_log('[LEADS STORE ERROR] ' . $e->getMessage());
            return $this->jsonError($e->getMessage(), 400);
        }
    }

    /**
     * DELETE /api/leads/{id}
     * Eliminar lead (requiere autenticación)
     */
    public function destroy($id) {
        try {
            $user = AuthMiddleware::requireAuth();

            if (!is_numeric($id)) {
                return $this->jsonError('ID inválido', 400);
            }

            $this->lead->remove($id);

            error_log('[LEADS] Lead ' . $id . ' eliminado por: ' . $user['username']);

            return $this->jsonResponse(['ok' => true]);

        } catch (\Exception $e) {
            error_log('[LEADS DESTROY ERROR] ' . $e->getMessage());
            return $this->jsonError($e->getMessage(), 400);
        }
    }

    /**
     * PATCH /api/leads/{id}/read
     * Marcar lead como leído/no leído
     */
    public function toggleRead($id) {
        try {
            $user = AuthMiddleware::requireAuth();

            if (!is_numeric($id)) {
                return $this->jsonError('ID inválido', 400);
            }

            $input = json_decode(file_get_contents('php://input'), true);

            if (isset($input['read']) && is_bool($input['read'])) {
                if ($input['read']) {
                    $this->lead->markRead($id);
                } else {
                    $this->lead->markUnread($id);
                }
            } else {
                $this->lead->toggleRead($id);
            }

            error_log('[LEADS] Estado de lectura del lead ' . $id . ' actualizado');

            return $this->jsonResponse(['ok' => true]);

        } catch (\Exception $e) {
            error_log('[LEADS TOGGLE READ ERROR] ' . $e->getMessage());
            return $this->jsonError($e->getMessage(), 400);
        }
    }

    /**
     * PATCH /api/leads/{id}/read
     * Alias para compatibilidad - marcar como leído
     */
    public function markRead($id) {
        try {
            $user = AuthMiddleware::requireAuth();

            if (!is_numeric($id)) {
                return $this->jsonError('ID inválido', 400);
            }

            $this->lead->markRead($id);

            error_log('[LEADS] Lead ' . $id . ' marcado como leído');

            return $this->jsonResponse(['ok' => true]);

        } catch (\Exception $e) {
            error_log('[LEADS MARK READ ERROR] ' . $e->getMessage());
            return $this->jsonError($e->getMessage(), 400);
        }
    }

    /**
     * GET /api/leads/by-estado
     * Obtener leads por estado
     */
    public function getByEstado() {
        try {
            $user = AuthMiddleware::requireAuth();

            $estado = trim($_GET['estado'] ?? '');

            if (empty($estado)) {
                return $this->jsonError('Estado requerido', 400);
            }

            $leads = $this->lead->getByEstado($estado);

            return $this->jsonResponse($leads);

        } catch (\Exception $e) {
            error_log('[LEADS BY ESTADO ERROR] ' . $e->getMessage());
            return $this->jsonError('Error interno', 500);
        }
    }

    /**
     * GET /api/leads/by-zip
     * Obtener leads por código postal
     */
    public function getByCodigoPostal() {
        try {
            $user = AuthMiddleware::requireAuth();

            $codigoPostal = trim($_GET['zip'] ?? '');

            if (empty($codigoPostal)) {
                return $this->jsonError('Código postal requerido', 400);
            }

            $leads = $this->lead->getByCodigoPostal($codigoPostal);

            return $this->jsonResponse($leads);

        } catch (\Exception $e) {
            error_log('[LEADS BY ZIP ERROR] ' . $e->getMessage());
            return $this->jsonError('Error interno', 500);
        }
    }

    /**
     * GET /api/leads/search
     * Buscar leads por término
     */
    public function search() {
        try {
            $user = AuthMiddleware::requireAuth();

            $term = trim($_GET['q'] ?? '');

            if (empty($term) || strlen($term) < 2) {
                return $this->jsonError('Término de búsqueda inválido', 400);
            }

            $results = $this->lead->search($term);

            return $this->jsonResponse($results);

        } catch (\Exception $e) {
            error_log('[LEADS SEARCH ERROR] ' . $e->getMessage());
            return $this->jsonError('Error en búsqueda', 500);
        }
    }

    /**
     * Enviar evento SSE
     */
    private function sendSseEvent($event, $data) {
        echo "event: {$event}\n";
        echo "data: " . json_encode($data) . "\n\n";
        flush();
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