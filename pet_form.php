<?php
require_once __DIR__ . '/db.php';
$u   = require_login();
$id  = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$pet = [];
$vaccs = [];

if ($id) {
    $st = db()->prepare('SELECT * FROM pets WHERE id = ? AND user_id = ?');
    $st->execute([$id, $u['id']]);
    $pet = $st->fetch();
    if (!$pet) { flash('Pet not found.', 'err'); redirect('dashboard.php'); }
    $st = db()->prepare('SELECT vaccine_name, given_on, next_due FROM vaccinations WHERE pet_id = ? ORDER BY given_on');
    $st->execute([$id]);
    $vaccs = $st->fetchAll();
} else {
    $pet = [
        'species' => 'Dog', 'owner_name' => $u['name'], 'owner_phone' => $u['phone'],
        'show_owner_phone' => 1, 'show_emergency' => 1, 'show_medical' => 1,
    ];
}

const TEXT_FIELDS = [
    'name', 'species', 'breed', 'gender', 'color', 'birth_date',
    'owner_name', 'owner_phone', 'owner_whatsapp', 'owner_city',
    'emergency_name', 'emergency_phone',
    'allergies', 'medical_conditions', 'medications', 'vet_name', 'vet_phone', 'special_instructions',
];
$errors = [];

function valid_date_or_null(string $x, string $vaccine, array &$errors): ?string {
    if ($x === '') return null;
    $dt = DateTime::createFromFormat('Y-m-d', $x);
    if (!$dt || $dt->format('Y-m-d') !== $x) { $errors[] = "Date for vaccine \"$vaccine\" is not valid."; return null; }
    return $x;
}

function save_photo(array $file, ?string $old, array &$errors): ?string {
    if (empty($file['name']) || $file['error'] === UPLOAD_ERR_NO_FILE) return $old;
    if ($file['error'] !== UPLOAD_ERR_OK) { $errors[] = 'The photo could not be uploaded. Try a smaller image.'; return $old; }
    if ($file['size'] > 3 * 1024 * 1024) { $errors[] = 'Photo is larger than 3 MB.'; return $old; }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $ext  = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
    if (!$ext) { $errors[] = 'Photo must be a JPG, PNG or WebP image.'; return $old; }
    $dir = __DIR__ . '/uploads/pets';
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    $name = bin2hex(random_bytes(12)) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) { $errors[] = 'Could not save the photo on the server.'; return $old; }
    if ($old && is_file($dir . '/' . $old)) @unlink($dir . '/' . $old);
    return $name;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $f = [];
    foreach (TEXT_FIELDS as $k) $f[$k] = trim((string)($_POST[$k] ?? ''));
    foreach (['show_owner_phone', 'show_emergency', 'show_medical'] as $k) $f[$k] = isset($_POST[$k]) ? 1 : 0;

    if ($f['name'] === '') $errors[] = "Enter your pet's name.";
    if ($f['owner_name'] === '') $errors[] = 'Enter the owner name.';
    if (strlen(preg_replace('/\D/', '', $f['owner_phone'])) < 10) $errors[] = 'Enter an owner phone number with at least 10 digits.';
    if (!in_array($f['gender'], ['', 'Male', 'Female'], true)) $f['gender'] = '';
    if ($f['birth_date'] !== '') {
        $d = DateTime::createFromFormat('Y-m-d', $f['birth_date']);
        if (!$d || $d->format('Y-m-d') !== $f['birth_date'] || $d > new DateTime()) $errors[] = 'Birth date is not valid.';
    } else { $f['birth_date'] = null; }
    foreach (['name' => 80, 'breed' => 80, 'color' => 60, 'owner_name' => 120, 'owner_city' => 80] as $k => $max) {
        if (mb_strlen((string)$f[$k]) > $max) $errors[] = ucfirst(str_replace('_', ' ', $k)) . " is too long (max $max characters).";
    }

    // vaccinations
    $newVaccs = [];
    $vn = $_POST['vacc_name'] ?? []; $vg = $_POST['vacc_given'] ?? []; $vd = $_POST['vacc_due'] ?? [];
    foreach ((array)$vn as $i => $n) {
        $n = trim((string)$n);
        if ($n === '') continue;
        $g = trim((string)($vg[$i] ?? '')); $dd = trim((string)($vd[$i] ?? ''));
        $g  = valid_date_or_null($g,  $n, $errors);
        $dd = valid_date_or_null($dd, $n, $errors);
        $newVaccs[] = ['vaccine_name' => mb_substr($n, 0, 120), 'given_on' => $g, 'next_due' => $dd];
    }

    $photo = save_photo($_FILES['photo'] ?? [], $pet['photo'] ?? null, $errors);

    if (!$errors) {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $params = $f;
            $params['photo'] = $photo;
            if ($id) {
                $set = [];
                foreach ($params as $k => $_) $set[] = "$k = :$k";
                $params['id'] = $id; $params['uid'] = $u['id'];
                $pdo->prepare('UPDATE pets SET ' . implode(', ', $set) . ' WHERE id = :id AND user_id = :uid')->execute($params);
            } else {
                $params['user_id'] = $u['id'];
                $cols = array_keys($params);
                $pdo->prepare('INSERT INTO pets (' . implode(',', $cols) . ') VALUES (:' . implode(',:', $cols) . ')')->execute($params);
                $id = (int)$pdo->lastInsertId();
                $pdo->prepare('INSERT INTO qr_tokens (pet_id, token) VALUES (?, ?)')->execute([$id, new_token()]);
                $isNew = true;
            }
            $pdo->prepare('DELETE FROM vaccinations WHERE pet_id = ?')->execute([$id]);
            $ins = $pdo->prepare('INSERT INTO vaccinations (pet_id, vaccine_name, given_on, next_due) VALUES (?,?,?,?)');
            foreach ($newVaccs as $v) $ins->execute([$id, $v['vaccine_name'], $v['given_on'], $v['next_due']]);
            $pdo->commit();
        } catch (Throwable $ex) {
            $pdo->rollBack();
            throw $ex;
        }
        flash(!empty($isNew) ? 'Pet saved. Here is the QR tag. Print it and attach it to the collar.' : 'Details saved.');
        redirect('pet_qr.php?id=' . $id);
    }
    // re-show the form with what was typed
    $pet = array_merge($pet, $f);
    $vaccs = $newVaccs;
}

