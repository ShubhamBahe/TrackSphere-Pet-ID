<?php
require_once __DIR__ . '/db.php';
$u  = require_login();
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);

$st = db()->prepare('SELECT * FROM pets WHERE id = ? AND user_id = ?');
$st->execute([$id, $u['id']]);
$pet = $st->fetch();
if (!$pet) { flash('Pet not found.', 'err'); redirect('dashboard.php'); }

// Replace QR: old tag stops working, new tag starts. The pet's details and ID stay the same.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $pdo = db();
    $pdo->beginTransaction();
    $pdo->prepare('UPDATE qr_tokens SET is_active = 0 WHERE pet_id = ?')->execute([$id]);
    $pdo->prepare('INSERT INTO qr_tokens (pet_id, token) VALUES (?, ?)')->execute([$id, new_token()]);
    $pdo->commit();
    flash('New QR tag created. The old tag no longer works.');
    redirect('pet_qr.php?id=' . $id);
}

$token = active_token($id);
if (!$token) { // safety net
    $token = new_token();
    db()->prepare('INSERT INTO qr_tokens (pet_id, token) VALUES (?, ?)')->execute([$id, $token]);
}
$link = public_url($token);

$title = 'QR tag for ' . $pet['name'] . ' · TrackSphere Pet ID';
require __DIR__ . '/includes/header.php';
?>
<main class="page narrow">
  <p><a href="<?= e(url('dashboard.php')) ?>">&larr; My pets</a></p>
  <h1>QR tag for <?= e($pet['name']) ?></h1>
  <p class="muted">Anyone who scans this code with their phone camera sees <?= e($pet['name']) ?>'s page. Nobody needs to install an app.</p>

  <section class="card qr-card">
    <div class="tag-preview" id="tag">
      <div class="tag-hole" aria-hidden="true"></div>
      <div id="qr" class="qr-box" aria-label="QR code"></div>
      <p class="tag-name"><?= e($pet['name']) ?></p>
      <p class="tag-line">Scan if found</p>
      <p class="code"><?= e(pet_code((int)$pet['id'])) ?></p>
    </div>

    <div class="qr-side">
      <p class="small muted">This code opens:</p>
      <p class="linkbox"><a href="<?= e($link) ?>" target="_blank" rel="noopener"><?= e($link) ?></a></p>
      <div class="actions">
        <button class="btn" id="dl" type="button">Download PNG</button>
        <button class="btn btn-ghost" id="pr" type="button">Print tag</button>
        <a class="btn btn-ghost" href="<?= e($link) ?>" target="_blank" rel="noopener">Preview page</a>
      </div>
      <p class="hint">Print at least 3 cm wide on waterproof sticker paper or order an engraved tag. Test it with your phone camera before attaching it.</p>
      <?php if (strpos(SITE_URL, 'localhost') !== false): ?>
        <p class="hint warn">Your SITE_URL is still <code>localhost</code>. A phone cannot open this link, so a scan will fail. Set SITE_URL in config.php to your real domain before printing tags.</p>
      <?php endif; ?>
    </div>
  </section>

  <section class="card">
    <h2>Tag damaged or lost?</h2>
    <p>Create a replacement. The old QR code stops working straight away. <?= e($pet['name']) ?>'s details stay exactly the same.</p>
    <form method="post" onsubmit="return confirm('Replace this QR tag? The old printed tag will stop working.');">
      <?= csrf_field() ?>
      <input type="hidden" name="id" value="<?= (int)$id ?>">
      <button class="btn btn-warn" type="submit">Replace QR tag</button>
    </form>
  </section>
</main>

<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
(function () {
  var text = <?= json_encode($link, JSON_UNESCAPED_SLASHES) ?>;
  var holder = document.getElementById('qr');
  new QRCode(holder, { text: text, width: 240, height: 240, colorDark: '#102A43', colorLight: '#ffffff', correctLevel: QRCode.CorrectLevel.H });

  function sourceCanvas() { return holder.querySelector('canvas'); }

  document.getElementById('dl').addEventListener('click', function () {
    var src = sourceCanvas(); if (!src) return;
    var pad = 32, size = src.width + pad * 2;           // white quiet zone so phones can scan it
    var c = document.createElement('canvas'); c.width = c.height = size;
    var ctx = c.getContext('2d'); ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, size, size);
    ctx.drawImage(src, pad, pad);
    var a = document.createElement('a');
    a.download = <?= json_encode(pet_code((int)$pet['id']) . '-qr.png') ?>;
    a.href = c.toDataURL('image/png'); a.click();
  });
  document.getElementById('pr').addEventListener('click', function () { window.print(); });
})();
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
