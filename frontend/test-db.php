<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// IMPORTANT: use Docker service name as host
$host = 'db';                     // NOT 127.0.0.1
$db   = 'amaclinic_mdbz2025';     // matches MYSQL_DATABASE
$user = 'root';                   // see step 2 below
$pass = 'root';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";

try {
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    echo "✅ Database connection successful!<br>";

    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    echo "Tables found: " . implode(', ', $tables);
} catch (PDOException $e) {
    echo "❌ Connection failed: " . htmlspecialchars($e->getMessage());
}