function v(string $k): string { global $pet; return e($pet[$k] ?? ''); }
function chk(string $k): string { global $pet; return !empty($pet[$k]) ? 'checked' : ''; }

$title = ($id ? 'Edit ' . ($pet['name'] ?? 'pet') : 'Add a pet') . ' · TrackSphere Pet ID';
require __DIR__ . '/includes/header.php';
?>
<main class="page narrow">
  <h1><?= $id ? 'Edit ' . e($pet['name'] ?? 'pet') : 'Add a pet' ?></h1>
  <?php foreach ($errors as $er): ?><div class="flash flash-err inline-flash"><?= e($er) ?></div><?php endforeach; ?>

  <form method="post" enctype="multipart/form-data" class="form">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int)$id ?>">

    <section class="card">
      <h2>Pet details</h2>
      <div class="grid2">
        <label>Pet name *<input name="name" required maxlength="80" value="<?= v('name') ?>"></label>
        <label>Type
          <select name="species">
            <?php foreach (['Dog', 'Cat', 'Rabbit', 'Bird', 'Other'] as $s): ?>
              <option <?= ($pet['species'] ?? '') === $s ? 'selected' : '' ?>><?= e($s) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label>Breed<input name="breed" maxlength="80" value="<?= v('breed') ?>"></label>
        <label>Gender
          <select name="gender">
            <?php foreach (['' => 'Not set', 'Male' => 'Male', 'Female' => 'Female'] as $val => $lab): ?>
              <option value="<?= e($val) ?>" <?= ($pet['gender'] ?? '') === $val ? 'selected' : '' ?>><?= e($lab) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label>Colour / markings<input name="color" maxlength="60" value="<?= v('color') ?>"></label>
        <label>Date of birth<input type="date" name="birth_date" max="<?= date('Y-m-d') ?>" value="<?= v('birth_date') ?>"></label>
      </div>
      <label>Photo (JPG, PNG or WebP, up to 3 MB)
        <input type="file" name="photo" accept="image/jpeg,image/png,image/webp">
      </label>
      <?php if (!empty($pet['photo'])): ?>
        <img class="thumb" src="<?= e(url('uploads/pets/' . $pet['photo'])) ?>" alt="Current photo">
      <?php endif; ?>
    </section>

    <section class="card">
      <h2>Owner details</h2>
      <div class="grid2">
        <label>Owner name *<input name="owner_name" required maxlength="120" value="<?= v('owner_name') ?>"></label>
        <label>Phone number *<input type="tel" name="owner_phone" required value="<?= v('owner_phone') ?>" placeholder="98765 43210"></label>
        <label>WhatsApp number<input type="tel" name="owner_whatsapp" value="<?= v('owner_whatsapp') ?>" placeholder="Leave empty to use phone number"></label>
        <label>City / area<input name="owner_city" maxlength="80" value="<?= v('owner_city') ?>" placeholder="e.g. Nagpur"></label>
        <label>Emergency contact name<input name="emergency_name" maxlength="120" value="<?= v('emergency_name') ?>"></label>
        <label>Emergency contact phone<input type="tel" name="emergency_phone" value="<?= v('emergency_phone') ?>"></label>
      </div>
      <p class="hint">Do not add your home address. Finders only need a way to reach you.</p>
    </section>

    <section class="card">
      <h2>Health care</h2>
      <label>Allergies<textarea name="allergies" rows="2"><?= v('allergies') ?></textarea></label>
      <label>Medical conditions<textarea name="medical_conditions" rows="2"><?= v('medical_conditions') ?></textarea></label>
      <label>Regular medication<textarea name="medications" rows="2"><?= v('medications') ?></textarea></label>
      <div class="grid2">
        <label>Vet / clinic name<input name="vet_name" maxlength="120" value="<?= v('vet_name') ?>"></label>
        <label>Vet phone<input type="tel" name="vet_phone" value="<?= v('vet_phone') ?>"></label>
      </div>
    </section>

    <section class="card">
      <h2>Vaccinations</h2>
      <div id="vacc-rows">
        <?php foreach ($vaccs as $vc): ?>
          <div class="vrow">
            <label>Vaccine<input name="vacc_name[]" value="<?= e($vc['vaccine_name']) ?>" placeholder="e.g. Rabies"></label>
            <label>Given on<input type="date" name="vacc_given[]" value="<?= e($vc['given_on']) ?>"></label>
            <label>Next due<input type="date" name="vacc_due[]" value="<?= e($vc['next_due']) ?>"></label>
            <button type="button" class="linkbtn rm" aria-label="Remove vaccine row">Remove</button>
          </div>
        <?php endforeach; ?>
      </div>
      <button type="button" class="btn btn-sm btn-ghost" id="add-vacc">Add a vaccine</button>
    </section>

    <section class="card">
      <h2>Special instructions</h2>
      <label>Behaviour, diet, how to handle<textarea name="special_instructions" rows="3" placeholder="e.g. Shy with strangers. Offer water first. Needs medicine twice a day."><?= v('special_instructions') ?></textarea></label>
    </section>

    <section class="card">
      <h2>What finders can see</h2>
      <p class="hint">Name, photo, breed and special instructions are always shown. Choose what else is public.</p>
      <label class="check"><input type="checkbox" name="show_owner_phone" <?= chk('show_owner_phone') ?>> Show the Call and WhatsApp buttons (your number is never printed on the page)</label>
      <label class="check"><input type="checkbox" name="show_emergency" <?= chk('show_emergency') ?>> Show the emergency contact</label>
      <label class="check"><input type="checkbox" name="show_medical" <?= chk('show_medical') ?>> Show allergies, conditions, medication and vet details</label>
    </section>

    <div class="actions">
      <button class="btn" type="submit"><?= $id ? 'Save changes' : 'Save pet and get QR tag' ?></button>
      <a class="btn btn-ghost" href="<?= e(url('dashboard.php')) ?>">Cancel</a>
      <?php if ($id): ?><a class="btn btn-danger btn-sm push-right" href="<?= e(url('pet_delete.php?id=' . $id)) ?>">Delete pet</a><?php endif; ?>
    </div>
  </form>
</main>

<template id="vrow-tpl">
  <div class="vrow">
    <label>Vaccine<input name="vacc_name[]" placeholder="e.g. Rabies"></label>
    <label>Given on<input type="date" name="vacc_given[]"></label>
    <label>Next due<input type="date" name="vacc_due[]"></label>
    <button type="button" class="linkbtn rm" aria-label="Remove vaccine row">Remove</button>
  </div>
</template>
<script>
(function () {
  var box = document.getElementById('vacc-rows');
  document.getElementById('add-vacc').addEventListener('click', function () {
    box.appendChild(document.getElementById('vrow-tpl').content.cloneNode(true));
  });
  box.addEventListener('click', function (ev) {
    if (ev.target.classList.contains('rm')) ev.target.closest('.vrow').remove();
  });
})();
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
