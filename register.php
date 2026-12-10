<?php require 'includes/auth.php';
if (user()) { header('Location: index.php'); exit; }
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $f = array_map('trim', $_POST);
  if (!$f['name'] || !filter_var($f['email'], FILTER_VALIDATE_EMAIL)) $err = 'Enter your name and a valid email.';
  elseif (strlen($_POST['password']) < 6) $err = 'Password must be at least 6 characters.';
  else {
    $s = $pdo->prepare('SELECT id FROM users WHERE email = ?'); $s->execute([$f['email']]);
    if ($s->fetch()) $err = 'This email is already registered.';
  }
  if (!$err) {
    $pdo->prepare('INSERT INTO users (name,email,phone,city,password) VALUES (?,?,?,?,?)')
        ->execute([$f['name'], $f['email'], $f['phone'], $f['city'], password_hash($_POST['password'], PASSWORD_DEFAULT)]);
    session_regenerate_id(true); $_SESSION['uid'] = $pdo->lastInsertId(); header('Location: index.php'); exit;
  }
}
$title = 'Create account'; $bodyClass = 'auth'; $noNav = true;
include 'includes/header.php'; ?>
<div class="splash small"><div class="brand">Track<span>Sphere</span></div><div class="paw-big">🐾</div></div>
<div class="auth-body">
  <h1>Create account</h1>
  <form method="post" class="form">
    <?php if ($err): ?><p class="alert"><?= e($err) ?></p><?php endif; ?>
    <input name="name" placeholder="Full name" value="<?= e($_POST['name'] ?? '') ?>" required>
    <input name="email" type="email" placeholder="Email" value="<?= e($_POST['email'] ?? '') ?>" required>
    <div class="two"><input name="phone" type="tel" placeholder="Phone" value="<?= e($_POST['phone'] ?? '') ?>"><input name="city" placeholder="City" value="<?= e($_POST['city'] ?? '') ?>"></div>
    <input name="password" type="password" placeholder="Password (min 6)" required>
    <button class="btn-main">Sign up</button>
  </form>
  <p class="switch">Already have an account? <a href="login.php">Log in</a></p>
</div>
<?php include 'includes/footer.php'; ?>
