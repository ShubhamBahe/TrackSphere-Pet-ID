<?php require 'includes/auth.php';
$code = $_GET['code'] ?? '';
$s = $pdo->prepare('SELECT p.*, u.name AS uname FROM pets p JOIN users u ON u.id = p.user_id WHERE pet_code = ?'); $s->execute([$code]); $pet = $s->fetch();
$mine = $pet && user() && user()['id'] == $pet['user_id'];
if ($mine && $_SERVER['REQUEST_METHOD'] === 'POST') {
  if (($_POST['action'] ?? '') === 'delete') {
    $pdo->prepare('DELETE FROM pets WHERE id=?')->execute([$pet['id']]);
    if ($pet['photo']) @unlink(UPLOAD_DIR . $pet['photo']);
    header('Location: index.php'); exit;
  }
  $pdo->prepare('UPDATE pets SET is_lost = 1 - is_lost WHERE id = ?')->execute([$pet['id']]);
  header('Location: pet.php?code=' . urlencode($code)); exit;
}
$title = $pet ? $pet['name'] . ' · Pet ID' : 'Pet not found'; $bodyClass = 'plain';
include 'includes/header.php';
if (!$pet): ?>
  <div class="empty"><p>No pet found with ID <?= e($code) ?>.</p><a class="btn-dark" href="index.php">Back home</a></div>
<?php else: ?>
<div class="topbar"><a class="round" href="javascript:history.back()" aria-label="Back">←</a><h2>Details</h2>
  <button class="round" id="shareBtn" aria-label="Share">⤴</button></div>
<?php if (isset($_GET['new'])): ?><p class="toast">Pet ID created</p><?php elseif (isset($_GET['saved'])): ?><p class="toast">Changes saved</p><?php endif; ?>
<section class="detail">
  <h1><?= e($pet['name']) ?></h1>
  <p class="sub"><?= e(trim($pet['breed'].' '.$pet['species'])) ?> · owned by <a href="user.php?id=<?= (int)$pet['user_id'] ?>"><?= e($pet['uname']) ?></a></p>
  <div class="orbit"><img src="<?= photo($pet['photo']) ?>" alt="<?= e($pet['name']) ?>"></div>
  <div class="id-pill"><?= e($pet['pet_code']) ?></div>
  <?php if ($pet['is_lost']): ?><p class="lost-banner">This pet is marked lost. If found, please call the owner.</p><?php endif; ?>
  <div class="facts">
    <div><small>Age</small><b><?= e($pet['age'] ?: '—') ?></b></div>
    <div><small>Colour</small><b><?= e($pet['color'] ?: '—') ?></b></div>
    <div><small>Contact</small><b><?= e($pet['owner_name']) ?></b></div>
  </div>
  <?php if ($pet['address']): ?><p class="notes">📍 <?= e($pet['address']) ?></p><?php endif; ?>
  <?php if ($pet['notes']): ?><p class="notes"><?= nl2br(e($pet['notes'])) ?></p><?php endif; ?>
  <div class="qr-box"><div id="qr"></div><button class="btn-dark" id="printBtn">Print QR tag</button></div>
  <a class="btn-main" href="tel:<?= e($pet['owner_phone']) ?>">Call owner</a>
  <?php if ($mine): ?>
    <div class="owner-actions">
      <a class="btn-dark" href="add_pet.php?code=<?= e($pet['pet_code']) ?>">Edit</a>
      <form method="post"><button class="btn-dark"><?= $pet['is_lost'] ? 'Mark found' : 'Mark lost' ?></button></form>
      <form method="post" onsubmit="return confirm('Delete <?= e($pet['name']) ?>? This cannot be undone.')"><input type="hidden" name="action" value="delete"><button class="btn-dark danger">Delete</button></form>
    </div>
  <?php endif; ?>
</section>
<?php endif; include 'includes/footer.php'; ?>
