(() => {
  let deferredInstallPrompt = null;

  const registerSW = () => {
    if (!('serviceWorker' in navigator)) return;
    navigator.serviceWorker.register('./sw.js').catch(() => {});
  };

  const ensureNetBanner = () => {
    let el = document.getElementById('bl-offline-banner');
    if (!el) {
      el = document.createElement('div');
      el.id = 'bl-offline-banner';
      el.className = 'bl-offline-banner';
      el.setAttribute('role', 'status');
      el.hidden = true;
      document.body.appendChild(el);
    }
    return el;
  };

  const updateNetworkState = (justRestored = false) => {
    const banner = ensureNetBanner();
    if (!navigator.onLine) {
      banner.className = 'bl-offline-banner is-offline';
      banner.innerHTML = '<span><strong>Mode hors-ligne</strong> · Votre carte QR et vos pages récentes restent accessibles.</span> <a href="index.php?page=mon-qr">Ma carte QR</a>';
      banner.hidden = false;
    } else if (justRestored) {
      banner.className = 'bl-offline-banner is-online';
      banner.textContent = 'Connexion rétablie — synchronisation temps réel active.';
      banner.hidden = false;
      setTimeout(() => { banner.hidden = true; }, 3500);
    } else {
      banner.hidden = true;
    }
  };

  const showInstallBanner = () => {
    if (!deferredInstallPrompt || sessionStorage.getItem('bl_pwa_dismissed') === '1') return;
    let bar = document.getElementById('bl-pwa-install-pill');
    if (bar) return;
    bar = document.createElement('div');
    bar.id = 'bl-pwa-install-pill';
    bar.className = 'bl-pwa-install-pill';
    bar.innerHTML = `
      <span><strong>Installer BloodLink</strong> sur votre appareil</span>
      <button type="button" class="button button-primary button-small" data-pwa-go>Installer</button>
      <button type="button" class="bl-live-close" data-pwa-close aria-label="Fermer">✕</button>
    `;
    bar.querySelector('[data-pwa-go]')?.addEventListener('click', async () => {
      if (!deferredInstallPrompt) return;
      deferredInstallPrompt.prompt();
      try { await deferredInstallPrompt.userChoice; } catch {}
      deferredInstallPrompt = null;
      bar.remove();
    });
    bar.querySelector('[data-pwa-close]')?.addEventListener('click', () => {
      sessionStorage.setItem('bl_pwa_dismissed', '1');
      bar.remove();
    });
    document.body.appendChild(bar);
  };

  window.addEventListener('beforeinstallprompt', (e) => {
    e.preventDefault();
    deferredInstallPrompt = e;
    showInstallBanner();
  });

  window.addEventListener('appinstalled', () => {
    deferredInstallPrompt = null;
    document.getElementById('bl-pwa-install-pill')?.remove();
  });

  window.addEventListener('offline', () => updateNetworkState(false));
  window.addEventListener('online', () => updateNetworkState(true));

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => {
      registerSW();
      updateNetworkState(false);
    });
  } else {
    registerSW();
    updateNetworkState(false);
  }
})();
