<?php
require_once __DIR__ . '/db.php';
if (session_status() === PHP_SESSION_NONE) session_start();
function user() {
  global $pdo; static $u = null;
  if ($u === null && !empty($_SESSION['uid'])) {
    $s = $pdo->prepare('SELECT * FROM users WHERE id = ?'); $s->execute([$_SESSION['uid']]); $u = $s->fetch() ?: false;
  }
  return $u ?: null;
}
function require_login() { if (!user()) { header('Location: login.php'); exit; } return user(); }
function upload_photo($field, $prefix) {
  if (empty($_FILES[$field]['name'])) return [null, ''];
  $ext = strtolower(pathinfo($_FILES[$field]['name'], PATHINFO_EXTENSION));
  if (!in_array($ext, ['jpg','jpeg','png','webp'])) return [null, 'Photo must be JPG, PNG or WEBP.'];
  if ($_FILES[$field]['size'] > 3*1024*1024) return [null, 'Photo must be under 3 MB.'];
  $name = uniqid($prefix) . ".$ext"; move_uploaded_file($_FILES[$field]['tmp_name'], UPLOAD_DIR . $name);
  return [$name, ''];
}
