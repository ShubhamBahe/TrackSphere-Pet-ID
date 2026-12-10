<?php if (!$pets): ?>
  <div class="empty"><p>No pets here yet.</p><?php if (user()): ?><a class="btn-dark" href="add_pet.php">Register a pet</a><?php endif; ?></div>
<?php else: ?><div class="grid">
  <?php foreach ($pets as $i => $pet): ?>
    <a class="card tone<?= $i % 3 ?>" href="pet.php?code=<?= e($pet['pet_code']) ?>" style="--d:<?= $i*60 ?>ms">
      <?php if ($pet['is_lost']): ?><b class="tag">Lost</b><?php endif; ?>
      <h3><?= e($pet['name']) ?></h3><small><?= e($pet['breed'] ?: $pet['species']) ?></small>
      <code><?= e($pet['pet_code']) ?></code>
      <img src="<?= photo($pet['photo']) ?>" alt="<?= e($pet['name']) ?>" loading="lazy">
    </a>
  <?php endforeach; ?></div>
<?php endif; ?>
