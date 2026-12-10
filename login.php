<?php require 'includes/auth.php';
if (user()) { header('Location: index.php'); exit; }
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $s = $pdo->prepare('SELECT * FROM users WHERE email = ?'); $s->execute([trim($_POST['email'])]); $u = $s->fetch();
  if ($u && password_verify($_POST['password'], $u['password'])) {
    session_regenerate_id(true); $_SESSION['uid'] = $u['id']; header('Location: index.php'); exit;
  }
  $err = 'Wrong email or password.';
}
$title = 'Login · TrackSphere'; $bodyClass = 'auth'; $noNav = true;
include 'includes/header.php'; ?>
<div class="splash"><div class="brand">Track<span>Sphere</span></div><div class="paw-big">🐾</div></div>
<div class="auth-body">
  <div class="dots"><i class="on"></i><i></i><i></i></div>
  <h1>Smart<br>Pet Care</h1>
  <p class="sub">Log in to manage your pets and their IDs.</p>
  <form method="post" class="form">
    <?php if ($err): ?><p class="alert"><?= e($err) ?></p><?php endif; ?>
    <input name="email" type="email" placeholder="Email" required>
    <input name="password" type="password" placeholder="Password" required>
    <button class="go"><span class="go-ic">🐾</span>Let’s Go<span class="go-arrows">›››</span></button>
  </form>
  <p class="switch">New here? <a href="register.php">Create an account</a></p>
</div>
<?php include 'includes/footer.php'; ?>
