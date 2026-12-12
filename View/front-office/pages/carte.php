<?php
$mapPoints = $moduleData['points'] ?? [];
$focusKey = trim((string)($_GET['focus'] ?? ''));
?>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">

<section class="map-fullscreen-shell" aria-label="Carte interactive BloodLink">
  <div id="bloodlink-map" class="map-fullscreen-canvas" role="region" aria-label="Carte des collectes et établissements de santé"></div>

  <!-- Barre de recherche flottante + filtres discrets -->
  <div class="map-floating-dock" id="map-floating-dock">
    <form class="map-search-bar" id="map-search-form" role="search" autocomplete="off">
      <svg class="map-search-svg" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
      <input type="search"
             id="map-search-input"
             placeholder="Rechercher une collecte, un hôpital, une pharmacie, une ville…"
             aria-label="Rechercher un lieu sur la carte"
             autocomplete="off">
      <button type="button" class="map-icon-btn" id="btn-toggle-list" title="Afficher ou masquer la liste des lieux" aria-label="Liste des lieux" aria-expanded="false">
        <span id="map-visible-count"><?= count($mapPoints) ?></span>
      </button>
      <button type="button" class="map-icon-btn is-locate" id="btn-geolocate" title="Centrer sur ma position GPS" aria-label="Centrer sur ma position GPS">
        <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3"/></svg>
      </button>
    </form>

    <div class="map-filter-pills" role="tablist" aria-label="Filtrer par catégorie">
      <button type="button" class="map-pill active" data-map-filter="all">Tous</button>
      <button type="button" class="map-pill" data-map-filter="collecte">Collectes</button>
      <button type="button" class="map-pill" data-map-filter="sos">SOS</button>
      <button type="button" class="map-pill" data-map-filter="hopital">Hôpitaux</button>
      <button type="button" class="map-pill" data-map-filter="pharmacie">Pharmacies</button>
      <button type="button" class="map-pill" data-map-filter="laboratoire">Labos</button>
    </div>

    <div class="map-results-dropdown" id="map-places-drawer" hidden>
      <div class="map-results-head">
        <small id="gps-status-pill">Départ : Tunis Centre</small>
        <button type="button" class="map-text-btn" id="btn-close-list">Fermer</button>
      </div>
      <div id="map-places-list" class="map-results-list"></div>
    </div>
  </div>

  <!-- Fiche itinéraire flottante (carte normale 2D OSRM — fiable sur PC & mobile) -->
  <aside id="route-summary-card" class="map-route-sheet" hidden aria-live="polite">
    <div class="map-route-head">
      <div class="map-route-titles">
        <small id="route-origin-label">Depuis Tunis Centre (glissez le point bleu)</small>
        <h2 id="route-dest-name">—</h2>
      </div>
      <button type="button" class="map-close-btn" id="btn-clear-route" aria-label="Fermer l’itinéraire">✕</button>
    </div>

    <div class="map-route-bar">
      <div class="map-route-stats">
        <strong id="route-eta">—</strong>
        <span id="route-dist">—</span>
      </div>
      <div class="map-mode-switch" role="group" aria-label="Mode de déplacement">
        <button type="button" class="map-mode-btn active" data-route-profile="driving">Voiture</button>
        <button type="button" class="map-mode-btn" data-route-profile="foot">À pied</button>
      </div>
    </div>

    <div class="map-route-actions">
      <button type="button" class="button button-quiet button-small" id="btn-pick-origin">Choisir départ sur la carte</button>
      <a href="#" target="_blank" rel="noopener" class="button button-outline button-small" id="route-ext-link">Google Maps ↗</a>
      <a href="#" class="button button-primary button-small" id="route-detail-link">Voir la fiche</a>
    </div>

    <!-- Emplacement isolé réservé au toggle mobile (Caméra + Boussole/Gyro HTTPS) -->
    <div id="mobile-guidance-slot" class="map-mobile-toggle-slot" hidden></div>

    <details class="map-route-steps-wrap">
      <summary>Étapes détaillées de l’itinéraire</summary>
      <ol id="route-steps-list" class="map-route-steps"></ol>
    </details>
  </aside>
</section>

<script id="bloodlink-map-data" type="application/json"><?= json_encode(['points' => $mapPoints, 'focus' => $focusKey], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
<script defer src="View/assets/js/navigation-map.js?v=4"></script>
<script defer src="View/assets/js/map-mobile-guidance.js?v=2"></script>
