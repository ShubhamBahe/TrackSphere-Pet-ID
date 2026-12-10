<?php
// PUBLIC pet page. Opened when someone scans a QR tag:  p.php?t=<token>   (or /p/<token>)
require_once __DIR__ . '/db.php';

$token = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', (string)($_GET['t'] ?? '')));
$pet = null;
if ($token !== '') {
    $st = db()->prepare(
        'SELECT p.* FROM qr_tokens q JOIN pets p ON p.id = q.pet_id WHERE q.token = ? AND q.is_active = 1 LIMIT 1'
    );
    $st->execute([$token]);
    $pet = $st->fetch();
}

if (!$pet) {
    http_response_code(404);
    $title = 'Tag not found';
    $bodyClass = 'public';
    require __DIR__ . '/includes/header.php';
    echo '<main class="public-wrap"><div class="card center"><h1>This tag is not active</h1>'
       . '<p>The QR code may have been replaced by the owner, or the link is incomplete. Try scanning the tag again.</p></div></main>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

$petId = (int)$pet['id'];

// Count the scan (time only). Not counted for the owner, and not twice within 10 minutes from the same browser.
$isOwner = !empty($_SESSION['user_id']) && (int)$_SESSION['user_id'] === (int)$pet['user_id'];
$last = $_SESSION['scanned'][$petId] ?? 0;
if (!$isOwner && time() - $last > 600) {
    db()->prepare('INSERT INTO scan_logs (pet_id) VALUES (?)')->execute([$petId]);
    $_SESSION['scanned'][$petId] = time();
}

$st = db()->prepare('SELECT vaccine_name, given_on, next_due FROM vaccinations WHERE pet_id = ? ORDER BY given_on DESC, id DESC');
$st->execute([$petId]);
$vaccs = $st->fetchAll();

$age       = pet_age($pet['birth_date']);
$canCall   = (int)$pet['show_owner_phone'] === 1;
$phoneIntl = intl_digits($pet['owner_phone']);
$waIntl    = intl_digits($pet['owner_whatsapp'] !== '' ? $pet['owner_whatsapp'] : $pet['owner_phone']);
$waText    = "Hello, I found your pet {$pet['name']} (scanned the TrackSphere tag).";
$showMed   = (int)$pet['show_medical'] === 1
    && ($pet['allergies'] || $pet['medical_conditions'] || $pet['medications'] || $pet['vet_name']);
$showEmerg = (int)$pet['show_emergency'] === 1 && $pet['emergency_phone'] !== '';

$title = $pet['name'] . ' · Pet ID';
$bodyClass = 'public';
require __DIR__ . '/includes/header.php';
?>
<main class="public-wrap">

  <?php if ($pet['is_lost']): ?>
    <section class="lost-banner" role="alert">
      <h2><?= e($pet['name']) ?> is lost</h2>
      <p>Please help bring <?= e($pet['name']) ?> home. Use the buttons below to contact the owner.</p>
      <?php if ($pet['lost_message']): ?><p class="lost-note"><?= nl2br(e($pet['lost_message'])) ?></p><?php endif; ?>
    </section>
  <?php endif; ?>

  <section class="idcard">
    <?php if ($pet['photo']): ?>
      <img class="id-photo" src="<?= e(url('uploads/pets/' . $pet['photo'])) ?>" alt="Photo of <?= e($pet['name']) ?>">
    <?php else: ?>
      <div class="id-photo id-photo-empty" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($pet['name'], 0, 1))) ?></div>
    <?php endif; ?>
    <h1><?= e($pet['name']) ?></h1>
    <p class="id-sub"><?= e(trim($pet['species'] . ($pet['breed'] ? ' · ' . $pet['breed'] : ''))) ?></p>
    <dl class="facts">
      <?php if ($pet['gender']): ?><div><dt>Gender</dt><dd><?= e($pet['gender']) ?></dd></div><?php endif; ?>
      <?php if ($age): ?><div><dt>Age</dt><dd><?= e($age) ?></dd></div><?php endif; ?>
      <?php if ($pet['color']): ?><div><dt>Colour</dt><dd><?= e($pet['color']) ?></dd></div><?php endif; ?>
    </dl>
    <p class="code"><?= e(pet_code($petId)) ?></p>
  </section>

  <section class="contact" aria-label="Contact the owner">
    <p class="owner-line">Owner: <strong><?= e($pet['owner_name']) ?></strong><?= $pet['owner_city'] ? ' · ' . e($pet['owner_city']) : '' ?></p>
    <div class="big-actions">
      <?php if ($canCall): ?>
        <a class="big big-call" href="tel:+<?= e($phoneIntl) ?>">Call owner</a>
        <a class="big big-wa" target="_blank" rel="noopener" href="https://wa.me/<?= e($waIntl) ?>?text=<?= rawurlencode($waText) ?>">WhatsApp owner</a>
      <?php endif; ?>
      <a class="big big-found" href="#report">Report found pet</a>
    </div>
    <?php if (!$canCall): ?>
      <p class="small muted center">The owner prefers to be contacted through the form below. They are notified straight away.</p>
    <?php endif; ?>
  </section>

  <?php if ($pet['special_instructions']): ?>
    <section class="card">
      <h2>Please note</h2>
      <p><?= nl2br(e($pet['special_instructions'])) ?></p>
    </section>
  <?php endif; ?>

  <?php if ($showEmerg): ?>
    <section class="card">
      <h2>Emergency contact</h2>
      <p><?= e($pet['emergency_name'] ?: 'Alternate contact') ?></p>
      <a class="btn btn-sm" href="tel:+<?= e(intl_digits($pet['emergency_phone'])) ?>">Call emergency contact</a>
    </section>
  <?php endif; ?>

  <?php if ($showMed): ?>
    <section class="card">
      <h2>Health care</h2>
      <dl class="rows">
        <?php if ($pet['allergies']): ?><div><dt>Allergies</dt><dd><?= nl2br(e($pet['allergies'])) ?></dd></div><?php endif; ?>
        <?php if ($pet['medical_conditions']): ?><div><dt>Medical conditions</dt><dd><?= nl2br(e($pet['medical_conditions'])) ?></dd></div><?php endif; ?>
        <?php if ($pet['medications']): ?><div><dt>Medication</dt><dd><?= nl2br(e($pet['medications'])) ?></dd></div><?php endif; ?>
        <?php if ($pet['vet_name']): ?>
          <div><dt>Vet</dt><dd><?= e($pet['vet_name']) ?>
            <?php if ($pet['vet_phone']): ?> · <a href="tel:+<?= e(intl_digits($pet['vet_phone'])) ?>"><?= e($pet['vet_phone']) ?></a><?php endif; ?></dd></div>
        <?php endif; ?>
      </dl>
    </section>
  <?php endif; ?>

  <?php if ($vaccs): ?>
    <section class="card">
      <h2>Vaccinations</h2>
      <table class="vtable">
        <thead><tr><th>Vaccine</th><th>Given</th><th>Next due</th></tr></thead>
        <tbody>
        <?php foreach ($vaccs as $v): ?>
          <tr>
            <td><?= e($v['vaccine_name']) ?></td>
            <td><?= e(fmt_date($v['given_on']) ?: '–') ?></td>
            <td><?= e(fmt_date($v['next_due']) ?: '–') ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </section>
  <?php endif; ?>

  <section class="card" id="report">
    <h2>Found <?= e($pet['name']) ?>?</h2>
    <p class="muted">Tell the owner where you are. This form sends them a notification. Your details are optional.</p>
    <form method="post" action="<?= e(url('report_found.php')) ?>" class="form" id="found-form">
      <?= csrf_field() ?>
      <input type="hidden" name="t" value="<?= e($token) ?>">
      <input type="hidden" name="lat" id="lat"><input type="hidden" name="lng" id="lng">
      <div class="hp" aria-hidden="true"><label>Leave this empty<input name="website" tabindex="-1" autocomplete="off"></label></div>
      <label>Your name<input name="finder_name" maxlength="120" autocomplete="name"></label>
      <label>Your phone number<input type="tel" name="finder_phone" autocomplete="tel"></label>
      <label>Message<textarea name="message" rows="3" maxlength="600" required placeholder="Where did you find <?= e($pet['name']) ?>? Is <?= e($pet['name']) ?> safe with you?"></textarea></label>
      <button type="button" class="btn btn-ghost" id="loc-btn">Share my current location</button>
      <p class="small muted" id="loc-status"></p>
      <button class="btn" type="submit">Send to owner</button>
    </form>
  </section>
</main>
<script>
(function () {
  var btn = document.getElementById('loc-btn'), status = document.getElementById('loc-status');
  if (!navigator.geolocation) { btn.style.display = 'none'; return; }
  btn.addEventListener('click', function () {
    status.textContent = 'Getting your location…';
    navigator.geolocation.getCurrentPosition(function (pos) {
      document.getElementById('lat').value = pos.coords.latitude.toFixed(6);
      document.getElementById('lng').value = pos.coords.longitude.toFixed(6);
      status.textContent = 'Location added. The owner will see it on a map.';
    }, function () {
      status.textContent = 'Location was not shared. You can still send the message.';
    }, { enableHighAccuracy: true, timeout: 10000 });
  });
})();
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
