<header class="site-header">
  <a class="brand" href="index.php?page=accueil">
    <span class="brand-mark" aria-hidden="true"><svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M12 20.6c-2.2-2.2-9-7.1-9-12.2C3 4.8 7.5 2.7 12 6.8c4.5-4.1 9-2 9 1.6 0 5.1-6.8 10-9 12.2Z"/></svg></span>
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
      <?php $avSrc = Utilisateur::avatarSrc($current); ?>
      <span class="account-link">
        <?php if ($avSrc): ?>
          <img class="avatar avatar-img" src="<?= e($avSrc) ?>" alt="<?= e($current['nom']) ?>">
        <?php else: ?>
          <span class="avatar" style="background:<?= e($current['avatar_couleur'] ?? '#D92735') ?>"><?= e(mb_strtoupper(mb_substr($current['nom'], 0, 1))) ?></span>
        <?php endif; ?>
        <span><?= e($current['nom']) ?></span>
      </span>
      <form method="post" action="index.php?page=deconnexion">
        <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
        <button class="button button-quiet button-small" type="submit">Déconnexion</button>
      </form>
    <?php else: ?>
      <a class="button button-quiet button-small" href="index.php?page=connexion">Connexion</a>
    <?php endif; ?>
  </div>
</header>
