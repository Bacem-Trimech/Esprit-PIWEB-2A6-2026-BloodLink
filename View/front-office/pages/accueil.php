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
    'praticiens_preview' => [],
    'pharmacies_preview' => [],
];
$pratsPreview = $hub['praticiens_preview'] ?? [];
$pharmaPreview = $hub['pharmacies_preview'] ?? [];
$drivesPreview = array_slice($items, 0, 3);
?>
<div class="page-wrap home-v4-wrap">

  <!-- 1. SPLIT HERO — UNIFIED HEALTHCARE IDENTITY -->
  <section class="home-split-hero">
    <div class="home-split-copy" data-reveal>
      <h1 data-i18n="hero_title">Votre santé en Tunisie, centralisée et accessible.</h1>
      <p class="home-split-lead" data-i18n="hero_sub">Consultations médicales, pharmacies de garde, analyses biologiques et don de sang réunis sur un seul portail.</p>

      <div class="home-search-wrap" data-home-search>
        <form class="home-search-box" action="index.php" method="get" role="search" id="home-search-form">
          <input type="hidden" name="page" value="annuaire">
          <svg class="home-search-icon" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
          <input type="search"
                 id="home-live-search"
                 name="q"
                 autocomplete="off"
                 data-i18n-placeholder="hero_search"
                 placeholder="Médecin, spécialité, pharmacie, analyse ou collecte…"
                 aria-label="Rechercher sur BloodLink">
          <button type="submit" class="button button-primary button-small" data-i18n="search_btn">Rechercher</button>
        </form>
        <div class="home-search-dropdown" id="home-search-results" hidden role="listbox" aria-label="Résultats instantanés"></div>
      </div>

      <div class="hero-quick-pills" aria-label="Accès rapides">
        <a class="hero-quick-pill" href="index.php?page=rendez-vous">
          <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
          <span data-i18n="pill_rdv">Prendre rendez-vous</span>
        </a>
        <a class="hero-quick-pill" href="index.php?page=pharmacies&amp;on_duty=1">
          <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/><rect x="3" y="3" width="18" height="18" rx="5"/></svg>
          <span data-i18n="pill_pharma">Pharmacie de garde</span>
        </a>
        <a class="hero-quick-pill" href="index.php?page=laboratoires">
          <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 3h6"/><path d="M10 3v6.5L5.2 18a2 2 0 0 0 1.7 3h10.2a2 2 0 0 0 1.7-3L14 9.5V3"/></svg>
          <span data-i18n="pill_labo">Analyses labo</span>
        </a>
        <a class="hero-quick-pill is-blood-pill" href="index.php?page=<?= (int)$hub['sos'] > 0 ? 'sos' : 'collectes' ?>">
          <?php if ((int)$hub['sos'] > 0): ?><span class="hero-live-dot" aria-hidden="true"></span><?php else: ?>
            <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 2.7s6 6.7 6 11a6 6 0 1 1-12 0c0-4.3 6-11 6-11Z"/></svg>
          <?php endif; ?>
          <span data-i18n="pill_blood">Don de sang &amp; SOS</span>
          <?php if ((int)$hub['sos'] > 0): ?><strong class="hero-pill-count"><?= (int)$hub['sos'] ?></strong><?php endif; ?>
        </a>
      </div>
    </div>

    <div class="home-split-visual" data-reveal style="--reveal-delay:90ms">
      <div class="hero-visual-glow" aria-hidden="true"></div>
      <figure class="hero-photo-frame">
        <img src="View/assets/img/lab-reception.webp" alt="Professionnelle de santé en clinique partenaire en Tunisie" loading="eager">
        <figcaption class="hero-float-chip chip-top-left">
          <span class="hero-chip-dot is-emerald" aria-hidden="true"></span>
          <div>
            <strong><?= (int)$hub['praticiens'] ?> praticiens &amp; <?= (int)$hub['etablissements'] ?> centres</strong>
            <span>Réservation et annuaire vérifiés</span>
          </div>
        </figcaption>
        <div class="hero-float-chip chip-bottom-right">
          <span class="hero-chip-dot is-sky" aria-hidden="true"></span>
          <div>
            <strong>Gardes, analyses &amp; collectes</strong>
            <span>Suivi en direct sur tout le territoire</span>
          </div>
        </div>
      </figure>
    </div>
  </section>

  <!-- 2. ASYMMETRIC 4-PILLAR BENTO SHOWCASE -->
  <section class="home-bento-section">
    <div class="home-section-head" data-reveal>
      <h2 data-i18n="bento_heading">Quatre pôles connectés pour vos soins quotidiens</h2>
      <a class="text-link" href="index.php?page=annuaire" data-i18n="bento_dir_link">Explorer l’annuaire médical →</a>
    </div>

    <div class="health-bento-grid">
      <!-- Pillar 1: Soins & Rendez-vous (7 cols) -->
      <article class="health-bento-tile tile-span-7 tile-care" data-reveal>
        <a class="bento-media-wrap" href="index.php?page=rendez-vous" tabindex="-1" aria-hidden="true">
          <img src="View/assets/img/hero-consultation.jpg" alt="" loading="lazy">
        </a>
        <div class="bento-tile-content">
          <div class="bento-tile-copy">
            <h3 data-i18n="bento_care_title">Soins &amp; Rendez-vous</h3>
            <p data-i18n="bento_care_desc">Réservez une consultation auprès d’un spécialiste ou accédez aux services hospitaliers.</p>
          </div>
          <div class="bento-tile-footer">
            <span class="bento-meta-tag"><?= (int)$hub['praticiens'] ?> médecins · <?= (int)$hub['etablissements'] ?> établissements</span>
            <a class="bento-cta-link" href="index.php?page=rendez-vous" data-i18n="bento_care_cta">Prendre RDV →</a>
          </div>
        </div>
      </article>

      <!-- Pillar 2: Pharmacies de garde & Laboratoires (5 cols) -->
      <article class="health-bento-tile tile-span-5 tile-pharma" data-reveal style="--reveal-delay:70ms">
        <a class="bento-media-wrap" href="index.php?page=pharmacies" tabindex="-1" aria-hidden="true">
          <img src="View/assets/img/bento-pharmacy.jpg" alt="" loading="lazy">
        </a>
        <div class="bento-tile-content">
          <div class="bento-tile-copy">
            <h3 data-i18n="bento_pharma_title">Pharmacies &amp; Laboratoires</h3>
            <p data-i18n="bento_pharma_desc">Trouvez une officine de garde ouverte et planifiez vos bilans biologiques.</p>
          </div>
          <div class="bento-tile-footer">
            <div class="bento-dual-links">
              <a class="bento-pill-link" href="index.php?page=pharmacies" data-i18n="dd_pharma">Pharmacies de garde</a>
              <a class="bento-pill-link" href="index.php?page=laboratoires"><?= (int)$hub['analyses'] ?> analyses labo</a>
            </div>
          </div>
        </div>
      </article>

      <!-- Pillar 3: Don de sang & Urgences SOS (5 cols) -->
      <article class="health-bento-tile tile-span-5 tile-blood" data-reveal style="--reveal-delay:120ms">
        <a class="bento-media-wrap" href="index.php?page=collectes" tabindex="-1" aria-hidden="true">
          <img src="View/assets/img/bento-bloodcare.jpg" alt="" loading="lazy">
        </a>
        <div class="bento-tile-content">
          <div class="bento-tile-copy">
            <h3 data-i18n="bento_blood_title">Don de sang &amp; Urgences SOS</h3>
            <p data-i18n="bento_blood_desc">Réservez un créneau de prélèvement ou répondez aux appels urgents compatibles.</p>
          </div>
          <div class="bento-tile-footer">
            <div class="bento-dual-links">
              <a class="bento-pill-link is-crimson" href="index.php?page=collectes"><?= (int)$hub['collectes'] ?> collecte(s)</a>
              <a class="bento-pill-link" href="index.php?page=sos">Urgences SOS<?= (int)$hub['sos'] > 0 ? ' (' . (int)$hub['sos'] . ')' : '' ?></a>
            </div>
          </div>
        </div>
      </article>

      <!-- Pillar 4: Carte interactive en direct (7 cols) -->
      <article class="health-bento-tile tile-span-7 tile-map" data-reveal style="--reveal-delay:170ms">
        <a class="bento-map-illustration" href="index.php?page=carte" aria-label="Ouvrir la carte interactive plein écran">
          <svg viewBox="0 0 620 220" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
            <rect width="620" height="220" fill="#eef6fc"/>
            <!-- Lac / Baie stylisée -->
            <path d="M430,0 C450,58 510,82 620,104 L620,0 Z" fill="#d3ebfb"/>
            <path d="M475,220 C495,168 552,148 620,142 L620,220 Z" fill="#d3ebfb"/>
            <!-- Parcs urbains -->
            <rect x="64" y="28" width="92" height="54" rx="14" fill="#dcfce7"/>
            <rect x="312" y="138" width="84" height="52" rx="14" fill="#dcfce7"/>
            <!-- Réseau routier -->
            <g stroke="#ffffff" stroke-width="8" fill="none" stroke-linecap="round">
              <path d="M-10,165 Q180,142 360,96 T630,54"/>
              <path d="M90,-10 L165,230"/>
              <path d="M295,-10 L255,230"/>
              <path d="M-10,74 L470,126"/>
            </g>
            <g stroke="#cbd5e1" stroke-width="1.5" fill="none" stroke-dasharray="4 4">
              <path d="M-10,165 Q180,142 360,96 T630,54"/>
            </g>
            <!-- Itinéraire actif tracé -->
            <path d="M138,154 Q212,134 274,105 T398,78" fill="none" stroke="#0284c7" stroke-width="4.5" stroke-linecap="round"/>
            <!-- Repères colorés (Hôpital, Pharmacie, Collecte) -->
            <circle cx="138" cy="154" r="9" fill="#0284c7" stroke="#ffffff" stroke-width="3"/>
            <circle cx="274" cy="105" r="10" fill="#059669" stroke="#ffffff" stroke-width="3"/>
            <circle cx="398" cy="78" r="18" fill="rgba(225,29,72,0.18)"/>
            <circle cx="398" cy="78" r="10" fill="#e11d48" stroke="#ffffff" stroke-width="3"/>
            <!-- Étiquettes flottantes sur la carte -->
            <g transform="translate(154,136)">
              <rect width="84" height="24" rx="7" fill="#ffffff" stroke="#bae6fd"/>
              <text x="42" y="16" text-anchor="middle" font-size="10.5" font-weight="700" fill="#0369a1" font-family="Inter, sans-serif">Hôpital · 4 min</text>
            </g>
            <g transform="translate(242,68)">
              <rect width="102" height="24" rx="7" fill="#ffffff" stroke="#a7f3d0"/>
              <text x="51" y="16" text-anchor="middle" font-size="10.5" font-weight="700" fill="#047857" font-family="Inter, sans-serif">Pharmacie garde</text>
            </g>
            <g transform="translate(414,62)">
              <rect width="98" height="24" rx="7" fill="#be123c"/>
              <text x="49" y="16" text-anchor="middle" font-size="10.5" font-weight="700" fill="#ffffff" font-family="Inter, sans-serif">Centre de don</text>
            </g>
          </svg>
        </a>
        <div class="bento-tile-content">
          <div class="bento-tile-copy">
            <h3 data-i18n="bento_map_title">Carte interactive en direct</h3>
            <p data-i18n="bento_map_desc">Localisez instantanément hôpitaux, officines de garde et collectes avec itinéraire routier ou piéton.</p>
          </div>
          <div class="bento-tile-footer">
            <span class="bento-meta-tag">Tunis · Ariana · Sousse · Sfax · Nabeul</span>
            <a class="bento-cta-link" href="index.php?page=carte" data-i18n="bento_map_cta">Ouvrir la carte →</a>
          </div>
        </div>
      </article>
    </div>
  </section>

  <!-- 3. TABBED LIVE PLATFORM PREVIEW (DOCTORS | PHARMACIES | BLOOD DRIVES) -->
  <section class="home-live-tabs-section" data-home-tabs data-reveal>
    <div class="home-tabs-header">
      <h2 data-i18n="tabs_heading">Disponibilités en direct</h2>
      <div class="home-segmented-tabs" role="tablist" aria-label="Aperçu des services disponibles" style="--tab-idx:0">
        <span class="home-tab-glider" aria-hidden="true"></span>
        <button type="button" role="tab" class="home-tab-btn active" aria-selected="true" aria-controls="panel-doctors" id="tab-doctors" data-tab-btn="doctors" data-tab-index="0">
          <span data-i18n="tab_doctors">Médecins disponibles</span>
        </button>
        <button type="button" role="tab" class="home-tab-btn" aria-selected="false" aria-controls="panel-pharmacies" id="tab-pharmacies" data-tab-btn="pharmacies" data-tab-index="1">
          <span data-i18n="tab_pharmacies">Pharmacies de garde</span>
        </button>
        <button type="button" role="tab" class="home-tab-btn" aria-selected="false" aria-controls="panel-drives" id="tab-drives" data-tab-btn="drives" data-tab-index="2">
          <span data-i18n="tab_drives">Collectes de sang</span>
        </button>
      </div>
    </div>

    <div class="home-tab-surface">
      <!-- Panel 1: Médecins disponibles -->
      <div class="home-tab-panel is-active" id="panel-doctors" role="tabpanel" aria-labelledby="tab-doctors" data-tab-panel="doctors">
        <?php if ($pratsPreview): ?>
          <div class="home-preview-list">
            <?php foreach ($pratsPreview as $pr):
              $initials = mb_strtoupper(mb_substr((string)$pr['prenom'], 0, 1) . mb_substr((string)$pr['nom'], 0, 1));
            ?>
            <div class="home-preview-row">
              <span class="preview-badge is-sky" aria-hidden="true"><?= e($initials) ?></span>
              <div class="preview-row-main">
                <strong>Dr <?= e($pr['prenom'] . ' ' . $pr['nom']) ?></strong>
                <p><?= e($pr['specialite']) ?> · <?= e($pr['etab_nom']) ?> (<?= e($pr['ville']) ?>)</p>
              </div>
              <div class="preview-row-actions">
                <a class="button button-primary button-small" href="index.php?page=rendez-vous&amp;specialite=<?= e(rawurlencode((string)$pr['specialite'])) ?>">Prendre RDV</a>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
        <?php else: ?>
          <p class="home-preview-empty">Aucun praticien affiché pour le moment.</p>
        <?php endif; ?>
        <div class="home-tab-foot">
          <span class="muted"><?= (int)$hub['praticiens'] ?> praticiens partenaires référencés</span>
          <a class="text-link" href="index.php?page=rendez-vous">Voir tous les médecins →</a>
        </div>
      </div>

      <!-- Panel 2: Pharmacies de garde -->
      <div class="home-tab-panel" id="panel-pharmacies" role="tabpanel" aria-labelledby="tab-pharmacies" data-tab-panel="pharmacies" hidden>
        <?php if ($pharmaPreview): ?>
          <div class="home-preview-list">
            <?php foreach ($pharmaPreview as $ph):
              $onDuty = (int)($ph['en_garde'] ?? 0) > 0;
            ?>
            <div class="home-preview-row">
              <span class="preview-badge is-emerald" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
              </span>
              <div class="preview-row-main">
                <div class="preview-title-line">
                  <strong><?= e($ph['nom']) ?></strong>
                  <?php if ($onDuty): ?><span class="preview-status-pill is-duty">De garde</span><?php endif; ?>
                </div>
                <p><?= e($ph['ville']) ?> — <?= e($ph['adresse']) ?></p>
              </div>
              <div class="preview-row-actions">
                <a class="button button-quiet button-small" href="index.php?page=carte&amp;focus=etab-<?= (int)$ph['id'] ?>">Carte</a>
                <a class="button button-primary button-small" href="index.php?page=pharmacies">Stock &amp; garde</a>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
        <?php else: ?>
          <p class="home-preview-empty">Aucune pharmacie enregistrée pour le moment.</p>
        <?php endif; ?>
        <div class="home-tab-foot">
          <span class="muted">Disponibilité des médicaments et permanences actualisées</span>
          <a class="text-link" href="index.php?page=pharmacies">Toutes les pharmacies →</a>
        </div>
      </div>

      <!-- Panel 3: Collectes de sang -->
      <div class="home-tab-panel" id="panel-drives" role="tabpanel" aria-labelledby="tab-drives" data-tab-panel="drives" hidden>
        <?php if ($drivesPreview): ?>
          <div class="home-preview-list">
            <?php foreach ($drivesPreview as $c):
              $ts = strtotime((string)$c['debut']);
              $dayNum = date('d', $ts);
              $monthsFr = [1 => 'JAN', 'FÉV', 'MAR', 'AVR', 'MAI', 'JUIN', 'JUIL', 'AOÛ', 'SEP', 'OCT', 'NOV', 'DÉC'];
              $monthLbl = $monthsFr[(int)date('n', $ts)] ?? date('M', $ts);
              $dStart = date('d/m/Y', $ts);
              $dEnd = date('d/m/Y', strtotime((string)$c['fin']));
            ?>
            <div class="home-preview-row">
              <div class="preview-date-badge" aria-hidden="true">
                <strong><?= e($dayNum) ?></strong>
                <span><?= e($monthLbl) ?></span>
              </div>
              <div class="preview-row-main">
                <strong><a href="index.php?page=collecte&amp;id=<?= (int)$c['id'] ?>"><?= e($c['titre']) ?></a></strong>
                <p><?= e($c['ville']) ?> — <?= e($c['adresse']) ?> · <?= $dStart === $dEnd ? 'Le ' . e($dStart) : 'Du ' . e($dStart) . ' au ' . e($dEnd) ?></p>
              </div>
              <div class="preview-row-actions">
                <a class="button button-quiet button-small" href="index.php?page=carte&amp;focus=collecte-<?= (int)$c['id'] ?>">Carte</a>
                <a class="button button-primary button-small" href="index.php?page=collecte&amp;id=<?= (int)$c['id'] ?>">Réserver</a>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
        <?php else: ?>
          <p class="home-preview-empty">Aucune collecte ouverte actuellement.</p>
        <?php endif; ?>
        <div class="home-tab-foot">
          <div class="home-drives-links">
            <a class="text-link" href="index.php?page=sos">Urgences SOS<?= (int)$hub['sos'] > 0 ? ' (' . (int)$hub['sos'] . ')' : '' ?></a>
            <span class="muted" aria-hidden="true">·</span>
            <a class="text-link" href="index.php?page=classement">Classement solidaire</a>
          </div>
          <a class="text-link" href="index.php?page=collectes">Toutes les collectes →</a>
        </div>
      </div>
    </div>
  </section>

</div>
