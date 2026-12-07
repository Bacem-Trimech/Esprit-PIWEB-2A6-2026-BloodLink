<header class="site-header">
  <a class="brand" href="index.php?page=accueil">
    <span class="brand-mark" aria-hidden="true"><svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M12 20.6c-2.2-2.2-9-7.1-9-12.2C3 4.8 7.5 2.7 12 6.8c4.5-4.1 9-2 9 1.6 0 5.1-6.8 10-9 12.2Z"/></svg></span>
    <span><strong>BloodLink</strong><small>Pharmacies & Médicaments</small></span>
  </a>
  <nav class="main-nav">
    <a href="index.php?page=accueil" <?= $page === 'accueil' ? 'class="active" aria-current="page"' : '' ?>>Accueil</a>
    <a href="index.php?page=pharmacies" <?= $page === 'pharmacies' ? 'class="active" aria-current="page"' : '' ?>>Pharmacies & Stocks</a>
    <a href="index.php?page=medicaments" <?= $page === 'medicaments' ? 'class="active" aria-current="page"' : '' ?>>Médicaments</a>
    <?php if ($current): ?>
      <a href="index.php?page=mon-profil" <?= $page === 'mon-profil' ? 'class="active" aria-current="page"' : '' ?>>Mon profil</a>
    <?php endif; ?>
    <?php if ($current && in_array($current['role'], ['ADMIN', 'RESPONSABLE_PHARMACIE'], true)): ?>
      <a href="index.php?page=<?= $current['role'] === 'ADMIN' ? 'tableau-bord' : 'admin-pharmacies' ?>">← Retour à mon espace</a>
    <?php endif; ?>
  </nav>
  <div class="header-actions">
    <?php if ($current): ?>
      <a class="account-link" href="index.php?page=mon-profil">
        <?= Utilisateur::renderAvatar($current) ?>
        <?= e($current['nom']) ?>
      </a>
      <form method="post" action="index.php?page=deconnexion">
        <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
        <button class="button button-quiet button-small" type="submit">Déconnexion</button>
      </form>
    <?php else: ?>
      <a class="button button-quiet button-small" href="index.php?page=connexion">Connexion</a>
      <a class="button button-primary button-small" href="index.php?page=inscription">Créer un compte</a>
    <?php endif; ?>
  </div>
</header>
