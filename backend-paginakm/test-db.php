<?php
// test-connection.php

// Cargar .env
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

// Intentar conectar
try {
    $host = $_ENV['DB_HOST'] ?? 'localhost';
    $port = $_ENV['DB_PORT'] ?? 3306;
    $dbname = $_ENV['DB_NAME'] ?? 'paginakm_blog';
    $user = $_ENV['DB_USER'] ?? 'root';
    $password = $_ENV['DB_PASS'] ?? '';

    echo "📍 Intentando conectar a: $host:$port\n";
    echo "🔑 Usuario: $user\n";
    echo "📦 Base de datos: $dbname\n\n";

    $dsn = "mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4";
    $pdo = new PDO($dsn, $user, $password);

    echo "✅ CONEXIÓN EXITOSA!\n\n";

    // Probar tabla blogs
    $stmt = $pdo->query("SELECT COUNT(*) AS cnt FROM blogs");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "📝 Blogs en BD: " . $result['cnt'] . "\n";

    // Ver primeros 3 blogs
    $stmt = $pdo->query("SELECT id, title, date FROM blogs LIMIT 3");
    $blogs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "\n📋 Primeros blogs:\n";
    foreach ($blogs as $blog) {
        echo "  - [{$blog['id']}] {$blog['title']} ({$blog['date']})\n";
    }

} catch (PDOException $e) {
    echo "❌ ERROR DE CONEXIÓN:\n";
    echo $e->getMessage() . "\n";
}
?>