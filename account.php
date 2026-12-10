<?php
require_once __DIR__ . '/db.php';
$u = require_login();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name  = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $new   = (string)($_POST['new_password'] ?? '');
    $cur   = (string)($_POST['current_password'] ?? '');

    if ($name === '') $errors[] = 'Name cannot be empty.';
    if (strlen(preg_replace('/\D/', '', $phone)) < 10) $errors[] = 'Enter a phone number with at least 10 digits.';

    if ($new !== '') {
        if (strlen($new) < 8) $errors[] = 'New password must be at least 8 characters.';
        $st = db()->prepare('SELECT password_hash FROM users WHERE id = ?');
        $st->execute([$u['id']]);
        if (!password_verify($cur, (string)$st->fetchColumn())) $errors[] = 'Current password is incorrect.';
    }
    if (!$errors) {
        db()->prepare('UPDATE users SET name = ?, phone = ? WHERE id = ?')->execute([$name, $phone, $u['id']]);
        if ($new !== '') {
            db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
                ->execute([password_hash($new, PASSWORD_DEFAULT), $u['id']]);
        }
        flash('Account updated.');
        redirect('account.php');
    }
}
$title = 'My account · TrackSphere Pet ID';
require __DIR__ . '/includes/header.php';
?>
<main class="page narrow">
  <h1>My account</h1>
  <?php foreach ($errors as $er): ?><div class="flash flash-err inline-flash"><?= e($er) ?></div><?php endforeach; ?>
  <form method="post" class="card form">
    <?= csrf_field() ?>
    <label>Full name<input name="name" required value="<?= e($u['name']) ?>"></label>
    <label>Email<input value="<?= e($u['email']) ?>" disabled></label>
    <label>Mobile number<input type="tel" name="phone" required value="<?= e($u['phone']) ?>"></label>
    <fieldset>
      <legend>Change password (optional)</legend>
      <label>Current password<input type="password" name="current_password" autocomplete="current-password"></label>
      <label>New password<input type="password" name="new_password" minlength="8" autocomplete="new-password"></label>
    </fieldset>
    <button class="btn" type="submit">Save changes</button>
  </form>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
