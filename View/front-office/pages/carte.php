<?php
$mapPoints = $moduleData['points'] ?? [];
$focusKey = trim((string)($_GET['focus'] ?? ''));
?>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">

<div class="page-wrap nav-map-page">
  <div class="page-intro">
    <div>
      <span class="eyebrow">CARTE & NAVIGATION GPS · BOUSSOLE EN DIRECT</span>
      <h1>Carte santé & itinéraires guidés</h1>
      <p>Localisez les collectes de sang, alertes SOS, hôpitaux, pharmacies et laboratoires, puis lancez l’itinéraire OSRM ou le guidage boussole en direct sur téléphone.</p>
    </div>
    <div class="nav-map-top-actions">
      <button type="button" class="button button-primary" id="btn-geolocate">
        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3"/></svg>
        Ma position GPS
      </button>
      <div class="nav-mode-toggle" role="group" aria-label="Mode de trajet">
        <button type="button" class="button button-small button-primary" data-route-profile="foot">À pied</button>
        <button type="button" class="button button-small button-quiet" data-route-profile="driving">Voiture</button>
      </div>
    </div>
  </div>

  <div class="nav-map-toolbar">
    <div class="nav-filter-chips" role="tablist" aria-label="Filtrer la carte">
      <button type="button" class="nav-chip active" data-map-filter="all">Tous (<?= count($mapPoints) ?>)</button>
      <button type="button" class="nav-chip chip-collecte" data-map-filter="collecte">Collectes</button>
      <button type="button" class="nav-chip chip-sos" data-map-filter="sos">Urgences SOS</button>
      <button type="button" class="nav-chip chip-hopital" data-map-filter="hopital">Hôpitaux</button>
      <button type="button" class="nav-chip chip-pharmacie" data-map-filter="pharmacie">Pharmacies</button>
      <button type="button" class="nav-chip chip-laboratoire" data-map-filter="laboratoire">Laboratoires</button>
    </div>
    <input type="search" id="map-search-input" class="nav-map-search" placeholder="Filtrer par ville, hôpital, groupe sanguin…">
  </div>

  <div class="nav-map-layout">
    <div class="nav-map-stage">
      <div id="bloodlink-map" class="nav-map-canvas" role="region" aria-label="Carte interactive BloodLink"></div>

      <!-- HUD Boussole / Flèche directionnelle (Gyroscope + Fallback sans gyroscope) -->
      <div id="compass-hud" class="compass-hud" hidden>
        <div class="compass-hud-head">
          <div>
            <span class="eyebrow" id="compass-sensor-badge">GUIDAGE EN DIRECT</span>
            <h3 id="compass-dest-title">Destination</h3>
          </div>
          <button type="button" class="modal-close" id="btn-close-compass" aria-label="Fermer la boussole">✕</button>
        </div>

        <div class="compass-dial-wrap">
          <div class="compass-ring">
            <span class="compass-cardinal n">N</span>
            <span class="compass-cardinal e">E</span>
            <span class="compass-cardinal s">S</span>
            <span class="compass-cardinal w">O</span>
            <div class="compass-arrow-rotor" id="compass-arrow-rotor" aria-hidden="true">
              <svg viewBox="0 0 80 80" width="76" height="76">
                <defs>
                  <linearGradient id="blArrowGrad" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0%" stop-color="#e11d48"/>
                    <stop offset="100%" stop-color="#4f46e5"/>
                  </linearGradient>
                </defs>
                <polygon points="40,6 60,64 40,51 20,64" fill="url(#blArrowGrad)" stroke="#ffffff" stroke-width="2.5" stroke-linejoin="round"/>
              </svg>
            </div>
          </div>
          <div class="compass-readout">
            <strong id="compass-distance">-- m</strong>
            <span id="compass-direction-text">Calcul de la direction…</span>
            <small id="compass-bearing-detail" class="muted">Cap --°</small>
          </div>
        </div>

        <!-- Mode Fallback si aucun gyroscope / magnétomètre détecté -->
        <div id="compass-manual-fallback" class="compass-manual-fallback" hidden>
          <p class="muted"><strong>Aucun gyroscope détecté</strong> : pointez le haut de votre téléphone vers le <strong>Nord</strong> (ou faites glisser votre orientation ci-dessous) — la flèche indique exactement la direction de votre destination.</p>
          <label class="compass-slider-label">
            <span>Votre orientation actuelle : <strong id="manual-heading-val">0° (Nord)</strong></span>
            <input type="range" id="manual-heading-slider" min="0" max="359" value="0">
          </label>
        </div>

        <div class="compass-hud-actions">
          <button type="button" class="button button-primary button-small" id="btn-enable-gyro">Activer le gyroscope</button>
          <a href="#" target="_blank" rel="noopener" class="button button-quiet button-small" id="btn-open-gmaps">Ouvrir Google Maps ↗</a>
        </div>
      </div>
    </div>

    <aside class="nav-map-sidebar">
      <div id="route-summary-card" class="route-summary-card" hidden>
        <div class="route-summary-head">
          <div>
            <span class="eyebrow">ITINÉRAIRE ACTIF</span>
            <h3 id="route-dest-name">—</h3>
          </div>
          <button type="button" class="button button-quiet button-small" id="btn-clear-route">Effacer</button>
        </div>
        <div class="route-metrics">
          <div><strong id="route-dist">—</strong><span>Distance</span></div>
          <div><strong id="route-eta">—</strong><span>Durée estimée</span></div>
        </div>
        <div class="route-cta-row">
          <button type="button" class="button button-primary button-small" id="btn-open-compass">🧭 Boussole & Flèche Live</button>
          <a href="#" target="_blank" rel="noopener" class="button button-outline button-small" id="route-ext-link">Google Maps ↗</a>
        </div>
        <ol id="route-steps-list" class="route-steps-list"></ol>
      </div>

      <div class="nav-places-panel">
        <div class="nav-places-head">
          <strong>Points à proximité (<span id="map-visible-count"><?= count($mapPoints) ?></span>)</strong>
          <small class="muted" id="gps-status-pill">GPS en attente</small>
        </div>
        <div id="map-places-list" class="nav-places-list"></div>
      </div>
    </aside>
  </div>
</div>

<script id="bloodlink-map-data" type="application/json"><?= json_encode(['points' => $mapPoints, 'focus' => $focusKey], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
<script defer src="View/assets/js/navigation-map.js?v=1"></script>
