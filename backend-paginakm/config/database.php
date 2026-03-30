<?php
/**
 * Database Configuration & Connection Pool
 * Usa PDO con prepared statements
 */

// ✅ Cargar variables de entorno
if (file_exists(__DIR__ . '/../.env')) {
    $envFile = __DIR__ . '/../.env';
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

class Database {
    private static $instance = null;
    private $pdo = null;

    private function __construct() {
        $this->connect();
    }

    /**
     * Singleton - Obtener instancia única
     */
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Conectar a la base de datos con PDO
     */
    private function connect() {
        try {
            $host = $_ENV['DB_HOST'] ?? 'localhost';
            $port = $_ENV['DB_PORT'] ?? 3306;
            $dbname = $_ENV['DB_NAME'] ?? 'paginakm_blog';
            $user = $_ENV['DB_USER'] ?? 'root';
            $password = $_ENV['DB_PASS'] ?? '';

            $dsn = "mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4";

            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES  => false,
                PDO::ATTR_PERSISTENT        => true,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
            ];

            $this->pdo = new PDO($dsn, $user, $password, $options);

            // ✅ Logging
            if (($_ENV['APP_ENV'] ?? 'production') === 'development') {
                error_log('[DB] Conexión exitosa');
            }

        } catch (PDOException $e) {
            error_log('[DB ERROR] ' . $e->getMessage());
            http_response_code(500);
            die(json_encode(['error' => 'Error conectando a la base de datos']));
        }
    }

    /**
     * Obtener conexión PDO
     */
    public function getConnection() {
        return $this->pdo;
    }

    /**
     * Ejecutar query con prepared statements
     */
    public function query($sql, $params = []) {
        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt;
        } catch (PDOException $e) {
            error_log('[QUERY ERROR] ' . $e->getMessage() . ' SQL: ' . $sql);
            throw new Exception('Error en base de datos');
        }
    }

    /**
     * Obtener un registro
     */
    public function fetchOne($sql, $params = []) {
        $stmt = $this->query($sql, $params);
        return $stmt->fetch();
    }

    /**
     * Obtener todos los registros
     */
    public function fetchAll($sql, $params = []) {
        $stmt = $this->query($sql, $params);
        return $stmt->fetchAll();
    }

    /**
     * Ejecutar INSERT/UPDATE/DELETE
     */
    public function execute($sql, $params = []) {
        $stmt = $this->query($sql, $params);
        return $stmt->rowCount();
    }

    /**
     * Obtener último ID insertado
     */
    public function lastInsertId() {
        return $this->pdo->lastInsertId();
    }

    /**
     * Transacciones
     */
    public function beginTransaction() {
        return $this->pdo->beginTransaction();
    }

    public function commit() {
        return $this->pdo->commit();
    }

    public function rollback() {
        return $this->pdo->rollBack();
    }
}

// 🎯 Helper global
function db() {
    return Database::getInstance();
}
?>