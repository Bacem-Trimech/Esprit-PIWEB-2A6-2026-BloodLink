<?php
$isPharmaLaboActive = in_array($page, ['pharmacies', 'laboratoires'], true);
$isBloodActive = in_array($page, ['collectes', 'collecte', 'sos', 'sos-nouveau', 'eligibilite', 'mes-participations', 'mes-examens', 'mon-qr', 'classement'], true);
?>
<header class="site-header">
  <a class="brand" href="index.php">
    <span class="brand-mark" aria-hidden="true">
      <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M12 20.6c-2.2-2.2-9-7.1-9-12.2C3 4.8 7.5 2.7 12 6.8c4.5-4.1 9-2 9 1.6 0 5.1-6.8 10-9 12.2Z"/></svg>
    </span>
    <span><strong>BloodLink</strong><small>Santé & Soins en Tunisie</small></span>
  </a>

  <nav class="main-nav" aria-label="Navigation principale">
    <a class="nav-top-link<?= $page === 'rendez-vous' ? ' active' : '' ?>" href="index.php?page=rendez-vous" <?= $page === 'rendez-vous' ? 'aria-current="page"' : '' ?>>
      <span data-i18n="nav_rdv">Rendez-vous</span>
    </a>

    <div class="nav-dropdown" data-nav-dropdown>
      <button type="button" class="nav-top-link nav-dropdown-trigger<?= $isPharmaLaboActive ? ' active' : '' ?>" aria-expanded="false" aria-haspopup="true">
        <span data-i18n="nav_pharma_labo">Pharmacies &amp; Labos</span>
        <svg class="nav-chevron" viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
      </button>
      <div class="nav-dropdown-menu" role="menu">
        <a class="nav-dropdown-item<?= $page === 'pharmacies' ? ' is-current' : '' ?>" href="index.php?page=pharmacies" role="menuitem">
          <span class="nav-dd-icon is-emerald" aria-hidden="true">
            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/><rect x="3" y="3" width="18" height="18" rx="5"/></svg>
          </span>
          <span>
            <strong data-i18n="dd_pharma">Pharmacies de garde</strong>
            <small data-i18n="dd_pharma_sub">Officines ouvertes &amp; stock médicaments</small>
          </span>
        </a>
        <a class="nav-dropdown-item<?= $page === 'laboratoires' ? ' is-current' : '' ?>" href="index.php?page=laboratoires" role="menuitem">
          <span class="nav-dd-icon is-teal" aria-hidden="true">
            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 3h6"/><path d="M10 3v6.5L5.2 18a2 2 0 0 0 1.7 3h10.2a2 2 0 0 0 1.7-3L14 9.5V3"/></svg>
          </span>
          <span>
            <strong data-i18n="dd_labo">Laboratoires d’analyses</strong>
            <small data-i18n="dd_labo_sub">Catalogue biologique &amp; comptes rendus</small>
          </span>
        </a>
      </div>
    </div>

    <a class="nav-top-link<?= $page === 'carte' ? ' active' : '' ?>" href="index.php?page=carte" <?= $page === 'carte' ? 'aria-current="page"' : '' ?>>
      <span data-i18n="nav_carte">Carte</span>
    </a>

    <div class="nav-dropdown" data-nav-dropdown>
      <button type="button" class="nav-top-link nav-dropdown-trigger<?= $isBloodActive ? ' active' : '' ?>" aria-expanded="false" aria-haspopup="true">
        <span data-i18n="nav_don_sang">Don de sang</span>
        <svg class="nav-chevron" viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
      </button>
      <div class="nav-dropdown-menu" role="menu">
        <a class="nav-dropdown-item<?= in_array($page, ['collectes', 'collecte'], true) ? ' is-current' : '' ?>" href="index.php?page=collectes" role="menuitem">
          <span class="nav-dd-icon is-rose" aria-hidden="true">
            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2.7s6 6.7 6 11a6 6 0 1 1-12 0c0-4.3 6-11 6-11Z"/></svg>
          </span>
          <span>
            <strong data-i18n="dd_collectes">Collectes</strong>
            <small data-i18n="dd_collectes_sub">Calendrier des campagnes &amp; créneaux</small>
          </span>
        </a>
        <a class="nav-dropdown-item<?= in_array($page, ['sos', 'sos-nouveau'], true) ? ' is-current' : '' ?>" href="index.php?page=sos" role="menuitem">
          <span class="nav-dd-icon is-amber" aria-hidden="true">
            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/><path d="M12 9v4"/><path d="M12 17h.01"/></svg>
          </span>
          <span>
            <strong data-i18n="dd_sos">Urgences SOS</strong>
            <small data-i18n="dd_sos_sub">Appels urgents 2h &amp; compatibilité ABO</small>
          </span>
        </a>
        <a class="nav-dropdown-item<?= $page === 'eligibilite' ? ' is-current' : '' ?>" href="index.php?page=eligibilite" role="menuitem">
          <span class="nav-dd-icon is-sky" aria-hidden="true">
            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
          </span>
          <span>
            <strong data-i18n="dd_elig">Éligibilité</strong>
            <small data-i18n="dd_elig_sub">Auto-évaluation rapide en 30 secondes</small>
          </span>
        </a>
        <?php if ($current && $current['role'] === 'DONNEUR'): ?>
          <div class="nav-dropdown-sep" role="separator"></div>
          <a class="nav-dropdown-item<?= in_array($page, ['mes-participations', 'mes-examens', 'mon-qr'], true) ? ' is-current' : '' ?>" href="index.php?page=mes-participations" role="menuitem">
            <span class="nav-dd-icon is-indigo" aria-hidden="true">
              <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><path d="M14 14h3v3h-3zM19 19h2v2h-2z"/></svg>
            </span>
            <span>
              <strong data-i18n="nav_dons">Mes dons &amp; Carte QR</strong>
              <small>Suivi 12 semaines &amp; résultats</small>
            </span>
          </a>
        <?php endif; ?>
      </div>
    </div>

    <a class="nav-top-link<?= in_array($page, ['annuaire', 'annuaire-detail'], true) ? ' active' : '' ?>" href="index.php?page=annuaire" <?= in_array($page, ['annuaire', 'annuaire-detail'], true) ? 'aria-current="page"' : '' ?>>
      <span data-i18n="nav_annuaire">Annuaire</span>
    </a>
  </nav>

  <div class="header-actions">
    <?php if ($current): ?>
      <?php if ($current['role'] !== 'DONNEUR'): ?>
        <a class="button button-outline button-small" href="index.php?page=<?= e(Utilisateur::homePageForRole((string)$current['role'])) ?>">Mon espace</a>
      <?php endif; ?>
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
