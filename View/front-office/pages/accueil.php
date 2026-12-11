<?php
$hub = $moduleData['hub'] ?? [
    'collectes' => count($items),
    'sos' => 0,
    'etablissements' => 0,
    'praticiens' => 0,
    'pharmacies' => 0,
    'analyses' => 0,
    'vies_sauvees' => 0,
    'sos_preview' => [],
];
?>
<div class="page-wrap home-hub-wrap">
  <?php if (!empty($hub['sos_preview'])): $topSos = $hub['sos_preview'][0]; ?>
  <div class="home-sos-strip" role="alert">
    <span class="home-sos-pulse" aria-hidden="true"></span>
    <div class="home-sos-text">
      <strong>URGENCE SOS · Groupe <?= e($topSos['groupe_receveur']) ?> recherché à <?= e($topSos['ville']) ?></strong>
      <span><?= e($topSos['lieu']) ?> · <?= (int)$hub['sos'] ?> alerte(s) active(s)</span>
    </div>
    <div class="home-sos-actions">
      <a class="button button-primary button-small" href="index.php?page=carte&focus=sos-<?= (int)$topSos['id'] ?>">🧭 Y aller</a>
      <a class="button button-quiet button-small" href="index.php?page=sos">Voir les SOS →</a>
    </div>
  </div>
  <?php endif; ?>

  <!-- HERO MULTI-MODULES INTERACTIF -->
  <section class="home-hero-hub" data-tour-step="1" data-tour-title="Portail Santé Unifié BloodLink" data-tour-desc="Un seul portail regroupe 5 modules de santé tunisiens : Don de sang & SOS, Annuaire médical, Rendez-vous, Pharmacies de garde et Laboratoires.">
    <div class="home-hero-copy">
      <span class="clinical-eyebrow"><span class="clinical-pulse-dot" aria-hidden="true"></span><span data-i18n="hero_badge">PORTAIL SANTÉ UNIFIÉ · 5 MODULES · TUNISIE</span></span>
      <h1 data-i18n="hero_title">Don de sang, urgences SOS et tous vos services de santé au même endroit.</h1>
      <p class="home-hero-lead" data-i18n="hero_sub">Réservez un don de sang, localisez une pharmacie de garde sur la carte GPS guidée, prenez rendez-vous avec un praticien ou commandez une analyse médicale — en ligne ou hors-ligne.</p>

      <div class="home-hero-search-bar">
        <button type="button" class="home-spotlight-trigger" data-open-cmdk>
          <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
          <span data-i18n="hero_search">Rechercher une collecte, une pharmacie, un médecin, un labo…</span>
          <kbd>Ctrl K</kbd>
        </button>
      </div>

      <div class="home-hero-ctas">
        <a class="button button-primary" href="index.php?page=collectes" data-i18n="cta_donate">Donner mon sang →</a>
        <a class="button button-outline" href="index.php?page=carte" data-i18n="cta_map">Carte GPS & Boussole</a>
        <a class="button button-quiet" href="index.php?page=eligibilite" data-i18n="cta_rapidpass">⚡ Quiz RapidPass (30s)</a>
        <button type="button" class="button button-quiet" data-start-tour data-i18n="cta_tour">✨ Visite guidée</button>
      </div>
    </div>

    <div class="home-hero-metrics">
      <div class="home-kpi-tile is-crimson">
        <strong><?= (int)$hub['vies_sauvees'] ?>+</strong>
        <span data-i18n="kpi_lives">Vies potentiellement sauvées</span>
      </div>
      <div class="home-kpi-tile">
        <strong><?= (int)$hub['collectes'] ?></strong>
        <span data-i18n="kpi_collectes">Collectes ouvertes</span>
      </div>
      <div class="home-kpi-tile">
        <strong><?= (int)$hub['etablissements'] ?></strong>
        <span data-i18n="kpi_etabs">Établissements santé</span>
      </div>
      <div class="home-kpi-tile">
        <strong><?= (int)$hub['praticiens'] ?></strong>
        <span data-i18n="kpi_prats">Praticiens partenaires</span>
      </div>
    </div>
  </section>

  <!-- GRILLE INTERACTIVE DES 5 MODULES + NAVIGATION GPS -->
  <section class="home-modules-section" data-tour-step="2" data-tour-title="Nos 5 Modules + Carte GPS" data-tour-desc="Explorez directement chaque service : Collectes & SOS sang, Annuaire, Rendez-vous, Pharmacies, Laboratoires et Guidage Boussole.">
    <div class="section-head-row">
      <div>
        <span class="eyebrow" data-i18n="mod_eyebrow">ÉCOSYSTÈME COMPLET</span>
        <h2 data-i18n="mod_title">Tout ce que vous pouvez faire sur BloodLink</h2>
      </div>
      <a class="text-link" href="index.php?page=classement">🏆 Voir le classement solidaire →</a>
    </div>

    <div class="home-modules-grid">
      <a class="module-bento-card mod-blood" href="index.php?page=collectes">
        <span class="module-svg-badge" aria-hidden="true">
          <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2.7s6.5 7 6.5 11.3a6.5 6.5 0 1 1-13 0C5.5 9.7 12 2.7 12 2.7Z"/></svg>
        </span>
        <div class="module-bento-body">
          <span class="module-count-pill"><?= (int)$hub['collectes'] ?> collecte(s) · <?= (int)$hub['sos'] ?> SOS</span>
          <h3 data-i18n="mod_blood">Don de Sang & Urgences SOS</h3>
          <p>Réservez un créneau, obtenez votre Carte QR RapidPass, suivez le parcours de votre don et répondez aux alertes SOS compatibles.</p>
        </div>
        <span class="module-bento-arrow">Ouvrir →</span>
      </a>

      <a class="module-bento-card mod-annuaire" href="index.php?page=annuaire">
        <span class="module-svg-badge" aria-hidden="true">
          <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21h18"/><path d="M5 21V7l7-4 7 4v14"/><path d="M9 10h6M12 7v6"/></svg>
        </span>
        <div class="module-bento-body">
          <span class="module-count-pill"><?= (int)$hub['etablissements'] ?> établissement(s)</span>
          <h3 data-i18n="mod_annuaire">Annuaire Médical</h3>
          <p>Explorez les hôpitaux, cliniques, services d’urgences et centres de transfusion partenaires partout en Tunisie.</p>
        </div>
        <span class="module-bento-arrow">Explorer →</span>
      </a>

      <a class="module-bento-card mod-rdv" href="index.php?page=rendez-vous">
        <span class="module-svg-badge" aria-hidden="true">
          <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/><path d="m9 16 2 2 4-4"/></svg>
        </span>
        <div class="module-bento-body">
          <span class="module-count-pill"><?= (int)$hub['praticiens'] ?> praticien(s)</span>
          <h3 data-i18n="mod_rdv">Praticiens & Rendez-vous</h3>
          <p>Filtrez par spécialité médicale et réservez une consultation en ligne avec suivi de statut en temps réel.</p>
        </div>
        <span class="module-bento-arrow">Prendre RDV →</span>
      </a>

      <a class="module-bento-card mod-pharma" href="index.php?page=pharmacies">
        <span class="module-svg-badge" aria-hidden="true">
          <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/><rect x="3" y="3" width="18" height="18" rx="5"/></svg>
        </span>
        <div class="module-bento-body">
          <span class="module-count-pill"><?= (int)$hub['pharmacies'] ?> pharmacie(s)</span>
          <h3 data-i18n="mod_pharma">Pharmacies & Gardes</h3>
          <p>Vérifiez les pharmacies de garde ouvertes et la disponibilité instantanée de vos médicaments.</p>
        </div>
        <span class="module-bento-arrow">Consulter →</span>
      </a>

      <a class="module-bento-card mod-labo" href="index.php?page=laboratoires">
        <span class="module-svg-badge" aria-hidden="true">
          <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 3h6"/><path d="M10 3v6.5L5.2 18a2 2 0 0 0 1.7 3h10.2a2 2 0 0 0 1.7-3L14 9.5V3"/></svg>
        </span>
        <div class="module-bento-body">
          <span class="module-count-pill"><?= (int)$hub['analyses'] ?> analyse(s)</span>
          <h3 data-i18n="mod_labo">Laboratoires & Analyses</h3>
          <p>Parcourez le catalogue biologique, demandez un prélèvement au labo ou à domicile et récupérez vos comptes rendus.</p>
        </div>
        <span class="module-bento-arrow">Catalogue →</span>
      </a>

      <a class="module-bento-card mod-map" href="index.php?page=carte">
        <span class="module-svg-badge" aria-hidden="true">
          <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="3 6 9 3 15 6 21 3 21 18 15 21 9 18 3 21"/><line x1="9" y1="3" x2="9" y2="18"/><line x1="15" y1="6" x2="15" y2="21"/></svg>
        </span>
        <div class="module-bento-body">
          <span class="module-count-pill">GPS · OSRM · Boussole Live</span>
          <h3 data-i18n="mod_map">Carte Interactive & Guidage</h3>
          <p>Itinéraires à pied ou en voiture + flèche boussole dynamique utilisant le gyroscope de votre téléphone.</p>
        </div>
        <span class="module-bento-arrow">Naviguer →</span>
      </a>
    </div>
  </section>

  <!-- PROCHAINES COLLECTES EN VEDETTE -->
  <?php if (!empty($items)): ?>
  <section class="home-collectes-section">
    <div class="section-head-row">
      <div>
        <span class="eyebrow">COLLECTES À LA UNE</span>
        <h2>Prochaines collectes de sang ouvertes</h2>
      </div>
      <a class="text-link" href="index.php?page=collectes">Toutes les collectes →</a>
    </div>
    <div class="home-collectes-grid">
      <?php foreach (array_slice($items, 0, 3) as $c): ?>
      <article class="panel home-col-card">
        <span class="pill"><?= e($c['ville']) ?></span>
        <h3><a href="index.php?page=collecte&id=<?= (int)$c['id'] ?>"><?= e($c['titre']) ?></a></h3>
        <p class="muted"><?= e($c['adresse']) ?> · Du <?= e(date('d/m/Y', strtotime($c['debut']))) ?> au <?= e(date('d/m/Y', strtotime($c['fin']))) ?></p>
        <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:auto">
          <a class="button button-primary button-small" href="index.php?page=collecte&id=<?= (int)$c['id'] ?>">Réserver →</a>
          <a class="button button-outline button-small" href="index.php?page=carte&focus=collecte-<?= (int)$c['id'] ?>">🧭 Itinéraire</a>
        </div>
      </article>
      <?php endforeach; ?>
    </div>
  </section>
  <?php endif; ?>
</div>
