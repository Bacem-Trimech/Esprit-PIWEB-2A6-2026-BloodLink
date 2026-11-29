<?php if ($page==='accueil'): ?>
<section class="clinical-home-hero">
  <div class="clinical-hero-ambient" data-parallax="0.08" aria-hidden="true"></div>
  <svg class="hero-geo-svg" viewBox="0 0 1440 620" fill="none" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
    <defs>
      <linearGradient id="ecgGrad" x1="0" y1="0" x2="1" y2="0">
        <stop offset="0%" stop-color="#38bdf8" stop-opacity="0"/>
        <stop offset="35%" stop-color="#38bdf8" stop-opacity="0.75"/>
        <stop offset="65%" stop-color="#fb7185" stop-opacity="0.9"/>
        <stop offset="100%" stop-color="#a78bfa" stop-opacity="0"/>
      </linearGradient>
    </defs>
    <circle cx="1220" cy="120" r="240" stroke="rgba(125,211,252,0.16)" stroke-width="1.2"/>
    <circle cx="1220" cy="120" r="340" stroke="rgba(251,113,133,0.12)" stroke-width="1" stroke-dasharray="6 10"/>
    <circle cx="160" cy="520" r="220" stroke="rgba(99,102,241,0.16)" stroke-width="1.2"/>
    <path class="hero-ecg-path" d="M0 440 L310 440 L345 440 L368 380 L392 492 L416 335 L442 468 L466 440 L840 440 L875 440 L896 396 L916 480 L940 355 L964 462 L986 440 L1440 440" stroke="url(#ecgGrad)" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
  </svg>
  <div class="clinical-hero-layout">
    <div class="clinical-hero-copy" data-reveal>
      <span class="clinical-eyebrow clinical-eyebrow-dark"><span class="clinical-pulse-dot" aria-hidden="true"></span>Portail Santé BloodLink · Réseau Tunisie</span>
      <h1>Un don de sang.<br><span class="clinical-gradient-text">Des vies sauvées.</span></h1>
      <p><?= e($settings['message_accueil'] ?? 'Réservez votre créneau de don, répondez aux alertes SOS et accédez à l’annuaire médical, vos rendez-vous, pharmacies de garde et laboratoires d’analyses.') ?></p>
      <div class="clinical-hero-cta-row">
        <a class="button button-primary" href="index.php?page=collectes">Trouver une collecte <span class="clinical-arrow" aria-hidden="true">→</span></a>
        <a class="button button-glass-dark" href="index.php?page=sos">Alertes SOS sang</a>
      </div>
      <div class="clinical-trust-strip" aria-label="Services garantis">
        <span class="clinical-trust-item">
          <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m20 6-11 11-5-5"/></svg>
          Réservation horaire 24h
        </span>
        <span class="clinical-trust-item">
          <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m20 6-11 11-5-5"/></svg>
          Carte QR & suivi 12 semaines
        </span>
        <span class="clinical-trust-item">
          <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m20 6-11 11-5-5"/></svg>
          5 modules santé reliés
        </span>
      </div>
    </div>

    <div class="clinical-hero-media" data-reveal style="--reveal-delay:110ms">
      <div class="clinical-hero-photo-frame">
        <img class="clinical-hero-photo" src="View/assets/img/lab-reception.webp" alt="Accueil médical et prélèvement au centre de santé BloodLink">
        <span class="clinical-media-chip-top"><span class="clinical-pulse-dot" aria-hidden="true"></span>Réseau actif 24h/24</span>
      </div>
      <div class="clinical-media-badge">
        <span class="clinical-media-badge-icon" aria-hidden="true">
          <svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><path d="M12 20.6c-2.2-2.2-9-7.1-9-12.2C3 4.8 7.5 2.7 12 6.8c4.5-4.1 9-2 9 1.6 0 5.1-6.8 10-9 12.2Z"/></svg>
        </span>
        <div>
          <strong><?= count($items) ?> collecte(s) active(s)</strong>
          <span>Accueil sur place & créneaux 24h</span>
        </div>
      </div>
    </div>

    <form class="clinical-search clinical-search-inline" method="get" action="index.php" data-reveal style="--reveal-delay:180ms">
      <input type="hidden" name="page" value="annuaire">
      <div class="clinical-control">
        <label for="home-q">
          <svg class="clinical-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
          Établissement ou service
        </label>
        <input id="home-q" type="search" name="q" placeholder="Hôpital, clinique, pharmacie, laboratoire…">
      </div>
      <div class="clinical-control">
        <label for="home-type">
          <svg class="clinical-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 21h18"/><path d="M5 21V7l8-4v18"/><path d="M19 21V11l-6-4"/></svg>
          Catégorie
        </label>
        <select id="home-type" name="type">
          <option value="">Tous les établissements</option>
          <?php foreach (EtablissementSante::TYPES as $tKey => $tLabel): ?>
            <option value="<?= e($tKey) ?>"><?= e($tLabel) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="clinical-control">
        <label for="home-ville">
          <svg class="clinical-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s7-6.2 7-12a7 7 0 1 0-14 0c0 5.8 7 12 7 12Z"/><circle cx="12" cy="10" r="2.5"/></svg>
          Ville
        </label>
        <input id="home-ville" type="search" name="ville" placeholder="Tunis, Ariana, Sousse…">
      </div>
      <button class="button button-primary" type="submit">Rechercher <span class="clinical-arrow" aria-hidden="true">→</span></button>
    </form>
  </div>
</section>

