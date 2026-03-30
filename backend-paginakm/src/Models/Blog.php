<?php
/**
 * Blog Model - Gestión de blogs
 */

namespace App\Models;

class Blog {
    private $db;

    public function __construct() {
        $this->db = db();
    }

    /**
     * Obtener todos los blogs (máx 6)
     */
    public function getAll($limit = 6) {
        $sql = "SELECT * FROM blogs ORDER BY date DESC LIMIT ?";
        return $this->db->fetchAll($sql, [$limit]);
    }

    /**
     * Obtener blog por ID
     */
    public function getById($id) {
        if (!is_numeric($id)) {
            throw new \Exception('ID inválido');
        }

        $sql = "SELECT * FROM blogs WHERE id = ?";
        return $this->db->fetchOne($sql, [$id]);
    }

    /**
     * Crear blog
     */
    public function create($data) {
        $title = trim($data['title'] ?? '');
        $subtitle = trim($data['subtitle'] ?? '');
        $author = trim($data['author'] ?? '');
        $summary = trim($data['summary'] ?? '');
        $content = trim($data['content'] ?? '');
        $date = $data['date'] ?? date('Y-m-d');
        $image = trim($data['image'] ?? '');

        // Validación
        if (empty($title)) {
            throw new \Exception('El título es requerido');
        }

        if (empty($content)) {
            throw new \Exception('El contenido es requerido');
        }

        // Validar fecha
        if (!$this->isValidDate($date)) {
            throw new \Exception('Fecha inválida');
        }

        $sql = "INSERT INTO blogs (title, subtitle, author, summary, content, date, image, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, NOW())";

        $this->db->execute($sql, [
            $title, $subtitle, $author, $summary, $content, $date, $image
        ]);

        return $this->db->lastInsertId();
    }

    /**
     * Actualizar blog
     */
    public function update($id, $data) {
        if (!is_numeric($id)) {
            throw new \Exception('ID inválido');
        }

        $blog = $this->getById($id);
        if (!$blog) {
            throw new \Exception('Blog no encontrado');
        }

        $title = trim($data['title'] ?? $blog['title']);
        $subtitle = trim($data['subtitle'] ?? $blog['subtitle']);
        $author = trim($data['author'] ?? $blog['author']);
        $summary = trim($data['summary'] ?? $blog['summary']);
        $content = trim($data['content'] ?? $blog['content']);
        $date = $data['date'] ?? $blog['date'];
        $image = trim($data['image'] ?? $blog['image']);

        // Validación
        if (empty($title)) {
            throw new \Exception('El título es requerido');
        }

        if (empty($content)) {
            throw new \Exception('El contenido es requerido');
        }

        if (!$this->isValidDate($date)) {
            throw new \Exception('Fecha inválida');
        }

        $sql = "UPDATE blogs 
                SET title=?, subtitle=?, author=?, summary=?, content=?, date=?, image=?, updated_at=NOW()
                WHERE id=?";

        return $this->db->execute($sql, [
            $title, $subtitle, $author, $summary, $content, $date, $image, $id
        ]);
    }

    /**
     * Eliminar blog
     */
    public function remove($id) {
        if (!is_numeric($id)) {
            throw new \Exception('ID inválido');
        }

        $blog = $this->getById($id);
        if (!$blog) {
            throw new \Exception('Blog no encontrado');
        }

        $sql = "DELETE FROM blogs WHERE id=?";
        return $this->db->execute($sql, [$id]);
    }

    /**
     * Contar blogs
     */
    public function count() {
        $sql = "SELECT COUNT(*) AS cnt FROM blogs";
        $result = $this->db->fetchOne($sql);
        return (int) ($result['cnt'] ?? 0);
    }

    /**
     * Buscar blogs por término
     */
    public function search($term) {
        $term = '%' . trim($term) . '%';
        $sql = "SELECT * FROM blogs 
                WHERE title LIKE ? OR subtitle LIKE ? OR content LIKE ? 
                ORDER BY date DESC";
        return $this->db->fetchAll($sql, [$term, $term, $term]);
    }

    /**
     * Validar formato de fecha
     */
    private function isValidDate($date) {
        $d = \DateTime::createFromFormat('Y-m-d', $date);
        return $d && $d->format('Y-m-d') === $date;
    }
}
?>