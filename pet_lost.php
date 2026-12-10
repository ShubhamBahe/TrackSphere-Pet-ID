<?php
require_once __DIR__ . '/db.php';
$u  = require_login();
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);

$st = db()->prepare('SELECT id, name, is_lost, lost_message FROM pets WHERE id = ? AND user_id = ?');
$st->execute([$id, $u['id']]);
$pet = $st->fetch();
if (!$pet) { flash('Pet not found.', 'err'); redirect('dashboard.php'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if ($pet['is_lost']) {
        db()->prepare('UPDATE pets SET is_lost = 0, lost_message = ?, lost_since = NULL WHERE id = ?')->execute(['', $id]);
        flash($pet['name'] . ' is marked as found. The lost alert is removed from the public page.');
    } else {
        $msg = mb_substr(trim((string)($_POST['lost_message'] ?? '')), 0, 300);
        db()->prepare('UPDATE pets SET is_lost = 1, lost_message = ?, lost_since = NOW() WHERE id = ?')->execute([$msg, $id]);
        flash($pet['name'] . ' is marked as lost. Anyone scanning the tag now sees a lost alert.');
    }
    redirect('dashboard.php');
}

$title = ($pet['is_lost'] ? 'Mark as found' : 'Mark as lost') . ' · TrackSphere Pet ID';
require __DIR__ . '/includes/header.php';
?>
<main class="page narrow">
  <h1><?= $pet['is_lost'] ? 'Mark ' . e($pet['name']) . ' as found' : 'Mark ' . e($pet['name']) . ' as lost' ?></h1>
  <form method="post" class="card form">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int)$id ?>">
    <?php if ($pet['is_lost']): ?>
      <p>This removes the red lost alert from <?= e($pet['name']) ?>'s public page.</p>
      <button class="btn btn-ok" type="submit">Yes, <?= e($pet['name']) ?> is found</button>
    <?php else: ?>
      <p>Anyone who scans the tag will see a red lost alert at the top of the page, with your contact buttons.</p>
      <label>Message for finders (optional)
        <textarea name="lost_message" rows="3" maxlength="300" placeholder="e.g. Last seen near Dharampeth garden at 6 pm. Please call me straight away."></textarea>
      </label>
      <button class="btn btn-warn" type="submit">Mark as lost</button>
    <?php endif; ?>
    <a class="btn btn-ghost" href="<?= e(url('dashboard.php')) ?>">Cancel</a>
  </form>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
