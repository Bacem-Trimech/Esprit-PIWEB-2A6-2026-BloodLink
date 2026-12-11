(() => {
  const dataNode = document.getElementById('bloodlink-map-data');
  const mapEl = document.getElementById('bloodlink-map');
  if (!dataNode || !mapEl || typeof L === 'undefined') return;

  const payload = JSON.parse(dataNode.textContent || '{}');
  const allPoints = Array.isArray(payload.points) ? payload.points : [];
  const focusKey = payload.focus || '';

  const map = L.map(mapEl, { zoomControl: true }).setView([36.8065, 10.1815], 11);
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 19,
    attribution: '&copy; OpenStreetMap',
  }).addTo(map);

  const markerLayer = L.layerGroup().addTo(map);
  const markersByKey = new Map();
  let userPos = null; // { lat, lng }
  let userMarker = null;
  let routeLayer = null;
  let activeDest = null;
  let routeProfile = 'foot';
  let activeFilter = 'all';

  // Compass / Gyroscope state
  let gyroActive = false;
  let gyroReceived = false;
  let smoothHeading = 0;
  let manualHeading = 0;
  let gyroCheckTimer = null;

  const TYPE_COLORS = {
    collecte: '#e11d48',
    sos: '#dc2626',
    hopital: '#2563eb',
    pharmacie: '#059669',
    laboratoire: '#7c3aed',
  };

  const toRad = (deg) => (deg * Math.PI) / 180;
  const toDeg = (rad) => (rad * 180) / Math.PI;

  const haversineMeters = (lat1, lng1, lat2, lng2) => {
    const R = 6371000;
    const dLat = toRad(lat2 - lat1);
    const dLng = toRad(lng2 - lng1);
    const a =
      Math.sin(dLat / 2) ** 2 +
      Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) * Math.sin(dLng / 2) ** 2;
    return R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
  };

  const computeBearing = (lat1, lng1, lat2, lng2) => {
    const y = Math.sin(toRad(lng2 - lng1)) * Math.cos(toRad(lat2));
    const x =
      Math.cos(toRad(lat1)) * Math.sin(toRad(lat2)) -
      Math.sin(toRad(lat1)) * Math.cos(toRad(lat2)) * Math.cos(toRad(lng2 - lng1));
    return (toDeg(Math.atan2(y, x)) + 360) % 360;
  };

  const cardinalLabel = (deg) => {
    const dirs = ['Nord', 'Nord-Est', 'Est', 'Sud-Est', 'Sud', 'Sud-Ouest', 'Ouest', 'Nord-Ouest'];
    return dirs[Math.round(((deg % 360) / 45)) % 8];
  };

  const formatDist = (m) => (m >= 1000 ? `${(m / 1000).toFixed(2)} km` : `${Math.round(m)} m`);
  const formatEta = (sec) => {
    const mins = Math.max(1, Math.round(sec / 60));
    return mins >= 60 ? `${Math.floor(mins / 60)} h ${mins % 60} min` : `${mins} min`;
  };

  const createPinIcon = (pt) => {
    const color = TYPE_COLORS[pt.type] || '#4f46e5';
    const pulse = pt.urgent ? '<span class="bl-pin-pulse"></span>' : '';
    return L.divIcon({
      className: 'bl-map-pin-wrap',
      html: `<div class="bl-map-pin" style="--pin-color:${color}">${pulse}<span class="bl-pin-dot"></span></div>`,
      iconSize: [28, 28],
      iconAnchor: [14, 14],
    });
  };

  const createUserIcon = () =>
    L.divIcon({
      className: 'bl-user-pin-wrap',
      html: `<div class="bl-user-pin" id="map-user-arrow"><span class="bl-user-cone"></span><span class="bl-user-core"></span></div>`,
      iconSize: [34, 34],
      iconAnchor: [17, 17],
    });

  const escapeHtml = (s) =>
    String(s || '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

  const gpsStatusEl = document.getElementById('gps-status-pill');
  const listEl = document.getElementById('map-places-list');
  const countEl = document.getElementById('map-visible-count');
  const searchInput = document.getElementById('map-search-input');

  const routeCard = document.getElementById('route-summary-card');
  const routeDestName = document.getElementById('route-dest-name');
  const routeDistEl = document.getElementById('route-dist');
  const routeEtaEl = document.getElementById('route-eta');
  const routeStepsList = document.getElementById('route-steps-list');
  const routeExtLink = document.getElementById('route-ext-link');

  const compassHud = document.getElementById('compass-hud');
  const compassSensorBadge = document.getElementById('compass-sensor-badge');
  const compassDestTitle = document.getElementById('compass-dest-title');
  const compassRotor = document.getElementById('compass-arrow-rotor');
  const compassDistEl = document.getElementById('compass-distance');
  const compassDirText = document.getElementById('compass-direction-text');
  const compassBearingDetail = document.getElementById('compass-bearing-detail');
  const manualFallbackEl = document.getElementById('compass-manual-fallback');
  const manualSlider = document.getElementById('manual-heading-slider');
  const manualHeadingVal = document.getElementById('manual-heading-val');
  const btnOpenGmaps = document.getElementById('btn-open-gmaps');
  const btnEnableGyro = document.getElementById('btn-enable-gyro');

  const updateUserMarker = (lat, lng) => {
    userPos = { lat, lng };
    if (!userMarker) {
      userMarker = L.marker([lat, lng], { icon: createUserIcon(), zIndexOffset: 900 }).addTo(map);
      userMarker.bindPopup('<strong>Votre position actuelle</strong>');
    } else {
      userMarker.setLatLng([lat, lng]);
    }
    if (gpsStatusEl) gpsStatusEl.textContent = 'GPS actif';
    if (activeDest && !compassHud.hidden) updateCompassVisual();
  };

  const requestGps = (centerMap = true) =>
    new Promise((resolve) => {
      if (!('geolocation' in navigator)) {
        if (gpsStatusEl) gpsStatusEl.textContent = 'GPS indisponible';
        resolve(null);
        return;
      }
      if (gpsStatusEl) gpsStatusEl.textContent = 'Localisation…';
      navigator.geolocation.getCurrentPosition(
        (pos) => {
          updateUserMarker(pos.coords.latitude, pos.coords.longitude);
          if (centerMap) map.setView([pos.coords.latitude, pos.coords.longitude], 14);
          renderList();
          resolve(userPos);
        },
        () => {
          if (gpsStatusEl) gpsStatusEl.textContent = 'Position par défaut (Tunis)';
          if (!userPos) updateUserMarker(36.8065, 10.1815);
          resolve(userPos);
        },
        { enableHighAccuracy: true, timeout: 7000, maximumAge: 10000 }
      );
    });

  if ('geolocation' in navigator) {
    navigator.geolocation.watchPosition(
      (pos) => updateUserMarker(pos.coords.latitude, pos.coords.longitude),
      () => {},
      { enableHighAccuracy: true, maximumAge: 4000, timeout: 10000 }
    );
  }

  const translateManeuver = (step) => {
    const type = step.maneuver?.type || '';
    const mod = step.maneuver?.modifier || '';
    const road = step.name ? ` sur ${step.name}` : '';
    const dist = formatDist(step.distance || 0);
    if (type === 'depart') return `Départ${road} (${dist})`;
    if (type === 'arrive') return `Vous êtes arrivé à destination`;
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
    const verb = dirMap[mod] || 'Continuez';
    return `${verb}${road} (${dist})`;
  };

  const drawRouteTo = async (pt, openCompass = false) => {
    activeDest = pt;
    const origin = userPos || (await requestGps(false)) || { lat: 36.8065, lng: 10.1815 };

    const gmapsUrl = `https://www.google.com/maps/dir/?api=1&destination=${pt.lat},${pt.lng}&travelmode=${routeProfile === 'foot' ? 'walking' : 'driving'}`;
    if (routeExtLink) routeExtLink.href = gmapsUrl;
    if (btnOpenGmaps) btnOpenGmaps.href = gmapsUrl;

    routeCard.hidden = false;
    routeDestName.textContent = pt.titre;
    routeStepsList.innerHTML = '<li>Calcul de l’itinéraire OSRM…</li>';

    const url = `https://router.project-osrm.org/route/v1/${routeProfile}/${origin.lng},${origin.lat};${pt.lng},${pt.lat}?overview=full&geometries=geojson&steps=true`;
    try {
      const res = await fetch(url);
      const data = await res.json();
      if (!data.routes || !data.routes.length) throw new Error('no-route');
      const route = data.routes[0];
      if (routeLayer) map.removeLayer(routeLayer);
      routeLayer = L.geoJSON(route.geometry, {
        style: { color: '#4f46e5', weight: 5, opacity: 0.9 },
      }).addTo(map);
      map.fitBounds(routeLayer.getBounds(), { padding: [46, 46] });

      routeDistEl.textContent = formatDist(route.distance);
      routeEtaEl.textContent = formatEta(route.duration);
      const steps = route.legs?.[0]?.steps || [];
      routeStepsList.innerHTML = steps
        .slice(0, 12)
        .map((st) => `<li>${escapeHtml(translateManeuver(st))}</li>`)
        .join('');
    } catch {
      const dist = haversineMeters(origin.lat, origin.lng, pt.lat, pt.lng);
      const speed = routeProfile === 'foot' ? 1.35 : 11.0;
      if (routeLayer) map.removeLayer(routeLayer);
      routeLayer = L.polyline(
        [
          [origin.lat, origin.lng],
          [pt.lat, pt.lng],
        ],
        { color: '#e11d48', weight: 4, dashArray: '8 8' }
      ).addTo(map);
      map.fitBounds(routeLayer.getBounds(), { padding: [46, 46] });
      routeDistEl.textContent = formatDist(dist);
      routeEtaEl.textContent = formatEta(dist / speed);
      const bearing = computeBearing(origin.lat, origin.lng, pt.lat, pt.lng);
      routeStepsList.innerHTML = `<li>Direction directe : cap ${Math.round(bearing)}° (${cardinalLabel(bearing)}) — utilisez la boussole ci-dessus ou Google Maps.</li>`;
    }

    if (openCompass) openCompassHud();
  };

  const updateCompassVisual = () => {
    if (!activeDest) return;
    const origin = userPos || { lat: 36.8065, lng: 10.1815 };
    const dist = haversineMeters(origin.lat, origin.lng, activeDest.lat, activeDest.lng);
    const bearing = computeBearing(origin.lat, origin.lng, activeDest.lat, activeDest.lng);
    const currentHeading = gyroReceived ? smoothHeading : manualHeading;
    const rel = (bearing - currentHeading + 360) % 360;

    compassDistEl.textContent = formatDist(dist);
    compassBearingDetail.textContent = `Cap destination : ${Math.round(bearing)}° (${cardinalLabel(bearing)})`;
    if (compassRotor) compassRotor.style.transform = `rotate(${Math.round(rel)}deg)`;

    const userArrow = document.getElementById('map-user-arrow');
    if (userArrow) userArrow.style.transform = `rotate(${Math.round(currentHeading)}deg)`;

    if (dist < 25) {
      compassDirText.textContent = 'Vous êtes arrivé !';
    } else if (rel <= 25 || rel >= 335) {
      compassDirText.textContent = 'Tout droit devant vous';
    } else if (rel > 25 && rel < 155) {
      compassDirText.textContent = `Tournez à droite (${Math.round(rel)}°)`;
    } else if (rel >= 155 && rel <= 205) {
      compassDirText.textContent = 'Demi-tour — derrière vous';
    } else {
      compassDirText.textContent = `Tournez à gauche (${Math.round(360 - rel)}°)`;
    }
  };

  const handleOrientation = (ev) => {
    let heading = null;
    if (typeof ev.webkitCompassHeading === 'number' && !Number.isNaN(ev.webkitCompassHeading)) {
      heading = ev.webkitCompassHeading;
    } else if (typeof ev.alpha === 'number' && !Number.isNaN(ev.alpha)) {
      heading = (360 - ev.alpha) % 360;
    }
    if (heading === null) return;

    gyroReceived = true;
    manualFallbackEl.hidden = true;
    compassSensorBadge.textContent = 'GYROSCOPE & BOUSSOLE ACTIFS';
    // Low-pass smoothing across 0/360 wrap
    let diff = ((heading - smoothHeading + 540) % 360) - 180;
    smoothHeading = (smoothHeading + diff * 0.25 + 360) % 360;
    updateCompassVisual();
  };

  const startGyroscope = async () => {
    gyroReceived = false;
    clearTimeout(gyroCheckTimer);
    try {
      if (typeof DeviceOrientationEvent !== 'undefined' && typeof DeviceOrientationEvent.requestPermission === 'function') {
        const perm = await DeviceOrientationEvent.requestPermission();
        if (perm !== 'granted') throw new Error('denied');
      }
      window.addEventListener('deviceorientationabsolute', handleOrientation, true);
      window.addEventListener('deviceorientation', handleOrientation, true);
      gyroActive = true;
      compassSensorBadge.textContent = 'CALIBRATION DU GYROSCOPE…';
      gyroCheckTimer = setTimeout(() => {
        if (!gyroReceived) {
          compassSensorBadge.textContent = 'MODE BOUSSOLE MANUELLE (SANS GYROSCOPE)';
          manualFallbackEl.hidden = false;
          updateCompassVisual();
        }
      }, 1500);
    } catch {
      compassSensorBadge.textContent = 'MODE BOUSSOLE MANUELLE (SANS GYROSCOPE)';
      manualFallbackEl.hidden = false;
      updateCompassVisual();
    }
  };

  const openCompassHud = () => {
    if (!activeDest) return;
    compassDestTitle.textContent = activeDest.titre;
    compassHud.hidden = false;
    updateCompassVisual();
    startGyroscope();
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

    if (userPos) {
      filtered.sort(
        (a, b) =>
          haversineMeters(userPos.lat, userPos.lng, a.lat, a.lng) -
          haversineMeters(userPos.lat, userPos.lng, b.lat, b.lng)
      );
    }

    if (countEl) countEl.textContent = String(filtered.length);
    const bounds = [];

    listEl.innerHTML = '';
    if (!filtered.length) {
      listEl.innerHTML = '<div class="empty-state"><p>Aucun point ne correspond à votre filtre.</p></div>';
      return;
    }

    filtered.forEach((pt) => {
      const m = L.marker([pt.lat, pt.lng], { icon: createPinIcon(pt) }).addTo(markerLayer);
      m.bindPopup(`
        <div class="bl-map-popup">
          <span class="bl-popup-badge">${escapeHtml(pt.badge)}</span>
          <strong>${escapeHtml(pt.titre)}</strong>
          <p>${escapeHtml(pt.ville)} · ${escapeHtml(pt.adresse)}</p>
          <small>${escapeHtml(pt.meta)}</small>
          <div class="bl-popup-actions">
            <button type="button" class="button button-primary button-small" data-popup-route="${escapeHtml(pt.key)}">Itinéraire</button>
            <button type="button" class="button button-outline button-small" data-popup-compass="${escapeHtml(pt.key)}">🧭 Boussole</button>
            <a class="button button-quiet button-small" href="${escapeHtml(pt.url)}">${escapeHtml(pt.url_label)}</a>
          </div>
        </div>
      `);
      m.on('popupopen', () => {
        const root = m.getPopup()?.getElement();
        root?.querySelector('[data-popup-route]')?.addEventListener('click', () => drawRouteTo(pt, false));
        root?.querySelector('[data-popup-compass]')?.addEventListener('click', () => drawRouteTo(pt, true));
      });
      markersByKey.set(pt.key, m);
      bounds.push([pt.lat, pt.lng]);

      const distBadge = userPos
        ? `<span class="nav-dist-pill">${formatDist(haversineMeters(userPos.lat, userPos.lng, pt.lat, pt.lng))}</span>`
        : '';

      const item = document.createElement('article');
      item.className = `nav-place-item${pt.urgent ? ' is-urgent' : ''}`;
      item.innerHTML = `
        <div class="nav-place-top">
          <span class="nav-type-tag tag-${escapeHtml(pt.type)}">${escapeHtml(pt.badge)}</span>
          ${distBadge}
        </div>
        <h4>${escapeHtml(pt.titre)}</h4>
        <p class="muted">${escapeHtml(pt.ville)} · ${escapeHtml(pt.adresse)}</p>
        <div class="nav-place-actions">
          <button type="button" class="button button-primary button-small" data-go-route>Itinéraire</button>
          <button type="button" class="button button-outline button-small" data-go-compass>🧭 Boussole</button>
          <a class="button button-quiet button-small" href="${escapeHtml(pt.url)}">Détails</a>
        </div>
      `;
      item.querySelector('[data-go-route]')?.addEventListener('click', () => {
        map.setView([pt.lat, pt.lng], 14);
        m.openPopup();
        drawRouteTo(pt, false);
      });
      item.querySelector('[data-go-compass]')?.addEventListener('click', () => drawRouteTo(pt, true));
      listEl.appendChild(item);
    });

    if (bounds.length && !activeDest) {
      map.fitBounds(bounds, { padding: [36, 36], maxZoom: 13 });
    }
  };

  const renderList = renderMarkersAndList;

  // Toolbar bindings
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
      routeProfile = btn.dataset.routeProfile || 'foot';
      document.querySelectorAll('[data-route-profile]').forEach((b) => {
        b.classList.toggle('button-primary', b === btn);
        b.classList.toggle('button-quiet', b !== btn);
      });
      if (activeDest) drawRouteTo(activeDest, false);
    });
  });

  searchInput?.addEventListener('input', renderMarkersAndList);
  document.getElementById('btn-geolocate')?.addEventListener('click', () => requestGps(true));
  document.getElementById('btn-open-compass')?.addEventListener('click', openCompassHud);
  btnEnableGyro?.addEventListener('click', startGyroscope);
  document.getElementById('btn-close-compass')?.addEventListener('click', () => {
    compassHud.hidden = true;
    if (gyroActive) {
      window.removeEventListener('deviceorientationabsolute', handleOrientation, true);
      window.removeEventListener('deviceorientation', handleOrientation, true);
      gyroActive = false;
    }
  });
  document.getElementById('btn-clear-route')?.addEventListener('click', () => {
    if (routeLayer) map.removeLayer(routeLayer);
    routeLayer = null;
    activeDest = null;
    routeCard.hidden = true;
    compassHud.hidden = true;
  });
  manualSlider?.addEventListener('input', () => {
    manualHeading = Number(manualSlider.value) || 0;
    if (manualHeadingVal) manualHeadingVal.textContent = `${manualHeading}° (${cardinalLabel(manualHeading)})`;
    updateCompassVisual();
  });

  renderMarkersAndList();

  // Focus direct depuis un bouton "Itinéraire" d'une collecte ou d'une alerte SOS
  if (focusKey) {
    const target = allPoints.find((p) => p.key === focusKey);
    if (target) {
      const m = markersByKey.get(focusKey);
      map.setView([target.lat, target.lng], 14);
      m?.openPopup();
      drawRouteTo(target, false);
    }
  }
})();
