<?php
// Open http://localhost/TrackSphere-Pet-ID/setup.php once to create or repair the database.
require __DIR__ . '/includes/config.php';
$log = [];
try {
  $pdo = new PDO('mysql:host='.DB_HOST.';charset=utf8mb4', DB_USER, DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
  try { $pdo->exec('CREATE DATABASE IF NOT EXISTS `'.DB_NAME.'` CHARACTER SET utf8mb4'); } catch (PDOException $e) { /* shared hosting: database is created in the control panel */ }
  $pdo->exec('USE `'.DB_NAME.'`');
  $log[] = 'Database "'.DB_NAME.'" ready';
  $pdo->exec("CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(80) NOT NULL, email VARCHAR(120) UNIQUE NOT NULL,
    phone VARCHAR(20), address VARCHAR(255), city VARCHAR(60), photo VARCHAR(255),
    password VARCHAR(255) NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)");
  $log[] = 'Table "users" ready';
  $pdo->exec("CREATE TABLE IF NOT EXISTS pets (
    id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NULL, pet_code VARCHAR(12) UNIQUE NOT NULL,
    name VARCHAR(80) NOT NULL, species ENUM('Dog','Cat','Bird','Other') DEFAULT 'Dog',
    breed VARCHAR(80), age VARCHAR(30), color VARCHAR(40), photo VARCHAR(255),
    owner_name VARCHAR(80) NOT NULL, owner_phone VARCHAR(20) NOT NULL,
    address VARCHAR(255), notes TEXT, is_lost TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)");
  $have = array_column($pdo->query('SHOW COLUMNS FROM pets')->fetchAll(PDO::FETCH_ASSOC), 'Field');
  $need = ['user_id'=>'INT NULL AFTER id','pet_code'=>'VARCHAR(12) NULL','species'=>"VARCHAR(10) DEFAULT 'Dog'",'breed'=>'VARCHAR(80)','age'=>'VARCHAR(30)',
    'color'=>'VARCHAR(40)','photo'=>'VARCHAR(255)','owner_name'=>"VARCHAR(80) NOT NULL DEFAULT ''",'owner_phone'=>"VARCHAR(20) NOT NULL DEFAULT ''",
    'address'=>'VARCHAR(255)','notes'=>'TEXT','is_lost'=>'TINYINT(1) DEFAULT 0','created_at'=>'TIMESTAMP DEFAULT CURRENT_TIMESTAMP'];
  foreach ($need as $col => $def) if (!in_array($col, $have)) { $pdo->exec("ALTER TABLE pets ADD COLUMN $col $def"); $log[] = "Added missing column pets.$col"; }
  $log[] = 'Table "pets" ready';
  $n = $pdo->exec("UPDATE pets SET user_id = (SELECT MIN(id) FROM users) WHERE user_id IS NULL");
  if ($n) $log[] = "$n old pet(s) linked to the first account";
  $ok = true;
} catch (PDOException $e) { $ok = false; $log[] = 'Error: ' . $e->getMessage(); }
?><!DOCTYPE html><html><head><meta charset="utf-8"><title>TrackSphere setup</title>
<style>body{font-family:system-ui;background:#a9dcf5;display:grid;place-items:center;min-height:100vh;margin:0}
.box{background:#fff;padding:28px;border-radius:24px;max-width:420px;width:90%}li{margin:6px 0}a{display:inline-block;margin-top:14px;background:#151a1f;color:#fff;padding:12px 22px;border-radius:99px;text-decoration:none}</style>
</head><body><div class="box"><h2><?= $ok ? '✅ Setup complete' : '❌ Setup failed' ?></h2><ul>
<?php foreach ($log as $l) echo '<li>' . htmlspecialchars($l) . '</li>'; ?></ul>
<?php if ($ok): ?><a href="register.php">Create account</a> <a href="login.php">Log in</a><?php endif; ?></div></body></html>
