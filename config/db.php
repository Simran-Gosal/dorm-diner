<?php
// includes/db_connect.php - Unified database connection
// This file supports BOTH mysqli and PDO

// Database credentials
$host = $_ENV['DB_HOST'] ?? getenv('DB_HOST') ?? 'localhost';
$user = $_ENV['DB_USER'] ?? getenv('DB_USER') ?? '';
$pass = $_ENV['DB_PASS'] ?? getenv('DB_PASS') ?? '';
$db   = $_ENV['DB_NAME'] ?? getenv('DB_NAME') ?? '';

// MySQLi connection (for admin files)
$conn = new mysqli($host, $user, $pass, $db);

// Check mysqli connection
if($conn->connect_error){
    die("Database connection failed: " . $conn->connect_error);
}

// PDO connection (for customer-facing files)
try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("PDO connection failed: " . $e->getMessage());
}

// Now both $conn (mysqli) and $pdo are available in any file that includes this
?>