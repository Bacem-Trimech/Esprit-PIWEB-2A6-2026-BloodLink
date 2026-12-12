(() => {
  const ensureLeaflet = () =>
    new Promise((resolve, reject) => {
      if (window.L) return resolve(window.L);
      if (!document.querySelector('link[href*="leaflet.css"]')) {
        const lk = document.createElement('link');
        lk.rel = 'stylesheet';
        lk.href = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css';
        document.head.appendChild(lk);
      }
      const s = document.createElement('script');
      s.src = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js';
      s.onload = () => resolve(window.L);
      s.onerror = () => reject(new Error('Leaflet indisponible'));
      document.head.appendChild(s);
    });

  const revealSosCustomInputs = () => {
    const sosEtab = document.querySelector('#sos-etab, [data-sos-etab-select]');
    if (sosEtab && sosEtab.value !== 'autre') {
      sosEtab.value = 'autre';
      sosEtab.dispatchEvent(new Event('change', { bubbles: true }));
    }
    document.querySelectorAll('[data-sos-custom-wrap]').forEach((el) => {
      el.hidden = false;
    });
  };

  window.bloodlinkInitPinPickers = () => {
    document.querySelectorAll('[data-pin-picker]').forEach((wrap) => {
      if (wrap.dataset.ppBound) return;
      wrap.dataset.ppBound = '1';
      const toggleBtn = wrap.querySelector('[data-pp-toggle]');
      const canvas = wrap.querySelector('[data-pp-map]');
      const status = wrap.querySelector('[data-pp-status]');
      const villeSel = wrap.dataset.villeTarget;
      const addrSel = wrap.dataset.addrTarget;
      let map = null;
      let pin = null;

      toggleBtn?.addEventListener('click', async () => {
        if (!canvas) return;
        canvas.hidden = !canvas.hidden;
        if (canvas.hidden) return;
        if (map) {
          setTimeout(() => map.invalidateSize(), 100);
          return;
        }
        try {
          const L = await ensureLeaflet();
          map = L.map(canvas).setView([36.8065, 10.1815], 11);
          L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OSM' }).addTo(map);
          map.on('click', async (e) => {
            const { lat, lng } = e.latlng;
            if (!pin) pin = L.marker([lat, lng]).addTo(map);
            else pin.setLatLng([lat, lng]);
            revealSosCustomInputs();
            const vInp = villeSel ? document.querySelector(villeSel) : null;
            const aInp = addrSel ? document.querySelector(addrSel) : null;
            if (status) status.textContent = `Point choisi (${lat.toFixed(4)}, ${lng.toFixed(4)}) — recherche de l’adresse…`;
            try {
              const r = await fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lng}&accept-language=fr`);
              const d = await r.json();
              const a = d.address || {};
              const ville = a.city || a.town || a.village || a.state || 'Tunis';
              const road = [a.amenity || a.hospital || a.road || a.suburb, a.postcode].filter(Boolean).join(', ') || d.display_name?.slice(0, 120) || `Position GPS (${lat.toFixed(4)}, ${lng.toFixed(4)})`;
              if (vInp) {
                vInp.value = ville;
                vInp.dispatchEvent(new Event('input', { bubbles: true }));
              }
              if (aInp && road) {
                aInp.value = road;
                aInp.dispatchEvent(new Event('input', { bubbles: true }));
              }
              if (status) status.textContent = `Adresse remplie : ${road} (${ville})`;
            } catch {
              if (vInp && !vInp.value) vInp.value = 'Tunis';
              if (aInp && !aInp.value) aInp.value = `Position GPS (${lat.toFixed(4)}, ${lng.toFixed(4)})`;
              if (status) status.textContent = `Coordonnées sélectionnées : ${lat.toFixed(4)}, ${lng.toFixed(4)}`;
            }
          });
        } catch {
          if (status) status.textContent = 'Carte indisponible hors-ligne.';
        }
      });
    });
  };

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', window.bloodlinkInitPinPickers);
  else window.bloodlinkInitPinPickers();
})();
