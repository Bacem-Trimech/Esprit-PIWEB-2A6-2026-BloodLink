(() => {
  if (typeof window.EventSource === 'undefined') return;

  const STORAGE_KEY = 'bloodlink_sse_last_id';
  let source = null;

  const ensureStack = () => {
    let stack = document.getElementById('bl-live-toast-stack');
    if (!stack) {
      stack = document.createElement('div');
      stack.id = 'bl-live-toast-stack';
      stack.className = 'bl-live-toast-stack';
      stack.setAttribute('aria-live', 'polite');
      document.body.appendChild(stack);
    }
    return stack;
  };

  const escapeHtml = (s) =>
    String(s || '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

  const showLiveToast = (ev) => {
    const stack = ensureStack();
    const card = document.createElement('div');
    const isSos = ev.type === 'sos';
    card.className = `bl-live-toast${isSos ? ' is-sos' : ''}`;
    card.innerHTML = `
      <div class="bl-live-toast-head">
        <span class="bl-live-dot" aria-hidden="true"></span>
        <strong>${escapeHtml(ev.titre || 'Mise à jour en direct')}</strong>
        <button type="button" class="bl-live-close" aria-label="Fermer">✕</button>
      </div>
      <p>${escapeHtml(ev.message || '')}</p>
      ${ev.lien ? `<a class="button button-small ${isSos ? 'button-danger' : 'button-primary'}" href="${escapeHtml(ev.lien)}">Ouvrir →</a>` : ''}
    `;
    card.querySelector('.bl-live-close')?.addEventListener('click', () => card.remove());
    stack.prepend(card);
    setTimeout(() => {
      card.classList.add('is-leaving');
      setTimeout(() => card.remove(), 350);
    }, isSos ? 12000 : 8000);
  };

  const connect = () => {
    if (source || document.hidden || !navigator.onLine) return;
    const saved = sessionStorage.getItem(STORAGE_KEY);
    const url = saved ? `sse.php?last_id=${encodeURIComponent(saved)}` : 'sse.php';
    source = new EventSource(url, { withCredentials: true });

    source.addEventListener('ready', (e) => {
      try {
        const d = JSON.parse(e.data || '{}');
        if (typeof d.last_id === 'number') sessionStorage.setItem(STORAGE_KEY, String(d.last_id));
      } catch {}
    });

    source.addEventListener('bloodlink', (e) => {
      try {
        const ev = JSON.parse(e.data || '{}');
        if (ev.id) sessionStorage.setItem(STORAGE_KEY, String(ev.id));
        showLiveToast(ev);
        window.dispatchEvent(new CustomEvent('bloodlink:live-event', { detail: ev }));
      } catch {}
    });

    source.onerror = () => {
      if (source && source.readyState === EventSource.CLOSED) {
        source = null;
      }
    };
  };

  const disconnect = () => {
    if (source) {
      source.close();
      source = null;
    }
  };

  document.addEventListener('visibilitychange', () => {
    if (document.hidden) disconnect();
    else connect();
  });
  window.addEventListener('offline', disconnect);
  window.addEventListener('online', connect);

  window.bloodlinkInitRealtime = () => {
    ensureStack();
    connect();
  };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', window.bloodlinkInitRealtime);
  } else {
    window.bloodlinkInitRealtime();
  }
})();