<section class="clinical-stats-ribbon" aria-label="Repères médicaux BloodLink">
  <div class="clinical-band-inner clinical-stats-grid">
    <div class="clinical-stat-pill" data-reveal>
      <span class="clinical-stat-ico ico-crimson" aria-hidden="true">
        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2.7s6 6.7 6 11a6 6 0 1 1-12 0c0-4.3 6-11 6-11Z"/></svg>
      </span>
      <div>
        <strong>450 ml / poche</strong>
        <span>1 don peut sauver jusqu’à 3 vies</span>
      </div>
    </div>
    <div class="clinical-stat-pill" data-reveal>
      <span class="clinical-stat-ico ico-cyan" aria-hidden="true">
        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
      </span>
      <div>
        <strong>Horloge 24h</strong>
        <span>Créneaux précis sans attente</span>
      </div>
    </div>
    <div class="clinical-stat-pill" data-reveal>
      <span class="clinical-stat-ico ico-indigo" aria-hidden="true">
        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z"/></svg>
      </span>
      <div>
        <strong>Suivi 12 semaines</strong>
        <span>Dépistage & éligibilité automatiques</span>
      </div>
    </div>
    <div class="clinical-stat-pill" data-reveal>
      <span class="clinical-stat-ico ico-emerald" aria-hidden="true">
        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21h18"/><path d="M5 21V7l8-4v18"/><path d="M19 21V11l-6-4"/></svg>
      </span>
      <div>
        <strong>5 pôles connectés</strong>
        <span>Dons, SOS, Annuaire, RDV, Labo</span>
      </div>
    </div>
  </div>
</section>

<div class="clinical-surface-band">
  <section class="clinical-band-inner">
    <div class="clinical-section-heading" data-reveal>
      <div>
        <span class="clinical-section-kicker">Campagnes BloodLink</span>
        <h2>Collectes en cours et à venir</h2>
      </div>
      <a class="button button-outline button-small" href="index.php?page=collectes">Filtrer toutes les collectes <span class="clinical-arrow" aria-hidden="true">→</span></a>
    </div>
    <?php $homeCollectes = array_slice($items, 0, 3); $isSingleHome = (count($homeCollectes) === 1); ?>
    <div class="collectes-showcase-grid <?= $isSingleHome ? 'has-featured-duo' : '' ?>">
      <?php foreach ($homeCollectes as $c):
        $aDonneIci = !empty($eligibilite['collectes_donnees'][(int)$c['id']]);
        $imgSrc = !empty($c['image_url']) ? (string)$c['image_url'] : 'View/assets/img/collecte-centre.svg';
        $nbCreneaux = (int)($c['nb_creneaux'] ?? 0);
        $placesLibres = (int)($c['places_libres'] ?? 0);
        $dStart = date('Y-m-d', strtotime($c['debut']));
        $dEnd = date('Y-m-d', strtotime($c['fin']));
        $enCours = strtotime($c['debut']) <= time() && strtotime($c['fin']) >= time();
      ?>
      <article class="collecte-showcase-card" data-reveal>
        <a class="collecte-media-link" href="index.php?page=collecte&id=<?= (int)$c['id'] ?>">
          <img class="collecte-cover-img" src="<?= e($imgSrc) ?>" alt="<?= e($c['titre']) ?>">
          <div class="collecte-media-overlay">
            <div class="collecte-overlay-top">
              <span class="collecte-city-pill">📍 <?= e($c['ville']) ?></span>
              <?php if ($aDonneIci): ?>
                <span class="badge-inline badge-ok">✓ Vous avez donné ici</span>
              <?php elseif ($enCours): ?>
                <span class="collecte-status-pill">● En cours</span>
              <?php else: ?>
                <span class="collecte-status-pill">📅 Programmée</span>
              <?php endif; ?>
            </div>
            <div class="collecte-date-chip">
              <?php if ($dStart !== $dEnd): ?>
                📅 Du <?= e(date('d/m/Y', strtotime($c['debut']))) ?> au <?= e(date('d/m/Y', strtotime($c['fin']))) ?> · <?= e(date('H:i', strtotime($c['debut']))) ?>–<?= e(date('H:i', strtotime($c['fin']))) ?>
              <?php else: ?>
                📅 <?= e(date('d/m/Y', strtotime($c['debut']))) ?> · <?= e(date('H:i', strtotime($c['debut']))) ?> – <?= e(date('H:i', strtotime($c['fin']))) ?> (24h)
              <?php endif; ?>
            </div>
          </div>
        </a>
        <div class="collecte-showcase-body">
          <span class="collecte-org-tag"><?= e($c['nom_organisation'] ?: 'Centre BloodLink') ?></span>
          <h3><a href="index.php?page=collecte&id=<?= (int)$c['id'] ?>"><?= e($c['titre']) ?></a></h3>
          <p class="collecte-address-line"><?= e($c['adresse']) ?>, <?= e($c['ville']) ?></p>
          <div class="collecte-showcase-footer">
            <div class="collecte-slots-meta">
              <?php if ($nbCreneaux > 0): ?>
                <strong><?= $placesLibres ?> place(s) libre(s)</strong>
                <small><?= $nbCreneaux ?> créneau(x) horaire(s)</small>
              <?php else: ?>
                <strong>Accueil sur place</strong>
                <small>Horaires 24h : <?= e(date('H:i', strtotime($c['debut']))) ?> – <?= e(date('H:i', strtotime($c['fin']))) ?></small>
              <?php endif; ?>
            </div>
            <a class="button button-primary button-small" href="index.php?page=collecte&id=<?= (int)$c['id'] ?>">Voir & Réserver →</a>
          </div>
        </div>
      </article>
      <?php endforeach; ?>
      <?php if ($isSingleHome): ?>
      <aside class="donor-prep-bento" data-reveal>
        <div>
          <span class="clinical-eyebrow clinical-eyebrow-dark" style="margin-bottom:10px"><span class="clinical-pulse-dot" aria-hidden="true"></span>Guide rapide donneur</span>
          <h3>Prêt(e) pour votre prochain don ?</h3>
          <p>En 30 minutes, un prélèvement de 450 ml aide jusqu’à trois patients hospitalisés.</p>
        </div>
        <ul class="donor-prep-list">
          <li><span class="donor-prep-dot" aria-hidden="true"></span>Avoir au moins 18 ans et peser 50 kg minimum</li>
          <li><span class="donor-prep-dot" aria-hidden="true"></span>Bien s’hydrater et prendre un repas léger avant la venue</li>
          <li><span class="donor-prep-dot" aria-hidden="true"></span>Présenter votre carte QR BloodLink sur place</li>
        </ul>
        <div style="display:flex;gap:10px;flex-wrap:wrap">
          <a class="button button-glass-dark button-small" href="index.php?page=inscription">Créer mon espace donneur →</a>
        </div>
      </aside>
      <?php endif; ?>
    </div>

    <div class="clinical-modules-band" data-reveal>
      <div class="clinical-section-heading">
        <div>
          <span class="clinical-section-kicker">Écosystème Santé Intégré</span>
          <h2>Tous vos services en un seul portail</h2>
        </div>
      </div>
      <div class="bento-ecosystem-grid">
        <a class="bento-card bento-span-5 bento-sos" href="index.php?page=sos">
          <div class="bento-top-row">
            <span class="bento-icon-badge" aria-hidden="true">
              <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/><path d="M12 9v4"/><path d="M12 17h.01"/></svg>
            </span>
            <span class="bento-tag">Urgence · 2 heures</span>
          </div>
          <div>
            <h3>Alertes SOS Sang</h3>
            <p>Diffusez ou répondez à un appel transfusionnel géolocalisé avec calcul automatique des groupes sanguins compatibles.</p>
          </div>
          <span class="bento-cta">Consulter les urgences <span aria-hidden="true">→</span></span>
        </a>

        <a class="bento-card bento-span-7 bento-annuaire" href="index.php?page=annuaire">
          <div class="bento-top-row">
            <span class="bento-icon-badge" aria-hidden="true">
              <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21h18"/><path d="M5 21V7l8-4v18"/><path d="M19 21V11l-6-4"/><path d="M9 9h.01M9 13h.01M9 17h.01"/></svg>
            </span>
            <span class="bento-tag">Hôpitaux · Cliniques · Services 24/7</span>
          </div>
          <div>
            <h3>Annuaire Médical & Établissements reliés</h3>
            <p>Explorez les hôpitaux, cliniques, services d’urgences, pharmacies et laboratoires partenaires avec leurs praticiens, stocks et analyses en temps réel.</p>
          </div>
          <span class="bento-cta">Explorer l’annuaire <span aria-hidden="true">→</span></span>
        </a>

        <a class="bento-card bento-span-4 bento-rdv" href="index.php?page=rendez-vous">
          <div class="bento-top-row">
            <span class="bento-icon-badge" aria-hidden="true">
              <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
            </span>
            <span class="bento-tag">Horloge 24h</span>
          </div>
          <div>
            <h3>Rendez-vous Médicaux</h3>
            <p>Sélectionnez un spécialiste par établissement et réservez un créneau en ligne.</p>
          </div>
          <span class="bento-cta">Prendre rendez-vous <span aria-hidden="true">→</span></span>
        </a>

        <a class="bento-card bento-span-4 bento-pharmacies" href="index.php?page=pharmacies">
          <div class="bento-top-row">
            <span class="bento-icon-badge" aria-hidden="true">
              <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
            </span>
            <span class="bento-tag">De garde aujourd’hui</span>
          </div>
          <div>
            <h3>Pharmacies & Stocks</h3>
            <p>Localisez les officines de garde et vérifiez la disponibilité par médicament ou DCI.</p>
          </div>
          <span class="bento-cta">Vérifier les stocks <span aria-hidden="true">→</span></span>
        </a>

        <a class="bento-card bento-span-4 bento-labo" href="index.php?page=laboratoires">
          <div class="bento-top-row">
            <span class="bento-icon-badge" aria-hidden="true">
              <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 3h6"/><path d="M10 3v6.5L5.2 18a2 2 0 0 0 1.7 3h10.2a2 2 0 0 0 1.7-3L14 9.5V3"/></svg>
            </span>
            <span class="bento-tag">Labo & Domicile</span>
          </div>
          <div>
            <h3>Laboratoires d’Analyses</h3>
            <p>Catalogue biologique, prélèvements à domicile et comptes rendus confidentiels.</p>
          </div>
          <span class="bento-cta">Voir les analyses <span aria-hidden="true">→</span></span>
        </a>
      </div>
    </div>
  </section>
