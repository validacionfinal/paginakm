<?php
/**
 * Lead Model - Gestión de leads
 */

namespace App\Models;

class Lead {
    private $db;

    public function __construct() {
        $this->db = db();
    }

    /**
     * Obtener todos los leads
     */
    public function getAll() {
        $sql = "SELECT * FROM leads ORDER BY createdAt DESC";
        return $this->db->fetchAll($sql);
    }

    /**
     * Obtener lead por ID
     */
    public function getById($id) {
        if (!is_numeric($id)) {
            throw new \Exception('ID inválido');
        }

        $sql = "SELECT * FROM leads WHERE id = ?";
        return $this->db->fetchOne($sql, [$id]);
    }

    /**
     * Crear lead
     */
    public function create($data) {
        $nombre = trim($data['nombre'] ?? '');
        $apellidos = trim($data['apellidos'] ?? '');
        $codigoPostal = trim($data['codigoPostal'] ?? '');
        $telefono = trim($data['telefono'] ?? '');
        $condado = trim($data['condado'] ?? '');
        $estado = trim($data['estado'] ?? '');
        $email = trim($data['email'] ?? '');

        // Validación básica
        if (empty($nombre)) {
            throw new \Exception('El nombre es requerido');
        }

        if (empty($apellidos)) {
            throw new \Exception('Los apellidos son requeridos');
        }

        if (empty($codigoPostal)) {
            throw new \Exception('El código postal es requerido');
        }

        if (empty($telefono)) {
            throw new \Exception('El teléfono es requerido');
        }

        // Validar email si se proporciona
        if (!empty($email) && !$this->isValidEmail($email)) {
            throw new \Exception('Email inválido');
        }

        // Validar teléfono (básico)
        if (!$this->isValidPhone($telefono)) {
            throw new \Exception('Teléfono inválido');
        }

        $createdAt = date('Y-m-d H:i:s');
        $email = !empty($email) ? $email : null;

        $sql = "INSERT INTO leads (nombre, apellidos, codigoPostal, telefono, condado, estado, email, createdAt, `read`)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";

        $this->db->execute($sql, [
            $nombre, $apellidos, $codigoPostal, $telefono, $condado, $estado, $email, $createdAt, 0
        ]);

        return $this->db->lastInsertId();
    }

    /**
     * Eliminar lead
     */
    public function remove($id) {
        if (!is_numeric($id)) {
            throw new \Exception('ID inválido');
        }

        $lead = $this->getById($id);
        if (!$lead) {
            throw new \Exception('Lead no encontrado');
        }

        $sql = "DELETE FROM leads WHERE id = ?";
        return $this->db->execute($sql, [$id]);
    }

    /**
     * Contar todos los leads
     */
    public function count() {
        $sql = "SELECT COUNT(*) AS cnt FROM leads";
        $result = $this->db->fetchOne($sql);
        return (int) ($result['cnt'] ?? 0);
    }

    /**
     * Contar leads no leídos
     */
    public function countUnread() {
        $sql = "SELECT COUNT(*) AS cnt FROM leads WHERE `read` = 0";
        $result = $this->db->fetchOne($sql);
        return (int) ($result['cnt'] ?? 0);
    }

    /**
     * Marcar como leído
     */
    public function markRead($id) {
        if (!is_numeric($id)) {
            throw new \Exception('ID inválido');
        }

        $sql = "UPDATE leads SET `read` = 1 WHERE id = ?";
        return $this->db->execute($sql, [$id]);
    }

    /**
     * Marcar como no leído
     */
    public function markUnread($id) {
        if (!is_numeric($id)) {
            throw new \Exception('ID inválido');
        }

        $sql = "UPDATE leads SET `read` = 0 WHERE id = ?";
        return $this->db->execute($sql, [$id]);
    }

    /**
     * Toggle lectura/no lectura
     */
    public function toggleRead($id) {
        if (!is_numeric($id)) {
            throw new \Exception('ID inválido');
        }

        $lead = $this->getById($id);
        if (!$lead) {
            throw new \Exception('Lead no encontrado');
        }

        $newState = $lead['read'] ? 0 : 1;
        $sql = "UPDATE leads SET `read` = ? WHERE id = ?";
        $this->db->execute($sql, [$newState, $id]);

        return $newState;
    }

    /**
     * Obtener leads por estado
     */
    public function getByEstado($estado) {
        $sql = "SELECT * FROM leads WHERE estado = ? ORDER BY createdAt DESC";
        return $this->db->fetchAll($sql, [$estado]);
    }

    /**
     * Obtener leads por código postal
     */
    public function getByCodigoPostal($codigoPostal) {
        $sql = "SELECT * FROM leads WHERE codigoPostal = ? ORDER BY createdAt DESC";
        return $this->db->fetchAll($sql, [$codigoPostal]);
    }

    /**
     * Buscar leads por término
     */
    public function search($term) {
        $term = '%' . trim($term) . '%';
        $sql = "SELECT * FROM leads 
                WHERE nombre LIKE ? OR apellidos LIKE ? OR email LIKE ? OR telefono LIKE ?
                ORDER BY createdAt DESC";
        return $this->db->fetchAll($sql, [$term, $term, $term, $term]);
    }

    /**
     * Validar email
     */
    private function isValidEmail($email) {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    /**
     * Validar teléfono (básico - solo números y caracteres permitidos)
     */
    private function isValidPhone($phone) {
        $phone = preg_replace('/[^0-9+\-\(\)\s]/', '', $phone);
        return strlen($phone) >= 7;
    }
}
?>