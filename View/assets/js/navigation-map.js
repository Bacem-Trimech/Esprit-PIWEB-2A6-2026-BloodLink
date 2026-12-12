(() => {
  const dataNode = document.getElementById('bloodlink-map-data');
  const mapEl = document.getElementById('bloodlink-map');
  if (!dataNode || !mapEl || typeof L === 'undefined') return;

  const payload = JSON.parse(dataNode.textContent || '{}');
  const allPoints = Array.isArray(payload.points) ? payload.points : [];
  const focusKey = payload.focus || '';

  const DEFAULT_ORIGIN = { lat: 36.8065, lng: 10.1815, label: 'Tunis Centre' };

  const map = L.map(mapEl, { zoomControl: false }).setView([DEFAULT_ORIGIN.lat, DEFAULT_ORIGIN.lng], 12);
  L.control.zoom({ position: 'bottomleft' }).addTo(map);
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 19,
    attribution: '&copy; OpenStreetMap',
  }).addTo(map);

  const markerLayer = L.layerGroup().addTo(map);
  const markersByKey = new Map();

  let originPos = { ...DEFAULT_ORIGIN, isGps: false };
  let originMarker = null;
  let routeLayer = null;
  let activeDest = null;
  let routeProfile = 'driving';
  let activeFilter = 'all';
  let pickingOriginOnMap = false;
  let routeAbortCtrl = null;

  const TYPE_COLORS = {
    collecte: '#e11d48',
    sos: '#dc2626',
    hopital: '#0284c7',
    pharmacie: '#059669',
    laboratoire: '#0f766e',
  };

  const toRad = (deg) => (deg * Math.PI) / 180;
  const haversineMeters = (lat1, lng1, lat2, lng2) => {
    const R = 6371000;
    const dLat = toRad(lat2 - lat1);
    const dLng = toRad(lng2 - lng1);
    const a =
      Math.sin(dLat / 2) ** 2 +
      Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) * Math.sin(dLng / 2) ** 2;
    return R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
  };

  const formatDist = (m) => (m >= 1000 ? `${(m / 1000).toFixed(1)} km` : `${Math.round(m)} m`);
  const formatEta = (sec) => {
    const mins = Math.max(1, Math.round(sec / 60));
    return mins >= 60 ? `${Math.floor(mins / 60)} h ${mins % 60} min` : `${mins} min`;
  };

  const escapeHtml = (s) =>
    String(s || '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

  const createPinIcon = (pt) => {
    const color = TYPE_COLORS[pt.type] || '#0284c7';
    const pulse = pt.urgent ? '<span class="bl-pin-pulse"></span>' : '';
    return L.divIcon({
      className: 'bl-map-pin-wrap',
      html: `<div class="bl-map-pin" style="--pin-color:${color}">${pulse}<span class="bl-pin-dot"></span></div>`,
      iconSize: [28, 28],
      iconAnchor: [14, 14],
    });
  };

  const createOriginIcon = () =>
    L.divIcon({
      className: 'bl-user-pin-wrap',
      html: '<div class="bl-user-pin" title="Point de départ (déplaçable)"><span class="bl-user-core"></span></div>',
      iconSize: [26, 26],
      iconAnchor: [13, 13],
    });

  // UI nodes
  const searchForm = document.getElementById('map-search-form');
  const searchInput = document.getElementById('map-search-input');
  const toggleListBtn = document.getElementById('btn-toggle-list');
  const closeListBtn = document.getElementById('btn-close-list');
  const placesDrawer = document.getElementById('map-places-drawer');
  const listEl = document.getElementById('map-places-list');
  const countEl = document.getElementById('map-visible-count');
  const gpsStatusEl = document.getElementById('gps-status-pill');
  const geolocateBtn = document.getElementById('btn-geolocate');

  const routeCard = document.getElementById('route-summary-card');
  const routeOriginLabel = document.getElementById('route-origin-label');
  const routeDestName = document.getElementById('route-dest-name');
  const routeDistEl = document.getElementById('route-dist');
  const routeEtaEl = document.getElementById('route-eta');
  const routeStepsList = document.getElementById('route-steps-list');
  const routeExtLink = document.getElementById('route-ext-link');
  const routeDetailLink = document.getElementById('route-detail-link');
  const pickOriginBtn = document.getElementById('btn-pick-origin');

  const notifyRouteState = () => {
    window.dispatchEvent(
      new CustomEvent('bloodlink:route-changed', {
        detail: {
          origin: originPos ? { ...originPos } : null,
          destination: activeDest ? { ...activeDest } : null,
          routeProfile,
        },
      })
    );
  };

  // Public read-only bridge for the isolated mobile guidance module
  window.BloodLinkMap = {
    getState: () => ({
      origin: originPos ? { ...originPos } : null,
      destination: activeDest ? { ...activeDest } : null,
      routeProfile,
    }),
    setGpsOrigin: (lat, lng) => setOrigin(lat, lng, 'Ma position GPS', true),
  };

  const ensureOriginMarker = () => {
    if (!originMarker) {
      originMarker = L.marker([originPos.lat, originPos.lng], {
        icon: createOriginIcon(),
        draggable: true,
        zIndexOffset: 900,
      }).addTo(map);
      originMarker.bindTooltip('Point de départ (glissez pour modifier)', { direction: 'top', offset: [0, -10] });
      originMarker.on('dragend', () => {
        const ll = originMarker.getLatLng();
        setOrigin(ll.lat, ll.lng, 'Point choisi sur la carte', false);
      });
    } else {
      originMarker.setLatLng([originPos.lat, originPos.lng]);
    }
  };

  const setOrigin = (lat, lng, label, isGps = false) => {
    originPos = { lat, lng, label, isGps };
    ensureOriginMarker();
    if (gpsStatusEl) gpsStatusEl.textContent = `Départ : ${label}`;
    if (routeOriginLabel) {
      routeOriginLabel.textContent = isGps
        ? 'Depuis votre position GPS'
        : `Depuis ${label} (glissez le point bleu)`;
    }
    renderMarkersAndList();
    if (activeDest) {
      drawRouteTo(activeDest);
    } else {
      notifyRouteState();
    }
  };

  const requestGps = (centerMap = true) => {
    if (!('geolocation' in navigator)) {
      if (gpsStatusEl) gpsStatusEl.textContent = 'GPS non disponible sur ce navigateur';
      return;
    }
    geolocateBtn?.classList.add('is-loading');
    if (gpsStatusEl) gpsStatusEl.textContent = 'Localisation GPS…';
    navigator.geolocation.getCurrentPosition(
      (pos) => {
        geolocateBtn?.classList.remove('is-loading');
        geolocateBtn?.classList.add('is-active');
        setOrigin(pos.coords.latitude, pos.coords.longitude, 'Ma position GPS', true);
        if (centerMap && !activeDest) {
          map.flyTo([pos.coords.latitude, pos.coords.longitude], 14, { duration: 0.6 });
        }
      },
      () => {
        geolocateBtn?.classList.remove('is-loading');
        if (gpsStatusEl) gpsStatusEl.textContent = `GPS refusé · Départ : ${originPos.label}`;
      },
      { enableHighAccuracy: true, timeout: 4500, maximumAge: 15000 }
    );
  };

  const translateManeuver = (step) => {
    const type = step.maneuver?.type || '';
    const mod = step.maneuver?.modifier || '';
    const road = step.name ? ` sur ${step.name}` : '';
    const dist = formatDist(step.distance || 0);
    if (type === 'depart') return `Départ${road} (${dist})`;
    if (type === 'arrive') return 'Arrivée à destination';
    if (type === 'roundabout' || type === 'rotary') return `Rond-point${road} (${dist})`;
    const dirMap = {
      left: 'Tournez à gauche',
      right: 'Tournez à droite',
      'slight left': 'Serrez légèrement à gauche',
      'slight right': 'Serrez légèrement à droite',
      'sharp left': 'Tournez fortement à gauche',
      'sharp right': 'Tournez fortement à droite',
      straight: 'Continuez tout droit',
      uturn: 'Faites demi-tour',
    };
    return `${dirMap[mod] || 'Continuez'}${road} (${dist})`;
  };

  // Draws route immediately without blocking on geolocation prompt!
  const drawRouteTo = async (pt) => {
    activeDest = pt;
    ensureOriginMarker();
    placesDrawer.hidden = true;
    toggleListBtn?.setAttribute('aria-expanded', 'false');

    const gmapsUrl = `https://www.google.com/maps/dir/?api=1&origin=${originPos.lat},${originPos.lng}&destination=${pt.lat},${pt.lng}&travelmode=${routeProfile === 'foot' ? 'walking' : 'driving'}`;
    if (routeExtLink) routeExtLink.href = gmapsUrl;
    if (routeDetailLink) {
      if (pt.url) {
        routeDetailLink.href = pt.url;
        routeDetailLink.textContent = pt.url_label || 'Voir la fiche';
        routeDetailLink.hidden = false;
      } else {
        routeDetailLink.hidden = true;
      }
    }
    if (routeOriginLabel) {
      routeOriginLabel.textContent = originPos.isGps
        ? 'Depuis votre position GPS'
        : `Depuis ${originPos.label} (glissez le point bleu)`;
    }

    routeCard.hidden = false;
    routeDestName.textContent = pt.titre;
    routeEtaEl.textContent = '…';
    routeDistEl.textContent = 'Calcul…';
    routeStepsList.innerHTML = '<li>Calcul de l’itinéraire…</li>';
    notifyRouteState();

    if (routeAbortCtrl) routeAbortCtrl.abort();
    routeAbortCtrl = new AbortController();

    const osrmProfile = routeProfile === 'foot' ? 'foot' : 'driving';
    const url = `https://router.project-osrm.org/route/v1/${osrmProfile}/${originPos.lng},${originPos.lat};${pt.lng},${pt.lat}?overview=full&geometries=geojson&steps=true`;

    try {
      const res = await fetch(url, { signal: routeAbortCtrl.signal });
      const data = await res.json();
      if (!data.routes || !data.routes.length) throw new Error('no-route');
      const route = data.routes[0];
      if (routeLayer) map.removeLayer(routeLayer);
      routeLayer = L.geoJSON(route.geometry, {
        style: { color: '#be123c', weight: 5, opacity: 0.9 },
      }).addTo(map);
      map.fitBounds(routeLayer.getBounds(), { paddingTopLeft: [420, 90], paddingBottomRight: [40, 220], maxZoom: 15 });

      routeDistEl.textContent = formatDist(route.distance);
      // Public OSRM demo server uses car speeds even on /foot/; compute realistic 4.8 km/h walking duration for foot mode
      const durationSec = routeProfile === 'foot' ? Math.max(60, Math.round(route.distance / 1.33)) : route.duration;
      routeEtaEl.textContent = formatEta(durationSec);
      const steps = route.legs?.[0]?.steps || [];
      routeStepsList.innerHTML = steps
        .slice(0, 14)
        .map((st) => `<li>${escapeHtml(translateManeuver(st))}</li>`)
        .join('');
    } catch (err) {
      if (err?.name === 'AbortError') return;
      const dist = haversineMeters(originPos.lat, originPos.lng, pt.lat, pt.lng);
      const speed = routeProfile === 'foot' ? 1.35 : 10.5;
      if (routeLayer) map.removeLayer(routeLayer);
      routeLayer = L.polyline(
        [
          [originPos.lat, originPos.lng],
          [pt.lat, pt.lng],
        ],
        { color: '#be123c', weight: 4, dashArray: '8 8' }
      ).addTo(map);
      map.fitBounds(routeLayer.getBounds(), { paddingTopLeft: [420, 90], paddingBottomRight: [40, 220], maxZoom: 15 });
      routeDistEl.textContent = formatDist(dist);
      routeEtaEl.textContent = `~${formatEta(dist / speed)}`;
      routeStepsList.innerHTML = '<li>Trajet direct affiché sur la carte (serveur routier hors-ligne).</li>';
    }
  };

  const renderMarkersAndList = () => {
    const q = (searchInput?.value || '').trim().toLowerCase();
    markerLayer.clearLayers();
    markersByKey.clear();

    const filtered = allPoints.filter((pt) => {
      if (activeFilter !== 'all' && pt.type !== activeFilter) return false;
      if (q) {
        const hay = `${pt.titre} ${pt.ville} ${pt.adresse} ${pt.badge} ${pt.groupe || ''}`.toLowerCase();
        if (!hay.includes(q)) return false;
      }
      return true;
    });

    filtered.sort(
      (a, b) =>
        haversineMeters(originPos.lat, originPos.lng, a.lat, a.lng) -
        haversineMeters(originPos.lat, originPos.lng, b.lat, b.lng)
    );

    if (countEl) countEl.textContent = String(filtered.length);
    const bounds = [];

    listEl.innerHTML = '';
    if (!filtered.length) {
      listEl.innerHTML = '<p class="map-empty-note">Aucun établissement correspondant. Appuyez sur Entrée pour chercher cette adresse en Tunisie.</p>';
      return;
    }

    filtered.forEach((pt) => {
      const distStr = formatDist(haversineMeters(originPos.lat, originPos.lng, pt.lat, pt.lng));
      const m = L.marker([pt.lat, pt.lng], { icon: createPinIcon(pt) }).addTo(markerLayer);
      m.bindPopup(`
        <div class="bl-map-popup">
          <span class="bl-popup-badge">${escapeHtml(pt.badge)}</span>
          <strong>${escapeHtml(pt.titre)}</strong>
          <p>${escapeHtml(pt.ville)} · ${escapeHtml(pt.adresse)}</p>
          <small>${escapeHtml(pt.meta)}</small>
          <div class="bl-popup-actions">
            <button type="button" class="button button-primary button-small" data-popup-route="${escapeHtml(pt.key)}">Itinéraire</button>
            <a class="button button-outline button-small" href="${escapeHtml(pt.url)}">${escapeHtml(pt.url_label)}</a>
          </div>
        </div>
      `);
      m.on('popupopen', () => {
        const root = m.getPopup()?.getElement();
        root?.querySelector('[data-popup-route]')?.addEventListener('click', () => {
          m.closePopup();
          drawRouteTo(pt);
        });
      });
      markersByKey.set(pt.key, m);
      bounds.push([pt.lat, pt.lng]);

      const row = document.createElement('div');
      row.className = `map-result-item${pt.urgent ? ' is-urgent' : ''}`;
      row.innerHTML = `
        <button type="button" class="map-result-main" data-focus-pt>
          <span class="map-result-top">
            <small class="nav-type-tag tag-${escapeHtml(pt.type)}">${escapeHtml(pt.badge)}</small>
            <small class="map-result-dist">${escapeHtml(distStr)}</small>
          </span>
          <strong>${escapeHtml(pt.titre)}</strong>
          <span>${escapeHtml(pt.ville)} — ${escapeHtml(pt.adresse)}</span>
        </button>
        <button type="button" class="map-route-quick-btn" data-route-pt title="Calculer l’itinéraire">Itinéraire</button>
      `;
      row.querySelector('[data-focus-pt]')?.addEventListener('click', () => {
        placesDrawer.hidden = true;
        toggleListBtn?.setAttribute('aria-expanded', 'false');
        map.flyTo([pt.lat, pt.lng], 15, { duration: 0.45 });
        m.openPopup();
      });
      row.querySelector('[data-route-pt]')?.addEventListener('click', () => drawRouteTo(pt));
      listEl.appendChild(row);
    });

    if (bounds.length && !activeDest && !q) {
      map.fitBounds(bounds, { padding: [60, 60], maxZoom: 13 });
    }
  };

  // Picking custom starting point on the map (works cleanly on desktop without GPS)
  pickOriginBtn?.addEventListener('click', () => {
    pickingOriginOnMap = !pickingOriginOnMap;
    pickOriginBtn.classList.toggle('is-picking', pickingOriginOnMap);
    pickOriginBtn.textContent = pickingOriginOnMap
      ? 'Cliquez un point de départ sur la carte…'
      : 'Choisir départ sur la carte';
    mapEl.style.cursor = pickingOriginOnMap ? 'crosshair' : '';
  });

  map.on('click', (ev) => {
    if (pickingOriginOnMap) {
      pickingOriginOnMap = false;
      if (pickOriginBtn) {
        pickOriginBtn.classList.remove('is-picking');
        pickOriginBtn.textContent = 'Choisir départ sur la carte';
      }
      mapEl.style.cursor = '';
      setOrigin(ev.latlng.lat, ev.latlng.lng, 'Point choisi sur la carte', false);
      return;
    }
    if (!placesDrawer.hidden) {
      placesDrawer.hidden = true;
      toggleListBtn?.setAttribute('aria-expanded', 'false');
    }
  });

  // Search bar interactions & Nominatim geocoding fallback on Enter
  searchInput?.addEventListener('focus', () => {
    placesDrawer.hidden = false;
    toggleListBtn?.setAttribute('aria-expanded', 'true');
  });

  searchInput?.addEventListener('input', () => {
    placesDrawer.hidden = false;
    toggleListBtn?.setAttribute('aria-expanded', 'true');
    renderMarkersAndList();
  });

  searchForm?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const q = (searchInput?.value || '').trim();
    if (!q) return;
    const firstBtn = listEl.querySelector('[data-focus-pt]');
    if (firstBtn) {
      firstBtn.click();
      return;
    }
    try {
      const r = await fetch(
        `https://nominatim.openstreetmap.org/search?format=json&limit=1&countrycodes=tn&q=${encodeURIComponent(q)}&accept-language=fr`
      );
      const d = await r.json();
      if (Array.isArray(d) && d[0]) {
        const lat = parseFloat(d[0].lat);
        const lng = parseFloat(d[0].lon);
        placesDrawer.hidden = true;
        map.flyTo([lat, lng], 14, { duration: 0.5 });
      }
    } catch {}
  });

  toggleListBtn?.addEventListener('click', () => {
    const nextOpen = placesDrawer.hidden;
    placesDrawer.hidden = !nextOpen;
    toggleListBtn.setAttribute('aria-expanded', nextOpen ? 'true' : 'false');
  });

  closeListBtn?.addEventListener('click', () => {
    placesDrawer.hidden = true;
    toggleListBtn?.setAttribute('aria-expanded', 'false');
  });

  document.querySelectorAll('[data-map-filter]').forEach((btn) => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('[data-map-filter]').forEach((b) => b.classList.remove('active'));
      btn.classList.add('active');
      activeFilter = btn.dataset.mapFilter || 'all';
      renderMarkersAndList();
    });
  });

  document.querySelectorAll('[data-route-profile]').forEach((btn) => {
    btn.addEventListener('click', () => {
      routeProfile = btn.dataset.routeProfile || 'driving';
      document.querySelectorAll('[data-route-profile]').forEach((b) => b.classList.toggle('active', b === btn));
      if (activeDest) drawRouteTo(activeDest);
    });
  });

  geolocateBtn?.addEventListener('click', () => requestGps(true));

  document.getElementById('btn-clear-route')?.addEventListener('click', () => {
    if (routeAbortCtrl) routeAbortCtrl.abort();
    if (routeLayer) map.removeLayer(routeLayer);
    routeLayer = null;
    activeDest = null;
    routeCard.hidden = true;
    notifyRouteState();
  });

  ensureOriginMarker();
  renderMarkersAndList();
  setTimeout(() => map.invalidateSize(), 80);

  if (focusKey) {
    const target = allPoints.find((p) => p.key === focusKey);
    if (target) {
      drawRouteTo(target);
    }
  }
})();