</div>

<?php elseif ($page==='collectes'): ?>
<div class="page-wrap">
  <div class="page-intro banner-collectes">
    <div>
      <span class="eyebrow">CALENDRIER DES CAMPAGNES DE DON (HORLOGE 24H)</span>
      <h1>Collectes de sang en cours et à venir</h1>
      <p>Filtrez les collectes longue durée ou programmées dans le futur selon vos dates et votre tranche horaire (ex. entre 10:00 et 12:00).</p>
    </div>
    <div class="banner-stat-cluster">
      <div class="banner-metric-pill">
        <strong data-count><?= count($items) ?></strong>
        <span>Collecte(s) ouverte(s)</span>
      </div>
      <div class="banner-metric-pill">
        <strong>24h</strong>
        <span>Réservation en ligne</span>
      </div>
    </div>
  </div>
  <?php if (!empty($eligibilite['en_delai_12_semaines'])): ?>
  <div class="cooldown-banner">
    <div>
      <span class="eyebrow">DÉLAI DE RÉCUPÉRATION DE 12 SEMAINES</span>
      <h3>Votre dernier don date du <?= e(date('d/m/Y', strtotime((string)$eligibilite['dernier_don_le']))) ?> (<?= e((string)$eligibilite['dernier_don_titre']) ?>)</h3>
      <p>Par sécurité médicale, vous ne pouvez pas réserver une collecte ayant lieu avant le <strong><?= e(date('d/m/Y', strtotime((string)$eligibilite['prochain_don_le']))) ?></strong>.</p>
    </div>
    <div class="cooldown-timer-box">
      <small>Temps restant avant prochain don</small>
      <strong class="cooldown-timer" data-cooldown-until="<?= e((string)$eligibilite['prochain_don_iso']) ?>"><?= (int)$eligibilite['jours_restants'] ?> jour(s)</strong>
    </div>
  </div>
  <?php endif; ?>

  <!-- Barre de filtrage par Dates (Du / Au) et Horaires 24h (ex. entre 10:00 et 12:00) -->
  <section class="filter-bar-panel" data-collecte-filter-root="#public-collectes-grid [data-filter-item]">
    <div class="filter-bar-grid">
      <div class="field">
        <label for="pub-f-q">Ville, centre ou titre</label>
        <input id="pub-f-q" type="search" data-filter-query placeholder="Ex. Tunis, Ariana, Centre Démo…">
      </div>
      <div class="field">
        <label for="pub-f-d1">Date : Du</label>
        <input id="pub-f-d1" type="date" data-filter-date-from>
      </div>
      <div class="field">
        <label for="pub-f-d2">Au (inclus)</label>
        <input id="pub-f-d2" type="date" data-filter-date-to>
      </div>
      <div class="field">
        <label for="pub-f-t1">Horaire souhaité (24h) : De</label>
        <select id="pub-f-t1" data-filter-time-from>
          <option value="">Toute heure</option>
          <?php for ($h = 6; $h <= 22; $h++): $hm = sprintf('%02d:00', $h); ?>
            <option value="<?= $hm ?>"><?= $hm ?></option>
          <?php endfor; ?>
        </select>
      </div>
      <div class="field">
        <label for="pub-f-t2">À (format 24h)</label>
        <select id="pub-f-t2" data-filter-time-to>
          <option value="">Toute heure</option>
          <?php for ($h = 7; $h <= 23; $h++): $hm = sprintf('%02d:00', $h); ?>
            <option value="<?= $hm ?>"><?= $hm ?></option>
          <?php endfor; ?>
        </select>
      </div>
      <div class="filter-bar-actions">
        <button type="button" class="button button-quiet button-small" data-filter-reset>Réinitialiser</button>
        <span class="filter-count-pill" data-filter-count><?= count($items) ?> collecte(s)</span>
      </div>
    </div>
  </section>

  <?php $isSingleCol = (count($items) === 1); ?>
  <div class="collectes-showcase-grid <?= $isSingleCol ? 'has-featured-duo' : '' ?>" id="public-collectes-grid">
    <?php foreach ($items as $c):
      $aDonneIci = !empty($eligibilite['collectes_donnees'][(int)$c['id']]);
      $imgSrc = !empty($c['image_url']) ? (string)$c['image_url'] : 'View/assets/img/collecte-centre.svg';
      $nbCreneaux = (int)($c['nb_creneaux'] ?? 0);
      $placesLibres = (int)($c['places_libres'] ?? 0);
      $dStart = date('Y-m-d', strtotime($c['debut']));
      $dEnd = date('Y-m-d', strtotime($c['fin']));
      $tStart = date('H:i', strtotime($c['debut']));
      $tEnd = date('H:i', strtotime($c['fin']));
      $enCours = strtotime($c['debut']) <= time() && strtotime($c['fin']) >= time();
      $multiDay = ($dStart !== $dEnd);
    ?>
    <article class="collecte-showcase-card"
             data-filter-item
             data-start-date="<?= e($dStart) ?>"
             data-end-date="<?= e($dEnd) ?>"
             data-start-time="<?= e($tStart) ?>"
             data-end-time="<?= e($tEnd) ?>"
             data-slot-times="<?= e((string)($c['horaires_resume'] ?? '')) ?>">
      <a class="collecte-media-link" href="index.php?page=collecte&id=<?= (int)$c['id'] ?>">
        <img class="collecte-cover-img" src="<?= e($imgSrc) ?>" alt="<?= e($c['titre']) ?>">
        <div class="collecte-media-overlay">
          <div class="collecte-overlay-top">
            <span class="collecte-city-pill">📍 <?= e($c['ville']) ?></span>
            <?php if ($aDonneIci): ?>
              <span class="badge-inline badge-ok">✓ Vous avez donné ici</span>
            <?php elseif ($enCours): ?>
              <span class="collecte-status-pill">● En cours<?= $multiDay ? ' (Longue durée)' : '' ?></span>
            <?php else: ?>
              <span class="collecte-status-pill">📅 Programmée<?= $multiDay ? ' (Plusieurs jours)' : '' ?></span>
            <?php endif; ?>
          </div>
          <div class="collecte-date-chip">
            <?php if ($multiDay): ?>
              📅 Du <?= e(date('d/m/Y', strtotime($c['debut']))) ?> au <?= e(date('d/m/Y', strtotime($c['fin']))) ?> · <?= e($tStart) ?> – <?= e($tEnd) ?> (24h)
            <?php else: ?>
              📅 <?= e(date('d/m/Y', strtotime($c['debut']))) ?> · <?= e($tStart) ?> – <?= e($tEnd) ?> (24h)
            <?php endif; ?>
          </div>
        </div>
      </a>
      <div class="collecte-showcase-body">
        <span class="collecte-org-tag">ORGANISÉ PAR <?= e(mb_strtoupper((string)($c['nom_organisation'] ?: 'BloodLink'))) ?></span>
        <h2><a href="index.php?page=collecte&id=<?= (int)$c['id'] ?>"><?= e($c['titre']) ?></a></h2>
        <p class="collecte-address-line">🏢 <?= e($c['adresse']) ?>, <?= e($c['ville']) ?></p>
        <?php if (!empty($c['message_accueil'])): ?>
          <p class="collecte-welcome-snippet"><?= e($c['message_accueil']) ?></p>
        <?php endif; ?>
        <div class="collecte-showcase-footer">
          <div class="collecte-slots-meta">
            <?php if ($nbCreneaux > 0): ?>
              <strong><?= $placesLibres ?> place(s) disponible(s)</strong>
              <small>Réparties sur <?= $nbCreneaux ?> créneau(x) (<?= e($tStart) ?>–<?= e($tEnd) ?>)</small>
            <?php else: ?>
              <strong>Accueil sur place ouvert</strong>
              <small>Horaires 24h : <?= e($tStart) ?> à <?= e($tEnd) ?></small>
            <?php endif; ?>
          </div>
          <a class="button button-primary button-small" href="index.php?page=collecte&id=<?= (int)$c['id'] ?>">Choisir un créneau →</a>
        </div>
      </div>
    </article>
    <?php endforeach; ?>
    <?php if ($isSingleCol): ?>
    <aside class="donor-prep-bento" data-reveal>
      <div>
        <span class="clinical-eyebrow clinical-eyebrow-dark" style="margin-bottom:10px"><span class="clinical-pulse-dot" aria-hidden="true"></span>Avant de réserver</span>
        <h3>Conditions & déroulement</h3>
        <p>Chaque collecte est encadrée par une équipe médicale agréée avec examen pré-don inclus.</p>
      </div>
      <ul class="donor-prep-list">
        <li><span class="donor-prep-dot" aria-hidden="true"></span>Délai légal : 12 semaines entre deux dons</li>
        <li><span class="donor-prep-dot" aria-hidden="true"></span>Confirmation immédiate & code de réservation personnel</li>
        <li><span class="donor-prep-dot" aria-hidden="true"></span>Dépistages biologiques consultables dans votre espace</li>
      </ul>
      <div style="display:flex;gap:10px;flex-wrap:wrap">
        <a class="button button-glass-dark button-small" href="index.php?page=sos">Voir les alertes SOS urgentes →</a>
      </div>
    </aside>
    <?php endif; ?>
  </div>
  <?php if (!$items): ?><div class="empty-state"><h2>Aucune collecte à venir</h2><p>Revenez bientôt.</p></div><?php endif; ?>
