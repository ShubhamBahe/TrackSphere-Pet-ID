<?php require 'includes/auth.php'; $u = require_login();
$pet = null; $err = '';
if (!empty($_GET['code'])) {
  $s = $pdo->prepare('SELECT * FROM pets WHERE pet_code=? AND user_id=?'); $s->execute([$_GET['code'], $u['id']]); $pet = $s->fetch();
  if (!$pet) { header('Location: index.php'); exit; }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $f = array_map('trim', $_POST);
  if (!$f['name'] || !$f['owner_name'] || !$f['owner_phone']) $err = 'Pet name, owner name and phone are required.';
  if (!$err) [$photo, $err] = upload_photo('photo', 'pet_');
  if (!$err) {
    $vals = [$f['name'],$f['species'],$f['breed'],$f['age'],$f['color'],$f['owner_name'],$f['owner_phone'],$f['address'],$f['notes']];
    if ($pet) {
      $pdo->prepare('UPDATE pets SET name=?,species=?,breed=?,age=?,color=?,owner_name=?,owner_phone=?,address=?,notes=?,photo=COALESCE(?,photo) WHERE id=?')
          ->execute([...$vals, $photo, $pet['id']]);
      $code = $pet['pet_code']; $flag = 'saved';
    } else {
      $code = 'TS-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));
      $pdo->prepare('INSERT INTO pets (name,species,breed,age,color,owner_name,owner_phone,address,notes,photo,user_id,pet_code) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)')
          ->execute([...$vals, $photo, $u['id'], $code]);
      $flag = 'new';
    }
    header("Location: pet.php?code=$code&$flag=1"); exit;
  }
}
$v = fn($k, $d = '') => e($_POST[$k] ?? $pet[$k] ?? $d);
$title = $pet ? 'Edit pet' : 'Register a pet'; $nav = 'add'; $bodyClass = 'plain';
include 'includes/header.php'; ?>
<div class="topbar"><a class="round" href="javascript:history.back()" aria-label="Back">←</a><h2><?= $title ?></h2><span></span></div>
<form class="form" method="post" enctype="multipart/form-data">
  <?php if ($err): ?><p class="alert"><?= e($err) ?></p><?php endif; ?>
  <label class="upload"><input type="file" name="photo" accept="image/*" id="photoInput">
    <img id="preview" src="<?= photo($pet['photo'] ?? null) ?>" alt=""><span>Tap to <?= $pet ? 'change' : 'add' ?> photo</span></label>
  <div class="seg">
    <?php foreach (['Dog','Cat','Bird','Other'] as $s): ?>
      <label><input type="radio" name="species" value="<?= $s ?>" <?= $v('species','Dog')===$s?'checked':'' ?>><span><?= $s ?></span></label>
    <?php endforeach; ?>
  </div>
  <input name="name" value="<?= $v('name') ?>" placeholder="Pet name *" required>
  <div class="two"><input name="breed" value="<?= $v('breed') ?>" placeholder="Breed"><input name="age" value="<?= $v('age') ?>" placeholder="Age"></div>
  <input name="color" value="<?= $v('color') ?>" placeholder="Colour / markings">
  <h3 class="label">Contact shown on the tag</h3>
  <input name="owner_name" value="<?= $v('owner_name', $u['name']) ?>" placeholder="Owner name *" required>
  <input name="owner_phone" type="tel" value="<?= $v('owner_phone', $u['phone']) ?>" placeholder="Owner phone *" required>
  <input name="address" value="<?= $v('address', trim($u['address'].' '.$u['city'])) ?>" placeholder="Address">
  <textarea name="notes" rows="3" placeholder="Medical notes, allergies, temperament"><?= $v('notes') ?></textarea>
  <button class="btn-main"><?= $pet ? 'Save changes' : 'Create pet ID' ?></button>
</form>
<?php include 'includes/footer.php'; ?>
