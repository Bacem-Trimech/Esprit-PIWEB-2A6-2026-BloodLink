<section class="clinical-home-hero">
  <div class="clinical-hero-ambient" data-parallax="0.08" aria-hidden="true"></div>
  <svg class="hero-geo-svg" viewBox="0 0 1440 620" fill="none" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
    <defs>
      <linearGradient id="ecgGrad" x1="0" y1="0" x2="1" y2="0">
        <stop offset="0%" stop-color="#0284c7" stop-opacity="0"/>
        <stop offset="35%" stop-color="#0284c7" stop-opacity="0.72"/>
        <stop offset="65%" stop-color="#e11d48" stop-opacity="0.82"/>
        <stop offset="100%" stop-color="#4f46e5" stop-opacity="0"/>
      </linearGradient>
    </defs>
    <circle cx="1220" cy="120" r="240" stroke="rgba(255,255,255,0.68)" stroke-width="1.6"/>
    <circle cx="1220" cy="120" r="340" stroke="rgba(255,255,255,0.48)" stroke-width="1.2" stroke-dasharray="6 10"/>
    <circle cx="160" cy="520" r="220" stroke="rgba(255,255,255,0.62)" stroke-width="1.6"/>
    <path class="hero-ecg-path" d="M0 440 L310 440 L345 440 L368 380 L392 492 L416 335 L442 468 L466 440 L840 440 L875 440 L896 396 L916 480 L940 355 L964 462 L986 440 L1440 440" stroke="url(#ecgGrad)" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>
  </svg>
  <div class="clinical-hero-layout">
    <div class="clinical-hero-copy" data-reveal>
      <span class="clinical-eyebrow"><span class="clinical-pulse-dot" aria-hidden="true"></span>Portail Santé BloodLink · Réseau Tunisie</span>
      <h1>Un don de sang.<br><span class="clinical-gradient-text">Des vies sauvées.</span></h1>
      <p><?= e($settings['message_accueil'] ?? 'Réservez votre créneau de don, répondez aux alertes SOS et accédez à l’annuaire médical, vos rendez-vous, pharmacies de garde et laboratoires d’analyses.') ?></p>
      <div class="clinical-hero-cta-row">
        <a class="button button-primary" href="index.php?page=collectes">Trouver une collecte <span class="clinical-arrow" aria-hidden="true">→</span></a>
        <a class="button button-glass-light" href="index.php?page=sos">Alertes SOS sang</a>
      </div>
      <div class="clinical-trust-strip" aria-label="Services garantis">
        <span class="clinical-trust-item">
          <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m20 6-11 11-5-5"/></svg>
          Réservation horaire en ligne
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
        <span class="clinical-media-chip-top"><span class="clinical-pulse-dot" aria-hidden="true"></span>Réseau actif en continu</span>
      </div>
      <div class="clinical-media-badge">
        <span class="clinical-media-badge-icon" aria-hidden="true">
          <svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><path d="M12 20.6c-2.2-2.2-9-7.1-9-12.2C3 4.8 7.5 2.7 12 6.8c4.5-4.1 9-2 9 1.6 0 5.1-6.8 10-9 12.2Z"/></svg>
        </span>
        <div>
          <strong><?= count($items) ?> collecte(s) active(s)</strong>
          <span>Accueil sur place & créneaux en ligne</span>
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
        <strong>Créneaux directs</strong>
        <span>Réservation précise sans attente</span>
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
                📅 <?= e(date('d/m/Y', strtotime($c['debut']))) ?> · <?= e(date('H:i', strtotime($c['debut']))) ?> – <?= e(date('H:i', strtotime($c['fin']))) ?>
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
                <small>Horaires : <?= e(date('H:i', strtotime($c['debut']))) ?> – <?= e(date('H:i', strtotime($c['fin']))) ?></small>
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
          <span class="clinical-eyebrow" style="margin-bottom:10px"><span class="clinical-pulse-dot" aria-hidden="true"></span>Guide rapide donneur</span>
          <h3>Prêt(e) pour votre prochain don ?</h3>
          <p>En 30 minutes, un prélèvement de 450 ml aide jusqu’à trois patients hospitalisés.</p>
        </div>
        <ul class="donor-prep-list">
          <li><span class="donor-prep-dot" aria-hidden="true"></span>Avoir au moins 18 ans et peser 50 kg minimum</li>
          <li><span class="donor-prep-dot" aria-hidden="true"></span>Bien s’hydrater et prendre un repas léger avant la venue</li>
          <li><span class="donor-prep-dot" aria-hidden="true"></span>Présenter votre carte QR BloodLink sur place</li>
        </ul>
        <div style="display:flex;gap:10px;flex-wrap:wrap">
          <a class="button button-outline button-small" href="index.php?page=inscription">Créer mon espace donneur →</a>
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
            <span class="bento-tag">En ligne</span>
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

