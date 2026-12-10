<?php
require_once __DIR__ . '/db.php';
$u  = require_login();
$id = (int)($_GET['id'] ?? 0);

$st = db()->prepare('SELECT id, name FROM pets WHERE id = ? AND user_id = ?');
$st->execute([$id, $u['id']]);
$pet = $st->fetch();
if (!$pet) { flash('Pet not found.', 'err'); redirect('dashboard.php'); }

$st = db()->prepare('SELECT * FROM found_reports WHERE pet_id = ? ORDER BY created_at DESC LIMIT 100');
$st->execute([$id]);
$reports = $st->fetchAll();
db()->prepare('UPDATE found_reports SET is_read = 1 WHERE pet_id = ?')->execute([$id]);

$st = db()->prepare('SELECT COUNT(*) FROM scan_logs WHERE pet_id = ?');
$st->execute([$id]);
$totalScans = (int)$st->fetchColumn();
$st = db()->prepare('SELECT scanned_at FROM scan_logs WHERE pet_id = ? ORDER BY scanned_at DESC LIMIT 10');
$st->execute([$id]);
$scans = $st->fetchAll();

$title = 'Reports for ' . $pet['name'] . ' · TrackSphere Pet ID';
require __DIR__ . '/includes/header.php';
?>
<main class="page narrow">
  <p><a href="<?= e(url('dashboard.php')) ?>">&larr; My pets</a></p>
  <h1>Reports for <?= e($pet['name']) ?></h1>

  <h2>Found reports</h2>
  <?php if (!$reports): ?>
    <div class="card empty"><p>No one has reported <?= e($pet['name']) ?> yet.</p></div>
  <?php endif; ?>
  <?php foreach ($reports as $r): ?>
    <article class="card report <?= $r['is_read'] ? '' : 'report-new' ?>">
      <p class="small muted"><?= e(date('d M Y, h:i A', strtotime($r['created_at']))) ?><?= $r['is_read'] ? '' : ' · New' ?></p>
      <p><?= nl2br(e($r['message'] ?: '(no message)')) ?></p>
      <p class="small">
        <?php if ($r['finder_name']): ?>From <strong><?= e($r['finder_name']) ?></strong><?php else: ?>Finder did not give a name<?php endif; ?>
      </p>
      <div class="actions">
        <?php if ($r['finder_phone']): ?>
          <a class="btn btn-sm" href="tel:+<?= e(intl_digits($r['finder_phone'])) ?>">Call <?= e($r['finder_phone']) ?></a>
        <?php endif; ?>
        <?php if ($r['latitude'] !== null && $r['longitude'] !== null): ?>
          <a class="btn btn-sm btn-ghost" target="_blank" rel="noopener" href="https://www.google.com/maps?q=<?= e($r['latitude']) ?>,<?= e($r['longitude']) ?>">Open location in Maps</a>
        <?php endif; ?>
      </div>
    </article>
  <?php endforeach; ?>

  <h2>Scan history</h2>
  <div class="card">
    <p><strong><?= $totalScans ?></strong> scan<?= $totalScans === 1 ? '' : 's' ?> in total. Only the time is saved. Nothing identifies the person who scanned.</p>
    <?php if ($scans): ?>
      <ul class="plain">
        <?php foreach ($scans as $s): ?><li><?= e(date('d M Y, h:i A', strtotime($s['scanned_at']))) ?></li><?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </div>

  <p><a class="btn btn-danger btn-sm" href="<?= e(url('pet_delete.php?id=' . $id)) ?>">Delete this pet</a></p>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
