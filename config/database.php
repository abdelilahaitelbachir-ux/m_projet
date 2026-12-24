<?php
declare(strict_types=1);
require_once __DIR__ . '/env.php';
$host = env_value('DB_HOST', '127.0.0.1');
$dbname = env_value('DB_NAME', 'airfly');
$username = env_value('DB_USER', 'root');
$password = env_value('DB_PASS', '');
try {
    $pdo = new PDO("mysql:host={$host};dbname={$dbname};charset=utf8mb4", $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_STRINGIFY_FETCHES => false,
    ]);
    $pdo->exec("SET time_zone = '+00:00'");
} catch (PDOException $e) {
    error_log('AirFly database connection failed: ' . $e->getMessage());
    http_response_code(503);
    exit('Service temporairement indisponible. Vérifiez la configuration de la base de données.');
}
