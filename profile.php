<?php require 'includes/auth.php'; $u = require_login();
$msg = $err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $f = array_map('trim', $_POST);
  [$photo, $err] = upload_photo('photo', 'user_');
  if (!$err && !$f['name']) $err = 'Name is required.';
  if (!$err && !empty($_POST['new_password'])) {
    if (!password_verify($_POST['current_password'], $u['password'])) $err = 'Current password is wrong.';
    elseif (strlen($_POST['new_password']) < 6) $err = 'New password must be at least 6 characters.';
    else $pdo->prepare('UPDATE users SET password=? WHERE id=?')->execute([password_hash($_POST['new_password'], PASSWORD_DEFAULT), $u['id']]);
  }
  if (!$err) {
    $pdo->prepare('UPDATE users SET name=?,phone=?,address=?,city=?,photo=COALESCE(?,photo) WHERE id=?')
        ->execute([$f['name'], $f['phone'], $f['address'], $f['city'], $photo, $u['id']]);
    header('Location: profile.php?saved=1'); exit;
  }
}
$count = $pdo->prepare('SELECT COUNT(*) total, SUM(is_lost) lost FROM pets WHERE user_id=?'); $count->execute([$u['id']]); $c = $count->fetch();
$title = 'My profile'; $nav = 'profile'; $bodyClass = 'plain';
include 'includes/header.php'; ?>
<?php if (isset($_GET['saved'])): ?><p class="toast">Profile saved</p><?php endif; ?>
<div class="topbar"><a class="round" href="index.php" aria-label="Back">←</a><h2>My profile</h2><a class="round" href="logout.php" aria-label="Log out">⎋</a></div>
<form class="form" method="post" enctype="multipart/form-data">
  <?php if ($err): ?><p class="alert"><?= e($err) ?></p><?php endif; ?>
  <label class="upload"><input type="file" name="photo" accept="image/*" id="photoInput">
    <img id="preview" src="<?= photo($u['photo']) ?>" alt=""><span>Change photo</span></label>
  <h2 class="center"><?= e($u['name']) ?></h2><p class="center sub"><?= e($u['email']) ?> · member since <?= date('M Y', strtotime($u['created_at'])) ?></p>
  <div class="facts"><div><small>Pets</small><b><?= (int)$c['total'] ?></b></div><div><small>Lost</small><b><?= (int)$c['lost'] ?></b></div><div><small>City</small><b><?= e($u['city'] ?: '—') ?></b></div></div>
  <h3 class="label">Personal details</h3>
  <input name="name" value="<?= e($u['name']) ?>" placeholder="Full name" required>
  <div class="two"><input name="phone" type="tel" value="<?= e($u['phone']) ?>" placeholder="Phone"><input name="city" value="<?= e($u['city']) ?>" placeholder="City"></div>
  <input name="address" value="<?= e($u['address']) ?>" placeholder="Address">
  <h3 class="label">Change password <small>(optional)</small></h3>
  <div class="two"><input name="current_password" type="password" placeholder="Current"><input name="new_password" type="password" placeholder="New"></div>
  <button class="btn-main">Save changes</button>
  <a class="btn-ghost" href="logout.php">Log out</a>
</form>
<?php include 'includes/footer.php'; ?>
