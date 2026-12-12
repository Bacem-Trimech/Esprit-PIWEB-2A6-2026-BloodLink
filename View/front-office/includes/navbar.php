<header class="site-header">
  <a class="brand" href="index.php">
    <span class="brand-mark" aria-hidden="true">
      <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M12 20.6c-2.2-2.2-9-7.1-9-12.2C3 4.8 7.5 2.7 12 6.8c4.5-4.1 9-2 9 1.6 0 5.1-6.8 10-9 12.2Z"/></svg>
    </span>
    <span><strong>BloodLink</strong><small>Portail Santé & Don de Sang</small></span>
  </a>
  <nav class="main-nav" aria-label="Navigation principale">
    <a href="index.php?page=collectes" <?= in_array($page, ['collectes', 'collecte'], true) ? 'class="active" aria-current="page"' : '' ?>>
      <span data-i18n="nav_collectes">Collectes</span>
    </a>
    <a href="index.php?page=sos" <?= in_array($page, ['sos', 'sos-nouveau'], true) ? 'class="active" aria-current="page"' : '' ?>>
      <span data-i18n="nav_sos">SOS sang</span>
    </a>
    <a href="index.php?page=carte" <?= $page === 'carte' ? 'class="active" aria-current="page"' : '' ?>>
      <span data-i18n="nav_carte">Carte</span>
    </a>
    <a href="index.php?page=annuaire" <?= in_array($page, ['annuaire', 'annuaire-detail'], true) ? 'class="active" aria-current="page"' : '' ?>>
      <span data-i18n="nav_annuaire">Annuaire</span>
    </a>
    <a href="index.php?page=rendez-vous" <?= $page === 'rendez-vous' ? 'class="active" aria-current="page"' : '' ?>>
      <span data-i18n="nav_rdv">Rendez-vous</span>
    </a>
    <a href="index.php?page=pharmacies" <?= $page === 'pharmacies' ? 'class="active" aria-current="page"' : '' ?>>
      <span data-i18n="nav_pharma">Pharmacies</span>
    </a>
    <a href="index.php?page=laboratoires" <?= $page === 'laboratoires' ? 'class="active" aria-current="page"' : '' ?>>
      <span data-i18n="nav_labo">Laboratoires</span>
    </a>
    <?php if ($current && $current['role'] === 'DONNEUR'): ?>
      <a href="index.php?page=mes-participations" <?= in_array($page, ['mes-participations', 'mes-examens', 'mon-qr'], true) ? 'class="active" aria-current="page"' : '' ?>>
        <span data-i18n="nav_dons">Mes dons</span>
      </a>
    <?php elseif ($current): ?>
      <a class="nav-staff-return" href="index.php?page=<?= e(Utilisateur::homePageForRole((string)$current['role'])) ?>">← Mon espace</a>
    <?php endif; ?>
  </nav>
  <div class="header-actions">
    <?php if ($current): ?>
      <?php $avSrc = Utilisateur::avatarSrc($current); ?>
      <a class="account-link" href="index.php?page=profil">
        <?php if ($avSrc): ?>
          <img class="avatar avatar-img" src="<?= e($avSrc) ?>" alt="<?= e($current['nom']) ?>">
        <?php else: ?>
          <span class="avatar" aria-hidden="true" style="background:<?= e($current['avatar_couleur'] ?: ['#D92735', '#3268DC', '#15966A', '#8B5CF6', '#D97706'][(int)$current['id'] % 5]) ?>"><?= e(mb_strtoupper(mb_substr($current['nom'], 0, 1))) ?></span>
        <?php endif; ?>
        <span><?= e($current['nom']) ?></span>
      </a>
      <form method="post" action="index.php?page=deconnexion">
        <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
        <button class="button button-quiet button-small">Déconnexion</button>
      </form>
    <?php else: ?>
      <a class="button button-quiet button-small" href="index.php?page=connexion" data-i18n="nav_login">Connexion</a>
      <a class="button button-primary button-small" href="index.php?page=inscription" data-i18n="nav_register">Créer un compte</a>
    <?php endif; ?>
  </div>
</header>
