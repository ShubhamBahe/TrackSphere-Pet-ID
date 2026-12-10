<?php
require_once __DIR__ . '/db.php';
$u = require_login();

$st = db()->prepare(
    'SELECT p.*,
        (SELECT COUNT(*) FROM scan_logs s WHERE s.pet_id = p.id) AS scans,
        (SELECT COUNT(*) FROM found_reports r WHERE r.pet_id = p.id AND r.is_read = 0) AS unread
     FROM pets p WHERE p.user_id = ? ORDER BY p.created_at DESC'
);
$st->execute([$u['id']]);
$pets = $st->fetchAll();

$title = 'My pets · TrackSphere Pet ID';
require __DIR__ . '/includes/header.php';
?>
<main class="page">
  <div class="page-head">
    <div>
      <h1>Hi, <?= e(explode(" ", trim($u["name"]))[0]) ?></h1>
      <p class="muted">Your pets and their QR tags. Each tag opens only that pet's page.</p>
    </div>
    <a class="btn" href="<?= e(url('pet_form.php')) ?>">Add a pet</a>
  </div>

  <?php if (!$pets): ?>
    <div class="empty card">
      <h2>No pets yet</h2>
      <p>Add your pet's details, then print the QR tag and attach it to the collar.</p>
      <a class="btn" href="<?= e(url('pet_form.php')) ?>">Add your first pet</a>
    </div>
  <?php endif; ?>

  <div class="pet-grid">
  <?php foreach ($pets as $p): $age = pet_age($p['birth_date']); ?>
    <article class="card pet-card <?= $p['is_lost'] ? 'is-lost' : '' ?>">
      <div class="pet-card-top">
        <?php if ($p['photo']): ?>
          <img class="avatar" src="<?= e(url('uploads/pets/' . $p['photo'])) ?>" alt="Photo of <?= e($p['name']) ?>">
        <?php else: ?>
          <div class="avatar avatar-empty" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($p['name'], 0, 1))) ?></div>
        <?php endif; ?>
        <div>
          <h2><?= e($p['name']) ?></h2>
          <p class="muted small"><?= e(trim($p['species'] . ($p['breed'] ? ' · ' . $p['breed'] : '') . ($age ? ' · ' . $age : ''))) ?></p>
          <p class="code"><?= e(pet_code((int)$p['id'])) ?></p>
        </div>
      </div>

      <?php if ($p['is_lost']): ?><p class="badge badge-lost">Marked as lost</p><?php endif; ?>

      <dl class="stats">
        <div><dt>Scans</dt><dd><?= (int)$p['scans'] ?></dd></div>
        <div><dt>New found reports</dt><dd class="<?= $p['unread'] ? 'hot' : '' ?>"><?= (int)$p['unread'] ?></dd></div>
      </dl>

      <div class="actions">
        <a class="btn btn-sm" href="<?= e(url('pet_qr.php?id=' . $p['id'])) ?>">QR tag</a>
        <a class="btn btn-sm btn-ghost" href="<?= e(url('pet_form.php?id=' . $p['id'])) ?>">Edit details</a>
        <a class="btn btn-sm btn-ghost" href="<?= e(url('reports.php?id=' . $p['id'])) ?>">Reports<?= $p['unread'] ? ' (' . (int)$p['unread'] . ')' : '' ?></a>
        <a class="btn btn-sm <?= $p['is_lost'] ? 'btn-ok' : 'btn-warn' ?>" href="<?= e(url('pet_lost.php?id=' . $p['id'])) ?>"><?= $p['is_lost'] ? 'Mark as found' : 'Mark as lost' ?></a>
      </div>
    </article>
  <?php endforeach; ?>
  </div>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
