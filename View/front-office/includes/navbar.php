<header class="site-header">
  <a class="brand" href="index.php?page=accueil">
    <span class="brand-mark">♥</span>
    <span><strong>BloodLink</strong><small>Praticiens & Rendez-vous</small></span>
  </a>
  <nav class="main-nav">
    <a href="index.php?page=accueil" <?= $page === 'accueil' ? 'class="active" aria-current="page"' : '' ?>>Accueil</a>
    <a href="index.php?page=rendez-vous" <?= $page === 'rendez-vous' ? 'class="active" aria-current="page"' : '' ?>>Praticiens & RDV</a>
    <?php if ($current): ?>
      <a href="index.php?page=mes-rendez-vous" <?= $page === 'mes-rendez-vous' ? 'class="active" aria-current="page"' : '' ?>>Mes rendez-vous</a>
    <?php endif; ?>
    <?php if ($current && in_array($current['role'], ['ADMIN', 'RESPONSABLE_RDV'], true)): ?>
      <a href="index.php?page=<?= $current['role'] === 'ADMIN' ? 'tableau-bord' : 'admin-rendez-vous' ?>">← Retour à mon espace</a>
    <?php endif; ?>
  </nav>
  <div class="header-actions">
    <?php if ($current): ?>
      <span class="account-link">
        <span class="avatar" aria-hidden="true" style="background:<?= e($current['avatar_couleur'] ?: ['#D92735', '#3268DC', '#15966A', '#8B5CF6', '#D97706'][(int)$current['id'] % 5]) ?>"><?= e(mb_strtoupper(mb_substr($current['nom'], 0, 1))) ?></span>
        <?= e($current['nom']) ?>
      </span>
      <form method="post" action="index.php?page=deconnexion">
        <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
        <button class="button button-quiet" type="submit">Déconnexion</button>
      </form>
    <?php else: ?>
      <a class="button button-quiet" href="index.php?page=connexion">Connexion</a>
      <a class="button button-primary" href="index.php?page=inscription">Créer un compte</a>
    <?php endif; ?>
  </div>
</header>
