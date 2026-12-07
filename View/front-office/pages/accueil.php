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
      <span class="clinical-eyebrow"><span class="clinical-pulse-dot" aria-hidden="true"></span>BloodLink · Le lien qui sauve</span>
      <h1>Un don de sang.<br><span class="clinical-gradient-text">Des vies sauvées.</span></h1>
      <p><?= e($settings['message_accueil'] ?? 'Découvrez les collectes à venir, réservez votre créneau et retrouvez vos dons confirmés.') ?></p>
      <div class="clinical-hero-cta-row">
        <a class="button button-primary" href="index.php?page=collectes">Trouver une collecte <span class="clinical-arrow" aria-hidden="true">→</span></a>
        <a class="button button-glass-light" href="index.php?page=sos">Alertes SOS sang</a>
      </div>
      <div class="clinical-trust-strip" aria-label="Services garantis">
        <span class="clinical-trust-item"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m20 6-11 11-5-5"/></svg>Réservation en ligne</span>
        <span class="clinical-trust-item"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m20 6-11 11-5-5"/></svg>Accueil sur place & QR</span>
        <span class="clinical-trust-item"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m20 6-11 11-5-5"/></svg>Suivi 12 semaines</span>
      </div>
    </div>
    <div class="clinical-hero-media" data-reveal style="--reveal-delay:110ms">
      <div class="clinical-hero-photo-frame">
        <img class="clinical-hero-photo" src="View/assets/img/lab-reception.webp" alt="Accueil médical et prélèvement au centre de transfusion BloodLink">
        <span class="clinical-media-chip-top"><span class="clinical-pulse-dot" aria-hidden="true"></span>Réseau actif en continu</span>
      </div>
      <div class="clinical-media-badge">
        <span class="clinical-media-badge-icon" aria-hidden="true"><svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><path d="M12 20.6c-2.2-2.2-9-7.1-9-12.2C3 4.8 7.5 2.7 12 6.8c4.5-4.1 9-2 9 1.6 0 5.1-6.8 10-9 12.2Z"/></svg></span>
        <div><strong><?= count($items) ?> collecte(s) active(s)</strong><span>Créneaux en ligne & accueil direct</span></div>
      </div>
    </div>
  </div>
</section>
<div class="clinical-surface-band">
  <section class="clinical-band-inner">
    <div class="clinical-section-heading" data-reveal>
      <div><span class="clinical-section-kicker">Campagnes BloodLink</span><h2>Collectes en cours et à venir</h2></div>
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
              <?php if ($aDonneIci): ?><span class="badge-inline badge-ok">✓ Vous avez donné ici</span>
              <?php elseif ($enCours): ?><span class="collecte-status-pill">● En cours</span>
              <?php else: ?><span class="collecte-status-pill">📅 Programmée</span><?php endif; ?>
            </div>
            <div class="collecte-date-chip">📅 <?= $dStart !== $dEnd ? 'Du '.e(date('d/m/Y',strtotime($c['debut']))).' au '.e(date('d/m/Y',strtotime($c['fin']))).' · '.e(date('H:i',strtotime($c['debut']))).'–'.e(date('H:i',strtotime($c['fin']))) : e(date('d/m/Y',strtotime($c['debut']))).' · '.e(date('H:i',strtotime($c['debut']))).' – '.e(date('H:i',strtotime($c['fin']))) ?></div>
          </div>
        </a>
        <div class="collecte-showcase-body">
          <span class="collecte-org-tag"><?= e($c['nom_organisation'] ?: 'Centre BloodLink') ?></span>
          <h3><a href="index.php?page=collecte&id=<?= (int)$c['id'] ?>"><?= e($c['titre']) ?></a></h3>
          <p class="collecte-address-line"><?= e($c['adresse']) ?>, <?= e($c['ville']) ?></p>
          <div class="collecte-showcase-footer">
            <div class="collecte-slots-meta">
              <?php if ($nbCreneaux > 0): ?><strong><?= $placesLibres ?> place(s) libre(s)</strong><small><?= $nbCreneaux ?> créneau(x) horaire(s)</small>
              <?php else: ?><strong>Accueil sur place</strong><small>Horaires : <?= e(date('H:i', strtotime($c['debut']))) ?> – <?= e(date('H:i', strtotime($c['fin']))) ?></small><?php endif; ?>
            </div>
            <a class="button button-primary button-small" href="index.php?page=collecte&id=<?= (int)$c['id'] ?>">Voir & Réserver →</a>
          </div>
        </div>
      </article>
      <?php endforeach; ?>
      <?php if ($isSingleHome): ?>
      <aside class="donor-prep-bento" data-reveal>
        <div><span class="clinical-eyebrow" style="margin-bottom:10px"><span class="clinical-pulse-dot" aria-hidden="true"></span>Guide rapide donneur</span><h3>Prêt(e) pour votre prochain don ?</h3><p>En 30 minutes, un prélèvement de 450 ml aide jusqu’à trois patients hospitalisés.</p></div>
        <ul class="donor-prep-list">
          <li><span class="donor-prep-dot" aria-hidden="true"></span>Avoir au moins 18 ans et peser 50 kg minimum</li>
          <li><span class="donor-prep-dot" aria-hidden="true"></span>Bien s’hydrater et prendre un repas léger avant la venue</li>
          <li><span class="donor-prep-dot" aria-hidden="true"></span>Présenter votre carte QR BloodLink sur place</li>
        </ul>
        <div style="display:flex;gap:10px;flex-wrap:wrap"><a class="button button-outline button-small" href="index.php?page=inscription">Créer mon espace donneur →</a></div>
      </aside>
      <?php endif; ?>
    </div>
  </section>
</div>
