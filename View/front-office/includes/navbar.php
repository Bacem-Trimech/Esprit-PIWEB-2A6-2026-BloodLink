<header class="site-header">
  <a class="brand" href="index.php">
    <span class="brand-mark" aria-hidden="true"><svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M12 20.6c-2.2-2.2-9-7.1-9-12.2C3 4.8 7.5 2.7 12 6.8c4.5-4.1 9-2 9 1.6 0 5.1-6.8 10-9 12.2Z"/></svg></span>
    <span><strong>BloodLink</strong><small>Le lien qui sauve</small></span>
  </a>
  <nav class="main-nav">
    <a href="index.php?page=collectes" <?= in_array($page, ['collectes', 'collecte'], true) ? 'class="active"' : '' ?>>Collectes</a>
    <a href="index.php?page=sos" <?= in_array($page, ['sos', 'sos-nouveau'], true) ? 'class="active"' : '' ?>>SOS sang</a>
    <?php if ($current && $current['role'] === 'DONNEUR'): ?>
      <a href="index.php?page=mes-participations" <?= $page === 'mes-participations' ? 'class="active"' : '' ?>>Mes dons</a>
      <a href="index.php?page=mes-examens" <?= $page === 'mes-examens' ? 'class="active"' : '' ?>>Mes examens</a>
      <a href="index.php?page=mon-qr" <?= $page === 'mon-qr' ? 'class="active"' : '' ?>>Mon QR</a>
    <?php elseif ($current): ?>
      <a href="index.php?page=<?= $current['role'] === 'ADMIN' ? 'tableau-bord' : 'gestion-collectes' ?>">← Retour à mon espace</a>
    <?php endif; ?>
  </nav>
  <div class="header-actions">
    <?php if ($current): ?>
      <a class="account-link" href="index.php?page=profil">
        <?= Utilisateur::renderAvatar($current) ?>
        <?= e($current['nom']) ?>
      </a>
      <form method="post" action="index.php?page=deconnexion">
        <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
        <button class="button button-quiet button-small">Déconnexion</button>
      </form>
    <?php else: ?>
      <a class="button button-quiet button-small" href="index.php?page=connexion">Connexion</a>
      <a class="button button-primary button-small" href="index.php?page=inscription">Créer un compte</a>
    <?php endif; ?>
  </div>
</header>
