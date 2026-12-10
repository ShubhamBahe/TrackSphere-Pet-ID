<?php
require_once __DIR__ . '/config.php';
try {
  $pdo = new PDO('mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset=utf8mb4', DB_USER, DB_PASS,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
} catch (PDOException $e) { die('Database connection failed. Check includes/config.php and import database/schema.sql.'); }
function e($s) { return htmlspecialchars($s ?? '', ENT_QUOTES); }
function photo($p) { return $p ? 'uploads/pets/' . e($p) : 'assets/img/placeholder.svg'; }

// Auto-upgrade older databases (adds users table and pets.user_id if missing)
$pdo->exec("CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(80) NOT NULL, email VARCHAR(120) UNIQUE NOT NULL,
  phone VARCHAR(20), address VARCHAR(255), city VARCHAR(60), photo VARCHAR(255),
  password VARCHAR(255) NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)");
if (!$pdo->query("SHOW COLUMNS FROM pets LIKE 'user_id'")->fetch()) {
  $pdo->exec("ALTER TABLE pets ADD COLUMN user_id INT NULL AFTER id");
}
// Old pets with no owner go to the first account
$pdo->exec("UPDATE pets SET user_id = (SELECT MIN(id) FROM users) WHERE user_id IS NULL");