</div>

<?php elseif ($page==='collecte' && $detail):
  $aDonneDansCetteCollecte = !empty($eligibilite['collectes_donnees'][(int)$detail['id']]);
  $bloqueParDelai12s = !empty($eligibilite['prochain_don_le']) && strtotime($detail['debut']) < strtotime((string)$eligibilite['prochain_don_le']);
  $heroImg = !empty($detail['image_url']) ? (string)$detail['image_url'] : 'View/assets/img/collecte-centre.svg';
  $galeriePhotos = !empty($detail['galerie']) && is_array($detail['galerie'])
      ? array_slice($detail['galerie'], 0, CollecteSang::MAX_GALERIE_IMAGES)
      : [$heroImg, 'View/assets/img/collecte-mobile.svg', 'View/assets/img/collecte-campus.svg'];
  $totalPlacesLibres = 0;
  foreach ($slots as $sl) {
      if ($sl['statut'] === 'OUVERT') {
          $totalPlacesLibres += max(0, (int)$sl['capacite'] - (int)$sl['places_prises']);
      }
  }
  $dStart = date('Y-m-d', strtotime($detail['debut']));
  $dEnd = date('Y-m-d', strtotime($detail['fin']));
  $multiDay = ($dStart !== $dEnd);
?>
<div class="page-wrap">
  <a class="back-link" href="index.php?page=collectes">← Retour à toutes les collectes</a>
  <?php foreach ($errors as $err): ?><p class="notice"><?= e($err) ?></p><?php endforeach; ?>
  <?php if ($message): ?><p class="notice"><?= e($message) ?></p><?php endif; ?>

  <?php if ($aDonneDansCetteCollecte): ?>
  <div class="cooldown-banner cooldown-banner-done">
    <div>
      <span class="eyebrow">DON DÉJÀ EFFECTUÉ</span>
      <h3>✓ Vous avez déjà effectué un don lors de cette collecte</h3>
      <p>Don enregistré le <strong><?= e(date('d/m/Y à H:i', strtotime((string)$eligibilite['collectes_donnees'][(int)$detail['id']]))) ?></strong>. Merci pour votre engagement !</p>
    </div>
    <?php if (!empty($eligibilite['en_delai_12_semaines'])): ?>
    <div class="cooldown-timer-box">
      <small>Prochain don possible dans</small>
      <strong class="cooldown-timer" data-cooldown-until="<?= e((string)$eligibilite['prochain_don_iso']) ?>"><?= (int)$eligibilite['jours_restants'] ?> jour(s)</strong>
    </div>
    <?php endif; ?>
  </div>
  <?php elseif ($bloqueParDelai12s): ?>
  <div class="cooldown-banner">
    <div>
      <span class="eyebrow">RÉSERVATION BLOQUÉE · DÉLAI DE 12 SEMAINES</span>
      <h3>Cette collecte a lieu avant la fin de votre délai de récupération</h3>
      <p>Votre dernier don a été effectué le <strong><?= e(date('d/m/Y', strtotime((string)$eligibilite['dernier_don_le']))) ?></strong>. Vous pourrez participer à une collecte à partir du <strong><?= e(date('d/m/Y', strtotime((string)$eligibilite['prochain_don_le']))) ?></strong>.</p>
    </div>
    <div class="cooldown-timer-box">
      <small>Déblocage dans</small>
      <strong class="cooldown-timer" data-cooldown-until="<?= e((string)$eligibilite['prochain_don_iso']) ?>"><?= (int)$eligibilite['jours_restants'] ?> jour(s)</strong>
    </div>
  </div>
  <?php endif; ?>

  <!-- Bannière Héro de la Collecte : Galerie interactive (jusqu'à 4 photos) À GAUCHE + Détails À DROITE -->
  <article class="collecte-hero-card">
    <div class="collecte-hero-gallery-left">
      <div class="hero-main-photo-frame">
        <img id="hero-main-photo" src="<?= e($galeriePhotos[0]) ?>" alt="<?= e($detail['titre']) ?>">
        <span class="hero-photo-counter"><?= count($galeriePhotos) ?> photo(s) du lieu</span>
      </div>
      <div class="hero-thumbs-strip" role="region" aria-label="Galerie photos de la collecte">
        <?php foreach ($galeriePhotos as $idx => $gUrl): ?>
          <button type="button" class="hero-thumb-btn <?= $idx === 0 ? 'active' : '' ?>" data-gallery-thumb="<?= e($gUrl) ?>" data-gallery-target="#hero-main-photo" aria-label="Voir photo <?= $idx + 1 ?>">
            <img src="<?= e($gUrl) ?>" alt="Miniature <?= $idx + 1 ?>">
          </button>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="collecte-hero-content">
      <div class="collecte-hero-badges">
        <span class="pill">● Collecte publiée</span>
        <span class="sos-city-tag">📍 <?= e($detail['ville']) ?></span>
        <?php if ($detail['nom_organisation']): ?>
          <span class="badge-inline badge-neutral">🏥 <?= e($detail['nom_organisation']) ?></span>
        <?php endif; ?>
      </div>
      <h1><?= e($detail['titre']) ?></h1>
      <p class="collecte-hero-address"><strong>Lieu d’accueil :</strong> <?= e($detail['adresse']) ?>, <?= e($detail['ville']) ?></p>
      <?php if (!empty($detail['message_accueil'])): ?>
        <div class="collecte-hero-welcome">
          <strong>Consignes du centre aux donneurs :</strong>
          <p><?= e($detail['message_accueil']) ?></p>
        </div>
      <?php endif; ?>
      <div class="collecte-hero-facts">
        <div class="hero-fact-tile">
          <small>📅 PÉRIODE DE COLLECTE</small>
          <strong><?= $multiDay ? 'Du ' . e(date('d/m/Y',strtotime($detail['debut']))) . ' au ' . e(date('d/m/Y',strtotime($detail['fin']))) : e(date('d/m/Y',strtotime($detail['debut']))) ?></strong>
        </div>
        <div class="hero-fact-tile">
          <small>⏰ HORAIRES (FORMAT 24H)</small>
          <strong><?= e(date('H:i',strtotime($detail['debut']))) ?> – <?= e(date('H:i',strtotime($detail['fin']))) ?></strong>
        </div>
        <div class="hero-fact-tile">
          <small>💺 DISPONIBILITÉ EN LIGNE</small>
          <strong><?= count($slots) > 0 ? $totalPlacesLibres . ' place(s) sur ' . count($slots) . ' créneau(x)' : 'Accueil direct sur place' ?></strong>
        </div>
      </div>
      <?php if (!empty($detail['contact_public'])): ?>
        <p class="collecte-hero-contact">Une question ? Contactez l’équipe organisatrice : <a href="mailto:<?= e($detail['contact_public']) ?>"><?= e($detail['contact_public']) ?></a></p>
      <?php endif; ?>
    </div>
  </article>

  <!-- Section des Créneaux de réservation avec filtre horaire 24h -->
  <section class="panel slots-booking-panel" data-collecte-filter-root="#detail-slots-grid [data-filter-item]">
    <div class="panel-heading">
      <div>
        <span class="eyebrow">PRISE DE RENDEZ-VOUS (HORLOGE 24H)</span>
        <h2>Créneaux horaires disponibles</h2>
        <p class="muted">Choisissez ou filtrez votre tranche horaire en format 24h (ex. entre 10:00 et 12:00).</p>
      </div>
      <?php if (count($slots) > 0): ?>
        <div class="slots-inline-filter">
          <label>Entre
            <select data-filter-time-from aria-label="Heure de début (24h)">
              <option value="">Toute heure</option>
              <?php for ($h = 6; $h <= 22; $h++): $hm = sprintf('%02d:00', $h); ?>
                <option value="<?= $hm ?>"><?= $hm ?></option>
              <?php endfor; ?>
            </select>
          </label>
          <label>et
            <select data-filter-time-to aria-label="Heure de fin (24h)">
              <option value="">Toute heure</option>
              <?php for ($h = 7; $h <= 23; $h++): $hm = sprintf('%02d:00', $h); ?>
                <option value="<?= $hm ?>"><?= $hm ?></option>
              <?php endfor; ?>
            </select>
          </label>
          <button type="button" class="button button-quiet button-small" data-filter-reset>Tous</button>
          <span class="pill" data-filter-count><?= count($slots) ?> créneau(x)</span>
        </div>
      <?php endif; ?>
    </div>

    <?php if (count($slots) > 0): ?>
      <div class="slot-cards-grid" id="detail-slots-grid">
        <?php foreach ($slots as $s):
          $cap = max(1, (int)$s['capacite']);
          $prises = (int)$s['places_prises'];
          $libres = max(0, $cap - $prises);
          $pctOcc = min(100, round(($prises / $cap) * 100));
          $estComplet = ($libres <= 0 || $s['statut'] !== 'OUVERT');
          $sDate = date('Y-m-d', strtotime($s['debut']));
          $sStart = date('H:i', strtotime($s['debut']));
          $sEnd = date('H:i', strtotime($s['fin']));
        ?>
        <article class="slot-booking-card <?= $estComplet ? 'slot-card-full' : '' ?>"
                 data-filter-item
                 data-start-date="<?= e($sDate) ?>"
                 data-end-date="<?= e($sDate) ?>"
                 data-start-time="<?= e($sStart) ?>"
                 data-end-time="<?= e($sEnd) ?>">
          <div class="slot-card-top">
            <div class="slot-time-badge">
              <span>⏰ Créneau 24h</span>
              <strong><?= e($sStart) ?> – <?= e($sEnd) ?></strong>
            </div>
            <?php if ($estComplet): ?>
              <span class="badge-inline badge-danger">Complet</span>
            <?php else: ?>
              <span class="badge-inline badge-ok"><?= $libres ?> / <?= $cap ?> libre(s)</span>
            <?php endif; ?>
          </div>
          <div class="slot-progress-bar">
            <div style="width:<?= $pctOcc ?>%"></div>
          </div>
          <div class="slot-card-bottom">
            <small><?= e(date('d/m/Y', strtotime($s['debut']))) ?></small>
            <?php if ($current && $current['role']==='DONNEUR' && !$estComplet): ?>
              <?php if ($aDonneDansCetteCollecte): ?>
                <span class="badge-inline badge-ok">✓ Don effectué ici</span>
              <?php elseif ($bloqueParDelai12s): ?>
                <span class="badge-inline badge-warn">⏳ Délai 12 sem.</span>
              <?php else: ?>
                <form method="post" action="index.php?page=reserver">
                  <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
                  <input type="hidden" name="creneau_id" value="<?= (int)$s['id'] ?>">
                  <button class="button button-primary button-small">Réserver ce créneau</button>
                </form>
              <?php endif; ?>
            <?php elseif (!$current && !$estComplet): ?>
              <a class="button button-outline button-small" href="index.php?page=connexion">Se connecter pour réserver</a>
            <?php endif; ?>
          </div>
        </article>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <div class="walkin-welcome-card">
        <div class="walkin-icon">♥</div>
        <div>
          <h3>Accueil direct sur place sans rendez-vous</h3>
          <p>Cette collecte accueille les donneurs directement sur place le <strong><?= e(date('d/m/Y', strtotime($detail['debut']))) ?></strong> entre <strong><?= e(date('H:i', strtotime($detail['debut']))) ?> et <?= e(date('H:i', strtotime($detail['fin']))) ?> (format 24h)</strong> à l’adresse <strong><?= e($detail['adresse']) ?>, <?= e($detail['ville']) ?></strong>.</p>
        </div>
        <?php if ($current && $current['role']==='DONNEUR'): ?>
          <a class="button button-outline" href="index.php?page=mon-qr">▣ Afficher mon QR donneur</a>
        <?php elseif (!$current): ?>
          <a class="button button-primary" href="index.php?page=connexion">Se connecter</a>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </section>
</div>

<?php elseif ($page==='mes-participations'): ?>
<div class="page-wrap">
  <div class="page-intro">
    <div>
      <span class="eyebrow">MON ESPACE DONNEUR</span>
      <h1>Mes réservations et mes dons</h1>
      <p>Retrouvez votre historique de prélèvements, vos codes de réservation et votre compteur d’éligibilité de 12 semaines.</p>
    </div>
  </div>
  <?php if (!empty($eligibilite)): ?>
    <?php if ($eligibilite['statut_centre'] === 'NON_AUTORISE'): ?>
      <div class="cooldown-banner cooldown-banner-danger">
        <div>
          <span class="eyebrow">AVIS DU CENTRE DE TRANSFUSION</span>
          <h3>Nouvelle réservation non autorisée actuellement</h3>
          <p>Selon le dernier suivi enregistré par le centre, une nouvelle inscription n’est pas ouverte. Veuillez contacter le centre pour plus d’informations.</p>
        </div>
      </div>
    <?php elseif ($eligibilite['en_delai_12_semaines']): ?>
      <div class="cooldown-banner">
        <div>
          <span class="eyebrow">COMPTEUR D’ÉLIGIBILITÉ · DÉLAI DE 12 SEMAINES</span>
          <h3>Merci pour votre don du <?= e(date('d/m/Y à H:i', strtotime((string)$eligibilite['dernier_don_le']))) ?> (<?= e((string)$eligibilite['dernier_don_titre']) ?>)</h3>
          <p>Vous avez cumulé <strong><?= (int)$eligibilite['total_dons'] ?> don(s) (<?= number_format((int)$eligibilite['volume_total_ml'], 0, ',', ' ') ?> ml)</strong>. Votre prochaine réservation est possible pour toute collecte à partir du <strong><?= e(date('d/m/Y', strtotime((string)$eligibilite['prochain_don_le']))) ?></strong>.</p>
        </div>
        <div class="cooldown-timer-box">
          <small>Temps restant avant prochain don</small>
          <strong class="cooldown-timer" data-cooldown-until="<?= e((string)$eligibilite['prochain_don_iso']) ?>"><?= (int)$eligibilite['jours_restants'] ?> jour(s)</strong>
        </div>
      </div>
    <?php elseif ($eligibilite['total_dons'] > 0): ?>
      <div class="cooldown-banner cooldown-banner-done">
        <div>
          <span class="eyebrow">ÉLIGIBILITÉ AU DON</span>
          <h3>✓ Vous êtes éligible pour réserver une nouvelle collecte</h3>
          <p>Votre délai de 12 semaines depuis votre dernier don (<?= e(date('d/m/Y', strtotime((string)$eligibilite['dernier_don_le']))) ?>) est écoulé. Total donné : <strong><?= (int)$eligibilite['total_dons'] ?> don(s) · <?= number_format((int)$eligibilite['volume_total_ml'], 0, ',', ' ') ?> ml</strong>.</p>
        </div>
        <a class="button button-primary" href="index.php?page=collectes">Réserver un créneau →</a>
      </div>
    <?php endif; ?>
  <?php endif; ?>

  <div class="table-wrap">
    <table class="data-table">
      <thead><tr><th>Collecte</th><th>Mode & Code</th><th>Créneau (24h)</th><th>Statut</th><th>Arrivée (24h)</th><th>Don confirmé & Délai</th><th>Action</th></tr></thead>
      <tbody>
        <?php foreach ($participations as $p):
          $finDelaiDon = $p['effectue_le'] ? strtotime($p['effectue_le'] . ' +12 weeks') : null;
          $donEnDelai = $finDelaiDon && $finDelaiDon > time();
        ?>
        <tr>
          <td>
            <strong><?= e($p['titre']) ?></strong>
            <small><?= e($p['ville']) ?> · <?= e($p['adresse']) ?></small>
          </td>
          <td>
            <span class="pill <?= $p['mode']==='SUR_PLACE'?'draft':'' ?>"><?= $p['mode']==='SUR_PLACE'?'Sur place':'En ligne' ?></span>
            <small>Code : <code><?= e($p['code_confirmation']) ?></code></small>
          </td>
          <td><?= $p['creneau_debut'] ? e(date('d/m/Y H:i',strtotime($p['creneau_debut']))) : 'Accueil sur place' ?></td>
          <td><?= e($p['statut']) ?></td>
          <td><?= $p['arrivee_le'] ? e(date('d/m/Y H:i',strtotime($p['arrivee_le']))) : '—' ?></td>
          <td>
            <?php if ($p['effectue_le']): ?>
              <span class="badge-inline badge-ok">✓ A donné ici (<?= (int)$p['volume_ml'] ?> ml)</span>
              <small><?= e(date('d/m/Y à H:i',strtotime($p['effectue_le']))) ?> · Poche <code><?= e($p['numero_poche']) ?></code></small>
              <?php if ($donEnDelai): ?>
                <small class="cooldown-note">⏳ Délai 12 sem. actif jusqu’au <?= e(date('d/m/Y', $finDelaiDon)) ?></small>
              <?php endif; ?>
            <?php else: ?>
              —
            <?php endif; ?>
          </td>
          <td>
            <?php if ($p['statut']==='CONFIRMEE' && strtotime($p['collecte_debut'])>time()): ?>
              <form method="post" action="index.php?page=annuler"><input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><button class="button button-quiet button-small">Annuler</button></form>
            <?php endif; ?>
            <a class="text-link" href="index.php?page=mes-examens">Examens & Résultats →</a>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php if (!$participations): ?><div class="empty-state">Vous n’avez pas encore de réservation ou de don.</div><?php endif; ?>
</div>

<?php elseif ($page==='activer'): ?>
<div class="page-wrap"><div class="form-panel"><span class="eyebrow">INVITATION</span><h2>Finaliser mon compte</h2><?php if ($message): ?><p class="notice"><?= e($message) ?></p><?php endif; ?><p>Ce lien est personnel, utilisable une seule fois et expire après 30 jours.</p><form method="post" action="index.php?page=activer" data-validate="activation"><input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>"><input type="hidden" name="jeton" value="<?= e((string)($_GET['jeton'] ?? $_POST['jeton'] ?? '')) ?>"><div class="form-grid"><div class="field"><label for="telephone">Téléphone</label><input id="telephone" name="telephone" value="<?= e($_POST['telephone'] ?? '') ?>"></div><div class="field"><label for="ville">Ville</label><input id="ville" name="ville" value="<?= e($_POST['ville'] ?? '') ?>"></div><div class="field"><label for="date_naissance">Date de naissance</label><input id="date_naissance" name="date_naissance" type="date" value="<?= e($_POST['date_naissance'] ?? '') ?>"></div><div class="field"><label for="mot_de_passe">Mot de passe (12 caractères minimum)</label><input id="mot_de_passe" name="mot_de_passe" type="password"></div><div class="field"><label for="confirmation">Confirmer</label><input id="confirmation" name="confirmation" type="password"></div></div><div class="form-actions"><button class="button button-primary">Activer mon compte</button></div></form></div></div>

<?php elseif ($page==='connexion' || $page==='inscription'): ?>
<section class="clinical-login-layout">
  <div class="clinical-login-main" data-reveal>
    <header>
      <span class="clinical-eyebrow clinical-eyebrow-compact"><span class="clinical-pulse-dot" aria-hidden="true"></span>Espace sécurisé BloodLink</span>
      <h1><?= $page==='connexion' ? 'Connexion' : 'Créer un compte' ?></h1>
      <p><?= $page==='connexion' ? 'Accédez à vos dons, rendez-vous, analyses et espaces de gestion.' : 'Créez votre profil donneur & patient en quelques secondes.' ?></p>
    </header>
    <?php if (!empty($_SESSION['inscription_reussie'])): unset($_SESSION['inscription_reussie']); ?>
      <p class="notice" role="alert">Compte créé ! Connectez-vous pour continuer la configuration de votre profil.</p>
    <?php endif; ?>
    <?php if (!empty($_SESSION['activation_reussie'])): unset($_SESSION['activation_reussie']); ?>
      <p class="notice" role="status">Compte activé. Vous pouvez vous connecter.</p>
    <?php endif; ?>
    <?php foreach ($errors as $err): ?><p class="notice"><?= e($err) ?></p><?php endforeach; ?>
    <?php if ($message): ?><p class="notice"><?= e($message) ?></p><?php endif; ?>

    <form class="clinical-login-form" method="post" action="index.php?page=<?= e($page) ?>" data-validate="auth">
      <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
      <?php if ($page==='inscription'): ?>
        <div class="field">
          <label for="nom">Nom complet</label>
          <input id="nom" name="nom" placeholder="Ex. Amira Ben Salem" value="<?= e($_POST['nom'] ?? '') ?>">
        </div>
      <?php endif; ?>
      <div class="field">
        <label for="email">Adresse e-mail</label>
        <input id="email" name="email" type="email" placeholder="nom@exemple.tn" value="<?= e($_POST['email'] ?? '') ?>">
      </div>
      <div class="field">
        <label for="mot_de_passe">Mot de passe<?= $page==='inscription' ? ' (12 caractères min.)' : '' ?></label>
        <input id="mot_de_passe" name="mot_de_passe" type="password" placeholder="••••••••••••">
      </div>
      <?php if ($page==='inscription'): ?>
        <div class="field">
          <label for="confirmation">Confirmer le mot de passe</label>
          <input id="confirmation" name="confirmation" type="password" placeholder="••••••••••••">
        </div>
      <?php endif; ?>
      <button class="button button-primary clinical-login-submit">
        <?= $page==='connexion' ? 'Se connecter' : 'Créer mon compte' ?> <span class="clinical-arrow" aria-hidden="true">→</span>
      </button>
    </form>
    <p class="clinical-login-switch">
      <?= $page==='connexion'
        ? 'Pas encore de compte ? <a href="index.php?page=inscription">Créer un compte donneur</a>'
        : 'Déjà inscrit ? <a href="index.php?page=connexion">Se connecter</a>' ?>
    </p>
  </div>

  <aside class="clinical-login-support" data-reveal style="--reveal-delay:120ms">
    <h2>Vos services santé au même endroit</h2>
    <p>Un seul compte sécurisé pour suivre vos collectes de sang, réserver vos consultations et accéder à vos résultats biologiques.</p>
    <ul class="clinical-support-list">
      <li>
        <span class="clinical-support-icon" aria-hidden="true">
          <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2.7s6 6.7 6 11a6 6 0 1 1-12 0c0-4.3 6-11 6-11Z"/></svg>
        </span>
        <div>
          <strong>Collectes & carte QR donneur</strong>
          <span>Réservez un créneau 24h et suivez votre délai de récupération de 12 semaines.</span>
        </div>
      </li>
      <li>
        <span class="clinical-support-icon" aria-hidden="true">
          <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
        </span>
        <div>
          <strong>Rendez-vous & prélèvements</strong>
          <span>Prenez rendez-vous avec un praticien ou demandez une analyse au labo / à domicile.</span>
        </div>
      </li>
      <li>
        <span class="clinical-support-icon" aria-hidden="true">
          <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z"/></svg>
        </span>
        <div>
          <strong>Comptes rendus confidentiels</strong>
          <span>Consultez vos bilans validés par les centres et laboratoires partenaires.</span>
        </div>
      </li>
    </ul>
  </aside>
</section>

<?php elseif (in_array($page,['profil','mon-qr','mes-examens','sos','sos-nouveau'],true)): require __DIR__.'/extra.php'; ?>
<?php elseif (in_array($page,['annuaire','annuaire-detail','rendez-vous','pharmacies','laboratoires'],true)): require __DIR__.'/modules.php'; ?>
<?php else: ?><div class="page-wrap"><div class="empty-state"><h1><?= $page==='introuvable' ? 'Page introuvable' : 'Une erreur est survenue' ?></h1><p><?= e($message) ?></p><a class="button button-primary" href="index.php">Retour à l’accueil</a></div></div><?php endif; ?>
