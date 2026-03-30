<?php
/**
 * User Model - Gestión de usuarios
 */

namespace App\Models;

class User {
    private $db;

    public function __construct() {
        $this->db = db();
    }

    /**
     * Buscar usuario por username o email
     */
    public function findByUsername($username) {
        $sql = "SELECT * FROM users WHERE username = ? OR email = ?";
        return $this->db->fetchOne($sql, [$username, $username]);
    }

    /**
     * Buscar usuario por ID
     */
    public function findById($id) {
        $sql = "SELECT * FROM users WHERE id = ?";
        return $this->db->fetchOne($sql, [$id]);
    }

    /**
     * Crear usuario
     */
    public function create($username, $email, $password) {
        // Validar entrada
        if (empty($username) || empty($password)) {
            throw new \Exception('Usuario y contraseña requeridos');
        }

        if (strlen($password) < 6) {
            throw new \Exception('La contraseña debe tener al menos 6 caracteres');
        }

        if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new \Exception('Email inválido');
        }

        // Hash de contraseña
        $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

        $sql = "INSERT INTO users (username, email, password, is_admin, is_active, created_at) 
                VALUES (?, ?, ?, ?, ?, NOW())";
        
        try {
            $this->db->execute($sql, [$username, $email ?? null, $hash, 0, 1]);
            return $this->db->lastInsertId();
        } catch (\Exception $e) {
            if (strpos($e->getMessage(), 'Duplicate entry') !== false) {
                throw new \Exception('El usuario o email ya existe');
            }
            throw $e;
        }
    }

    /**
     * Verificar contraseña
     */
    public function verifyPassword($hashedPassword, $plainPassword) {
        return password_verify($plainPassword, $hashedPassword);
    }

    /**
     * Obtener todos los usuarios (sin contraseñas)
     */
    public function getAll() {
        $sql = "SELECT id, username, email, is_admin, is_active, created_at FROM users ORDER BY created_at DESC";
        return $this->db->fetchAll($sql);
    }

    /**
     * Eliminar usuario
     */
    public function delete($id) {
        $sql = "DELETE FROM users WHERE id = ?";
        return $this->db->execute($sql, [$id]);
    }

    /**
     * Actualizar contraseña
     */
    public function updatePassword($id, $newPassword) {
        if (strlen($newPassword) < 6) {
            throw new \Exception('La contraseña debe tener al menos 6 caracteres');
        }

        $hash = password_hash($newPassword, PASSWORD_BCRYPT, ['cost' => 12]);
        $sql = "UPDATE users SET password = ?, updated_at = NOW() WHERE id = ?";
        return $this->db->execute($sql, [$hash, $id]);
    }

    /**
     * Actualizar último login
     */
    public function updateLastLogin($id) {
        $sql = "UPDATE users SET last_login = NOW() WHERE id = ?";
        return $this->db->execute($sql, [$id]);
    }
}
?>