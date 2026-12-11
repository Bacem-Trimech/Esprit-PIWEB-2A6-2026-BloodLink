<header class="site-header">
  <a class="brand" href="index.php">
    <span class="brand-mark" aria-hidden="true">
      <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M12 20.6c-2.2-2.2-9-7.1-9-12.2C3 4.8 7.5 2.7 12 6.8c4.5-4.1 9-2 9 1.6 0 5.1-6.8 10-9 12.2Z"/></svg>
    </span>
    <span><strong>BloodLink</strong><small>Portail Santé & Don de Sang</small></span>
  </a>
  <nav class="main-nav" aria-label="Navigation principale">
    <a href="index.php?page=collectes" <?= in_array($page, ['accueil', 'collectes', 'collecte'], true) ? 'class="active" aria-current="page"' : '' ?>>
      <svg class="nav-svg" viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 2.7s6 6.7 6 11a6 6 0 1 1-12 0c0-4.3 6-11 6-11Z"/></svg>
      <span>Collectes</span>
    </a>
    <a href="index.php?page=sos" <?= in_array($page, ['sos', 'sos-nouveau'], true) ? 'class="active" aria-current="page"' : '' ?>>
      <svg class="nav-svg" viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/><path d="M12 9v4"/><path d="M12 17h.01"/></svg>
      <span>SOS sang</span>
    </a>
    <a href="index.php?page=carte" <?= $page === 'carte' ? 'class="active" aria-current="page"' : '' ?>>
      <svg class="nav-svg" viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="3 6 9 3 15 6 21 3 21 18 15 21 9 18 3 21"/><line x1="9" y1="3" x2="9" y2="18"/><line x1="15" y1="6" x2="15" y2="21"/></svg>
      <span>Carte GPS</span>
    </a>
    <a href="index.php?page=annuaire" <?= in_array($page, ['annuaire', 'annuaire-detail'], true) ? 'class="active" aria-current="page"' : '' ?>>
      <svg class="nav-svg" viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 21h18"/><path d="M5 21V7l8-4v18"/><path d="M19 21V11l-6-4"/><path d="M9 9h.01M9 13h.01M9 17h.01"/></svg>
      <span>Annuaire</span>
    </a>
    <a href="index.php?page=rendez-vous" <?= $page === 'rendez-vous' ? 'class="active" aria-current="page"' : '' ?>>
      <svg class="nav-svg" viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
      <span>Rendez-vous</span>
    </a>
    <a href="index.php?page=pharmacies" <?= $page === 'pharmacies' ? 'class="active" aria-current="page"' : '' ?>>
      <svg class="nav-svg" viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
      <span>Pharmacies</span>
    </a>
    <a href="index.php?page=laboratoires" <?= $page === 'laboratoires' ? 'class="active" aria-current="page"' : '' ?>>
      <svg class="nav-svg" viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 3h6"/><path d="M10 3v6.5L5.2 18a2 2 0 0 0 1.7 3h10.2a2 2 0 0 0 1.7-3L14 9.5V3"/></svg>
      <span>Laboratoires</span>
    </a>
    <?php if ($current && $current['role'] === 'DONNEUR'): ?>
      <a href="index.php?page=mes-participations" <?= in_array($page, ['mes-participations', 'mes-examens', 'mon-qr'], true) ? 'class="active" aria-current="page"' : '' ?>>
        <svg class="nav-svg" viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 14c1.5-1.5 3-3.2 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.8 0-3 .5-4.5 2-1.5-1.5-2.7-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4 3 5.5l7 7Z"/></svg>
        <span>Mes dons</span>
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
      <a class="button button-quiet button-small" href="index.php?page=connexion">Connexion</a>
      <a class="button button-primary button-small" href="index.php?page=inscription">Créer un compte</a>
    <?php endif; ?>
  </div>
</header>
