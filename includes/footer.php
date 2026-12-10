</main>
<?php if (empty($noNav)): ?>
<nav class="bottom-nav">
  <a href="index.php" class="<?= ($nav??'')==='home'?'on':'' ?>" aria-label="Home"><svg viewBox="0 0 24 24"><path d="M3 11l9-8 9 8v9a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/></svg></a>
  <a href="index.php?lost=1" class="<?= ($nav??'')==='lost'?'on':'' ?>" aria-label="Lost pets"><svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="M21 21l-5-5"/></svg></a>
  <a href="add_pet.php" class="<?= ($nav??'')==='add'?'on':'' ?>" aria-label="Add pet"><svg viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg></a>
  <a href="profile.php" class="<?= ($nav??'')==='profile'?'on':'' ?>" aria-label="My profile"><svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21c1-4 4-6 8-6s7 2 8 6"/></svg></a>
</nav>
<?php endif; ?>
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script src="assets/js/app.js"></script>
</body></html>
