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
<div class="page-wrap home-clean-wrap">
  <?php if (!empty($hub['sos_preview'])): $topSos = $hub['sos_preview'][0]; ?>
  <div class="home-sos-bar" role="alert">
    <span class="home-sos-dot" aria-hidden="true"></span>
    <p class="home-sos-line">
      <strong>Urgence SOS · Groupe <?= e($topSos['groupe_receveur']) ?></strong>
      <span><?= e($topSos['lieu']) ?> (<?= e($topSos['ville']) ?>)<?php if ((int)$hub['sos'] > 1): ?> · +<?= (int)$hub['sos'] - 1 ?> autre(s)<?php endif; ?></span>
    </p>
    <div class="home-sos-links">
      <a class="button button-primary button-small" href="index.php?page=sos">Répondre à l’appel</a>
      <a class="button button-quiet button-small" href="index.php?page=carte&focus=sos-<?= (int)$topSos['id'] ?>">Itinéraire</a>
    </div>
  </div>
  <?php endif; ?>

  <section class="home-clean-hero">
    <h1 data-i18n="hero_title">Donnez votre sang et accédez à vos soins en Tunisie.</h1>
    <p class="home-clean-sub" data-i18n="hero_sub">Réservez un créneau de don, répondez aux urgences SOS, consultez un médecin, une pharmacie de garde ou un laboratoire.</p>

    <div class="home-search-wrap" data-home-search>
      <form class="home-search-box" action="index.php" method="get" role="search" id="home-search-form">
        <input type="hidden" name="page" value="annuaire">
        <svg class="home-search-icon" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
        <input type="search"
               id="home-live-search"
               name="q"
               autocomplete="off"
               data-i18n-placeholder="hero_search"
               placeholder="Rechercher une collecte, une ville, un médecin, une pharmacie ou une analyse…"
               aria-label="Rechercher sur BloodLink">
        <button type="submit" class="button button-primary button-small" data-i18n="search_btn">Rechercher</button>
      </form>
      <div class="home-search-dropdown" id="home-search-results" hidden role="listbox" aria-label="Résultats instantanés"></div>
    </div>

    <div class="home-clean-actions">
      <a class="button button-primary" href="index.php?page=collectes" data-i18n="cta_donate">Trouver une collecte</a>
      <a class="button button-outline" href="index.php?page=sos">
        <span data-i18n="cta_sos">Urgences SOS</span>
        <?php if ((int)$hub['sos'] > 0): ?><span class="home-count-badge"><?= (int)$hub['sos'] ?></span><?php endif; ?>
      </a>
      <a class="home-inline-action" href="index.php?page=eligibilite" data-i18n="cta_rapidpass">Vérifier mon éligibilité en 30 s →</a>
    </div>
  </section>

  <nav class="home-service-strip" aria-label="Accès rapide aux services">
    <a class="home-service-item" href="index.php?page=collectes">
      <span class="home-service-icon is-rose" aria-hidden="true">
        <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2.7s6 6.7 6 11a6 6 0 1 1-12 0c0-4.3 6-11 6-11Z"/></svg>
      </span>
      <strong data-i18n="srv_collectes">Collectes</strong>
      <small><?= (int)$hub['collectes'] ?> ouverte(s)</small>
    </a>

    <a class="home-service-item" href="index.php?page=carte">
      <span class="home-service-icon is-amber" aria-hidden="true">
        <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="3 6 9 3 15 6 21 3 21 18 15 21 9 18 3 21"/><line x1="9" y1="3" x2="9" y2="18"/><line x1="15" y1="6" x2="15" y2="21"/></svg>
      </span>
      <strong data-i18n="srv_map">Carte & Itinéraires</strong>
      <small>Tous les centres</small>
    </a>

    <a class="home-service-item" href="index.php?page=annuaire">
      <span class="home-service-icon is-sky" aria-hidden="true">
        <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21h18"/><path d="M5 21V7l7-4 7 4v14"/><path d="M9 10h6M12 7v6"/></svg>
      </span>
      <strong data-i18n="srv_annuaire">Hôpitaux</strong>
      <small><?= (int)$hub['etablissements'] ?> établissements</small>
    </a>

    <a class="home-service-item" href="index.php?page=rendez-vous">
      <span class="home-service-icon is-indigo" aria-hidden="true">
        <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
      </span>
      <strong data-i18n="srv_rdv">Médecins</strong>
      <small><?= (int)$hub['praticiens'] ?> praticiens</small>
    </a>

    <a class="home-service-item" href="index.php?page=pharmacies">
      <span class="home-service-icon is-emerald" aria-hidden="true">
        <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/><rect x="3" y="3" width="18" height="18" rx="5"/></svg>
      </span>
      <strong data-i18n="srv_pharma">Pharmacies</strong>
      <small>Gardes & stock</small>
    </a>

    <a class="home-service-item" href="index.php?page=laboratoires">
      <span class="home-service-icon is-teal" aria-hidden="true">
        <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 3h6"/><path d="M10 3v6.5L5.2 18a2 2 0 0 0 1.7 3h10.2a2 2 0 0 0 1.7-3L14 9.5V3"/></svg>
      </span>
      <strong data-i18n="srv_labo">Laboratoires</strong>
      <small><?= (int)$hub['analyses'] ?> analyses</small>
    </a>
  </nav>

  <section class="home-drives-section">
    <div class="home-drives-head">
      <h2 data-i18n="drives_title">Prochaines collectes de sang</h2>
      <div class="home-drives-links">
        <a class="text-link" href="index.php?page=classement" data-i18n="drives_rank">Classement solidaire</a>
        <span class="muted" aria-hidden="true">·</span>
        <a class="text-link" href="index.php?page=collectes" data-i18n="drives_all">Voir toutes les collectes →</a>
      </div>
    </div>

    <?php if (!empty($items)): ?>
      <div class="home-drives-list">
        <?php foreach (array_slice($items, 0, 3) as $c):
          $ts = strtotime((string)$c['debut']);
          $dayNum = date('d', $ts);
          $monthsFr = [1 => 'JAN', 'FÉV', 'MAR', 'AVR', 'MAI', 'JUIN', 'JUIL', 'AOÛ', 'SEP', 'OCT', 'NOV', 'DÉC'];
          $monthLbl = $monthsFr[(int)date('n', $ts)] ?? date('M', $ts);
          $dStart = date('d/m/Y', $ts);
          $dEnd = date('d/m/Y', strtotime((string)$c['fin']));
        ?>
        <article class="home-drive-row">
          <div class="home-drive-date" aria-hidden="true">
            <strong><?= e($dayNum) ?></strong>
            <span><?= e($monthLbl) ?></span>
          </div>
          <div class="home-drive-info">
            <h3><a href="index.php?page=collecte&id=<?= (int)$c['id'] ?>"><?= e($c['titre']) ?></a></h3>
            <p><?= e($c['ville']) ?> — <?= e($c['adresse']) ?> · <?= $dStart === $dEnd ? 'Le ' . e($dStart) : 'Du ' . e($dStart) . ' au ' . e($dEnd) ?></p>
          </div>
          <div class="home-drive-actions">
            <a class="button button-quiet button-small" href="index.php?page=carte&focus=collecte-<?= (int)$c['id'] ?>">Itinéraire</a>
            <a class="button button-primary button-small" href="index.php?page=collecte&id=<?= (int)$c['id'] ?>">Réserver</a>
          </div>
        </article>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <p class="muted">Aucune collecte ouverte actuellement. Consultez la carte des centres ou les alertes SOS.</p>
    <?php endif; ?>
  </section>
</div>
