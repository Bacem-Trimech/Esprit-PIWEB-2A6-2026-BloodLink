(() => {
  const slotEl = document.getElementById('mobile-guidance-slot');
  const shellEl = document.querySelector('.map-fullscreen-shell');
  if (!slotEl || !shellEl) return;

  // Strict mobile capability gate: hidden on desktop (>768px fine pointer) so desktop maps never show sensor UI
  const isMobileSensorDevice = () => {
    const coarse = window.matchMedia?.('(pointer: coarse)').matches;
    const mobileViewport = window.matchMedia?.('(max-width: 768px)').matches;
    const mobileUA = /Android|iPhone|iPad|iPod|Mobile/i.test(navigator.userAgent || '');
    return Boolean((coarse || mobileViewport || mobileUA) && 'DeviceOrientationEvent' in window);
  };

  let overlayEl = null;
  let cameraStream = null;
  let cameraEnabled = true;
  let gyroListening = false;
  let sensorReceived = false;
  let smoothHeading = 0;
  let watchGpsId = null;
  let sensorTimer = null;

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

  const escapeHtml = (s) =>
    String(s || '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

  const stopCamera = () => {
    if (cameraStream) {
      cameraStream.getTracks().forEach((t) => t.stop());
      cameraStream = null;
    }
    const vid = overlayEl?.querySelector('#bl-ar-video');
    if (vid) vid.srcObject = null;
  };

  const closeGuidance = () => {
    clearTimeout(sensorTimer);
    stopCamera();
    if (gyroListening) {
      window.removeEventListener('deviceorientationabsolute', onOrientation, true);
      window.removeEventListener('deviceorientation', onOrientation, true);
      gyroListening = false;
    }
    if (watchGpsId !== null && 'geolocation' in navigator) {
      navigator.geolocation.clearWatch(watchGpsId);
      watchGpsId = null;
    }
    if (overlayEl) {
      overlayEl.remove();
      overlayEl = null;
    }
  };

  const updateHud = () => {
    if (!overlayEl) return;
    const state = window.BloodLinkMap?.getState?.();
    const dest = state?.destination;
    const origin = state?.origin || { lat: 36.8065, lng: 10.1815 };
    if (!dest) {
      closeGuidance();
      return;
    }

    const dist = haversineMeters(origin.lat, origin.lng, dest.lat, dest.lng);
    const bearing = computeBearing(origin.lat, origin.lng, dest.lat, dest.lng);
    const heading = sensorReceived ? smoothHeading : 0;
    const rel = (bearing - heading + 360) % 360;

    const rotor = overlayEl.querySelector('#bl-ar-arrow-rotor');
    const distNode = overlayEl.querySelector('#bl-ar-dist');
    const dirNode = overlayEl.querySelector('#bl-ar-dir');
    const capNode = overlayEl.querySelector('#bl-ar-cap');

    if (rotor) {
      rotor.style.transform = `perspective(380px) rotateX(28deg) rotateZ(${Math.round(rel)}deg)`;
    }
    if (distNode) distNode.textContent = formatDist(dist);
    if (capNode) capNode.textContent = `Cap ${Math.round(bearing)}° (${cardinalLabel(bearing)})`;

    if (!dirNode) return;
    if (dist < 25) {
      dirNode.textContent = 'Vous êtes arrivé à destination';
    } else if (rel <= 25 || rel >= 335) {
      dirNode.textContent = 'Continuez tout droit';
    } else if (rel > 25 && rel < 155) {
      dirNode.textContent = `Tournez à droite (${Math.round(rel)}°)`;
    } else if (rel >= 155 && rel <= 205) {
      dirNode.textContent = 'Demi-tour — derrière vous';
    } else {
      dirNode.textContent = `Tournez à gauche (${Math.round(360 - rel)}°)`;
    }
  };

  function onOrientation(ev) {
    let heading = null;
    if (typeof ev.webkitCompassHeading === 'number' && !Number.isNaN(ev.webkitCompassHeading)) {
      heading = ev.webkitCompassHeading;
    } else if (typeof ev.alpha === 'number' && !Number.isNaN(ev.alpha)) {
      heading = (360 - ev.alpha) % 360;
    }
    if (heading === null) return;

    sensorReceived = true;
    const statusBadge = overlayEl?.querySelector('#bl-ar-sensor-status');
    if (statusBadge) statusBadge.textContent = 'Capteurs mobiles actifs';

    const diff = ((heading - smoothHeading + 540) % 360) - 180;
    smoothHeading = (smoothHeading + diff * 0.25 + 360) % 360;
    updateHud();
  }

  const startCameraFeed = async () => {
    const vid = overlayEl?.querySelector('#bl-ar-video');
    const camBtn = overlayEl?.querySelector('#btn-ar-cam-toggle');
    if (!vid || !navigator.mediaDevices?.getUserMedia) {
      if (camBtn) camBtn.hidden = true;
      return;
    }
    try {
      cameraStream = await navigator.mediaDevices.getUserMedia({
        video: { facingMode: { ideal: 'environment' }, width: { ideal: 1280 }, height: { ideal: 720 } },
        audio: false,
      });
      vid.srcObject = cameraStream;
      vid.hidden = false;
      await vid.play();
      cameraEnabled = true;
      if (camBtn) camBtn.textContent = 'Caméra : Oui';
    } catch {
      cameraEnabled = false;
      vid.hidden = true;
      if (camBtn) camBtn.textContent = 'Caméra indisponible (mode boussole)';
    }
  };

  const openGuidance = async () => {
    const state = window.BloodLinkMap?.getState?.();
    const dest = state?.destination;
    if (!dest) return;

    closeGuidance();
    overlayEl = document.createElement('div');
    overlayEl.id = 'bl-mobile-ar-overlay';
    overlayEl.className = 'bl-mobile-ar-overlay';

    if (!window.isSecureContext) {
      overlayEl.innerHTML = `
        <div class="bl-ar-fallback-box">
          <h3>Connexion HTTPS requise</h3>
          <p>Le guidage par caméra en direct et boussole/gyroscope mobile nécessite une connexion sécurisée HTTPS pour accéder aux capteurs du téléphone.</p>
          <button type="button" class="button button-primary" data-ar-close>Retour à la carte 2D</button>
        </div>
      `;
      shellEl.appendChild(overlayEl);
      overlayEl.querySelector('[data-ar-close]')?.addEventListener('click', closeGuidance);
      return;
    }

    overlayEl.innerHTML = `
      <video id="bl-ar-video" class="bl-ar-video" autoplay playsinline muted hidden></video>
      <div class="bl-ar-scrim"></div>
      <header class="bl-ar-topbar">
        <div class="bl-ar-dest-meta">
          <small id="bl-ar-sensor-status">Initialisation des capteurs…</small>
          <strong>${escapeHtml(dest.titre)}</strong>
        </div>
        <div class="bl-ar-top-actions">
          <button type="button" class="bl-ar-pill-btn" id="btn-ar-cam-toggle">Caméra : Oui</button>
          <button type="button" class="bl-ar-close-btn" data-ar-close>Retour à la carte</button>
        </div>
      </header>

      <div class="bl-ar-center">
        <div class="bl-ar-compass-ring">
          <div class="bl-ar-arrow-rotor" id="bl-ar-arrow-rotor" aria-hidden="true">
            <svg viewBox="0 0 96 96" width="88" height="88">
              <polygon points="48,8 74,78 48,62 22,78" fill="#e11d48" stroke="#ffffff" stroke-width="3" stroke-linejoin="round"/>
            </svg>
          </div>
        </div>
      </div>

      <footer class="bl-ar-bottom">
        <strong id="bl-ar-dist">-- m</strong>
        <span id="bl-ar-dir">Calcul de l’orientation…</span>
        <small id="bl-ar-cap">Cap --°</small>
      </footer>
    `;
    shellEl.appendChild(overlayEl);

    overlayEl.querySelector('[data-ar-close]')?.addEventListener('click', closeGuidance);
    overlayEl.querySelector('#btn-ar-cam-toggle')?.addEventListener('click', async (e) => {
      const btn = e.currentTarget;
      const vid = overlayEl?.querySelector('#bl-ar-video');
      if (cameraEnabled) {
        stopCamera();
        cameraEnabled = false;
        if (vid) vid.hidden = true;
        btn.textContent = 'Caméra : Non';
      } else {
        await startCameraFeed();
      }
    });

    sensorReceived = false;
    updateHud();

    // 1. Request mobile orientation sensors inside user gesture
    try {
      if (typeof DeviceOrientationEvent !== 'undefined' && typeof DeviceOrientationEvent.requestPermission === 'function') {
        const perm = await DeviceOrientationEvent.requestPermission();
        if (perm !== 'granted') throw new Error('orientation-denied');
      }
      window.addEventListener('deviceorientationabsolute', onOrientation, true);
      window.addEventListener('deviceorientation', onOrientation, true);
      gyroListening = true;
      sensorTimer = setTimeout(() => {
        if (!sensorReceived && overlayEl) {
          const st = overlayEl.querySelector('#bl-ar-sensor-status');
          if (st) st.textContent = 'Gyroscope non détecté — pointez le téléphone vers le Nord';
        }
      }, 1800);
    } catch {
      const st = overlayEl?.querySelector('#bl-ar-sensor-status');
      if (st) st.textContent = 'Autorisation boussole refusée — retournez sur la carte 2D';
    }

    // 2. Start optional live camera background
    await startCameraFeed();

    // 3. Watch live mobile GPS while guidance overlay is open
    if ('geolocation' in navigator) {
      watchGpsId = navigator.geolocation.watchPosition(
        (pos) => {
          window.BloodLinkMap?.setGpsOrigin?.(pos.coords.latitude, pos.coords.longitude);
          updateHud();
        },
        () => {},
        { enableHighAccuracy: true, maximumAge: 3000, timeout: 8000 }
      );
    }
  };

  const renderMobileToggle = () => {
    const state = window.BloodLinkMap?.getState?.();
    const hasDest = Boolean(state?.destination);
    if (!hasDest || !isMobileSensorDevice()) {
      slotEl.hidden = true;
      slotEl.innerHTML = '';
      if (!hasDest) closeGuidance();
      return;
    }

    slotEl.hidden = false;
    if (!slotEl.querySelector('#btn-toggle-mobile-ar')) {
      slotEl.innerHTML = `
        <button type="button" class="map-mobile-ar-btn" id="btn-toggle-mobile-ar">
          <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="3 11 22 2 13 21 11 13 3 11"/></svg>
          <span>Guidage caméra &amp; boussole (Mobile)</span>
        </button>
      `;
      slotEl.querySelector('#btn-toggle-mobile-ar')?.addEventListener('click', openGuidance);
    }
  };

  window.addEventListener('bloodlink:route-changed', renderMobileToggle);
  window.addEventListener('resize', renderMobileToggle);
  renderMobileToggle();
})();
