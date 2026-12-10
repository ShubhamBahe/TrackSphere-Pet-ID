<?php
require_once __DIR__ . '/db.php';
$u  = require_login();
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);

$st = db()->prepare('SELECT id, name, photo FROM pets WHERE id = ? AND user_id = ?');
$st->execute([$id, $u['id']]);
$pet = $st->fetch();
if (!$pet) { flash('Pet not found.', 'err'); redirect('dashboard.php'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    db()->prepare('DELETE FROM pets WHERE id = ? AND user_id = ?')->execute([$id, $u['id']]); // cascades to tokens, vaccines, reports, scans
    if ($pet['photo']) @unlink(__DIR__ . '/uploads/pets/' . $pet['photo']);
    flash($pet['name'] . ' was deleted. Its QR tag no longer works.');
    redirect('dashboard.php');
}
$title = 'Delete ' . $pet['name'] . ' · TrackSphere Pet ID';
require __DIR__ . '/includes/header.php';
?>
<main class="page narrow">
  <h1>Delete <?= e($pet['name']) ?>?</h1>
  <form method="post" class="card form">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int)$id ?>">
    <p>This permanently deletes <?= e($pet['name']) ?>'s details, vaccination records, found reports and QR tag. This cannot be undone.</p>
    <button class="btn btn-danger" type="submit">Delete permanently</button>
    <a class="btn btn-ghost" href="<?= e(url('pet_form.php?id=' . $id)) ?>">Keep <?= e($pet['name']) ?></a>
  </form>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
