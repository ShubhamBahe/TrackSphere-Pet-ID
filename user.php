<?php require 'includes/auth.php';
$s = $pdo->prepare('SELECT id,name,city,photo,created_at FROM users WHERE id=?'); $s->execute([(int)($_GET['id'] ?? 0)]); $owner = $s->fetch();
$title = $owner ? $owner['name'] . '’s pets' : 'User not found'; $bodyClass = 'plain';
include 'includes/header.php';
if (!$owner): ?><div class="empty"><p>User not found.</p><a class="btn-dark" href="index.php">Back home</a></div>
<?php else:
$p = $pdo->prepare('SELECT * FROM pets WHERE user_id=? ORDER BY created_at DESC'); $p->execute([$owner['id']]); $pets = $p->fetchAll(); ?>
<div class="topbar"><a class="round" href="javascript:history.back()" aria-label="Back">←</a><h2>Owner</h2><span></span></div>
<div class="owner-head"><img src="<?= photo($owner['photo']) ?>" alt=""><div><h1><?= e($owner['name']) ?></h1><p class="sub"><?= e($owner['city'] ?: 'TrackSphere member') ?> · <?= count($pets) ?> pets</p></div></div>
<section class="block"><?php include 'includes/pet_grid.php'; ?></section>
<?php endif; include 'includes/footer.php'; ?>
