<?php require 'includes/auth.php';
$lost = isset($_GET['lost']);
$u = $lost ? user() : require_login();
$q = trim($_GET['q'] ?? ''); $sp = $_GET['species'] ?? '';
$sql = 'SELECT * FROM pets WHERE ' . ($lost ? 'is_lost = 1' : 'user_id = ?'); $p = $lost ? [] : [$u['id']];
if ($q) { $sql .= ' AND (name LIKE ? OR pet_code LIKE ? OR breed LIKE ?)'; array_push($p, "%$q%", "%$q%", "%$q%"); }
if ($sp) { $sql .= ' AND species = ?'; $p[] = $sp; }
$st = $pdo->prepare($sql . ' ORDER BY created_at DESC'); $st->execute($p); $pets = $st->fetchAll();
$title = 'TrackSphere Pet ID'; $nav = $lost ? 'lost' : 'home';
include 'includes/header.php'; ?>
<header class="hero">
  <div class="hero-top">
    <div class="brand">Track<span>Sphere</span></div>
    <?php if ($u): ?><a href="profile.php" class="avatar"><img src="<?= photo($u['photo']) ?>" alt="My profile"></a>
    <?php else: ?><a href="login.php" class="pill-link">Log in</a><?php endif; ?>
  </div>
  <?php if ($u && !$lost): ?><p class="hello">Hi, <?= e(strtok($u['name'], ' ')) ?> 👋</p><?php endif; ?>
  <h1><?= $lost ? 'Lost pets' : 'For your buddies' ?></h1>
  <form class="search" method="get">
    <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="M21 21l-5-5"/></svg>
    <input name="q" value="<?= e($q) ?>" placeholder="Search by name, breed or pet ID">
    <?php if ($lost): ?><input type="hidden" name="lost" value="1"><?php endif; ?>
  </form>
</header>
<section class="block">
  <div class="row-head"><h2>Categories</h2><a href="index.php<?= $lost?'?lost=1':'' ?>">View all</a></div>
  <div class="chips">
    <?php foreach (['Dog'=>'🐶','Cat'=>'🐱','Bird'=>'🦜','Other'=>'🐾'] as $k=>$ic): ?>
      <a class="chip <?= $sp===$k?'on':'' ?>" href="?species=<?= $k ?><?= $lost?'&lost=1':'' ?>"><span><?= $ic ?></span><?= $k ?></a>
    <?php endforeach; ?>
  </div>
</section>
<section class="block">
  <div class="row-head"><h2><?= $lost ? 'Reported lost' : 'My pets' ?> (<?= count($pets) ?>)</h2><?php if (!$lost): ?><a href="add_pet.php">+ Add</a><?php endif; ?></div>
  <?php include 'includes/pet_grid.php'; ?>
</section>
<?php if (!$lost): ?><div class="promo"><span>🏷️</span><p>Print a QR tag from any pet’s page.</p><a href="add_pet.php">Add pet</a></div><?php endif; ?>
<?php include 'includes/footer.php'; ?>
