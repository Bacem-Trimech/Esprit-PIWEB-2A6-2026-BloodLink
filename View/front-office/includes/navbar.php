<header class="site-header">
  <a class="brand" href="index.php?page=accueil">
    <span class="brand-mark" aria-hidden="true">♥</span>
    <span><strong>BloodLink</strong><small>Laboratoires & Analyses</small></span>
  </a>
  <nav class="main-nav" aria-label="Navigation principale">
    <a href="index.php?page=accueil" <?= $page === 'accueil' ? 'class="active" aria-current="page"' : '' ?>>Accueil</a>
    <a href="index.php?page=laboratoires" <?= $page === 'laboratoires' ? 'class="active" aria-current="page"' : '' ?>>Laboratoires</a>
    <?php if (($current['role'] ?? '') === 'DONNEUR'): ?>
      <a href="index.php?page=mes-analyses" <?= $page === 'mes-analyses' ? 'class="active" aria-current="page"' : '' ?>>Mon espace patient</a>
    <?php elseif (in_array($current['role'] ?? '', LaboratoireController::ROLES, true)): ?>
      <a href="index.php?page=<?= e(Utilisateur::homePageForRole($current['role'])) ?>">Mon espace de gestion</a>
    <?php endif; ?>
  </nav>
  <div class="header-actions">
    <?php if ($current): ?>
      <span class="account-link"><?= e($current['nom']) ?></span>
      <form method="post" action="index.php?page=deconnexion">
        <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
        <button class="button button-quiet" type="submit">Déconnexion</button>
      </form>
    <?php else: ?>
      <a class="button button-quiet" href="index.php?page=connexion">Connexion</a>
    <?php endif; ?>
  </div>
</header>
