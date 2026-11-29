(() => {
  const reduced = matchMedia('(prefers-reduced-motion: reduce)');
  const seen = new WeakSet();

  const progress = document.createElement('div');
  progress.id = 'bl-progress';
  progress.setAttribute('aria-hidden', 'true');
  document.body.appendChild(progress);
  let pending;

  function stopProgress() {
    clearTimeout(pending);
    progress.classList.remove('is-pending');
  }

  function showProgress() {
    stopProgress();
    progress.classList.add('is-pending');
    pending = setTimeout(stopProgress, 10000);
  }

  function animateNumber(el) {
    const text = [...el.childNodes].find(
      node => node.nodeType === Node.TEXT_NODE && /^\s*[\d \u00a0\u202f]+\s*$/.test(node.data)
    );
    if (!text) return;
    const original = text.data;
    const limit = Number(original.replace(/\s/g, ''));
    if (!Number.isSafeInteger(limit) || limit < 2) return;
    const formatter = new Intl.NumberFormat('fr-FR');
    const display = document.createElement('span');
    display.setAttribute('aria-hidden', 'true');
    el.setAttribute('aria-label', el.textContent.trim());
    text.replaceWith(display);
    const start = performance.now();
    function tick(now) {
      if (!el.isConnected) return;
      const t = reduced.matches ? 1 : Math.min((now - start) / 860, 1);
      if (t === 1) {
        display.replaceWith(text);
        el.removeAttribute('aria-label');
        return;
      }
      const eased = 1 - Math.pow(1 - t, 4);
      display.textContent = formatter.format(Math.round(limit * eased));
      requestAnimationFrame(tick);
    }
    display.textContent = '0';
    requestAnimationFrame(tick);
  }

  function syncScrollEffects() {
    const y = window.scrollY || 0;
    const header = document.querySelector('.site-header, .admin-topbar');
    if (header) header.classList.toggle('is-scrolled', y > 10);

    if (reduced.matches) return;
    document.querySelectorAll('[data-parallax]').forEach(layer => {
      const speed = parseFloat(layer.getAttribute('data-parallax') || '0.12');
      const offset = Math.max(-60, Math.min(80, y * speed));
      layer.style.transform = `translate3d(0, ${offset.toFixed(1)}px, 0)`;
    });
  }

  let scrollTicking = false;
  function onScroll() {
    if (scrollTicking) return;
    scrollTicking = true;
    requestAnimationFrame(() => {
      syncScrollEffects();
      scrollTicking = false;
    });
  }

  function initReveals(root) {
    const autoTargets = root.querySelectorAll(
      '[data-reveal], .bento-card, .kpi-card, .module-card, .collecte-showcase-card, .sos-alert-card, .clinical-result, .panel, .slot-booking-card'
    );
    const items = [...new Set(autoTargets)];
    if (!items.length) return;

    // Auto-stagger siblings inside grids/lists
    const parentCounts = new Map();
    items.forEach(el => {
      if (!el.hasAttribute('data-reveal')) el.setAttribute('data-reveal', '');
      if (!el.style.getPropertyValue('--reveal-delay')) {
        const p = el.parentElement;
        const idx = parentCounts.get(p) || 0;
        parentCounts.set(p, idx + 1);
        el.style.setProperty('--reveal-delay', `${Math.min(idx, 6) * 65}ms`);
      }
    });

    if (reduced.matches || !('IntersectionObserver' in window)) {
      items.forEach(el => el.classList.add('is-visible'));
      return;
    }

    document.body.classList.add('js-ready');
    const observer = new IntersectionObserver(entries => {
      entries.forEach(entry => {
        if (!entry.isIntersecting) return;
        entry.target.classList.add('is-visible');
        observer.unobserve(entry.target);
      });
    }, { threshold: 0.06, rootMargin: '0px 0px -18px 0px' });

    items.forEach(el => observer.observe(el));

    // Reveal above-the-fold promptly
    requestAnimationFrame(() => {
      const vh = window.innerHeight || 960;
      items.forEach(el => {
        if (el.getBoundingClientRect().top < vh * 1.08) el.classList.add('is-visible');
      });
    });
  }

  function initSpotlights(root) {
    if (reduced.matches) return;
    const selector = '.bento-card, .kpi-card, .module-card, .collecte-showcase-card, .clinical-result, .clinical-stat-pill';
    root.addEventListener('pointermove', e => {
      const card = e.target.closest(selector);
      if (!card) return;
      const r = card.getBoundingClientRect();
      card.style.setProperty('--mx', `${((e.clientX - r.left) / r.width) * 100}%`);
      card.style.setProperty('--my', `${((e.clientY - r.top) / r.height) * 100}%`);
    }, { passive: true });
  }

  function enhance() {
    const main = document.querySelector('.public-main, .page-content');
    if (!main || seen.has(main)) return;
    seen.add(main);
    if (!progress.isConnected) document.body.appendChild(progress);
    stopProgress();
    syncScrollEffects();
    initReveals(main);
    initSpotlights(main);
    if (reduced.matches) return;
    main.querySelectorAll('.kpi-number, .stat-value, [data-count]').forEach(animateNumber);
  }

  enhance();
  new MutationObserver(enhance).observe(document.body, { childList: true });
  window.addEventListener('scroll', onScroll, { passive: true });
  window.addEventListener('pageshow', stopProgress);

  document.addEventListener('click', event => {
    const selectBtn = event.target.closest('[data-select-analyse]');
    if (selectBtn) {
      const selectEl = document.getElementById('lab-an');
      if (selectEl) {
        selectEl.value = selectBtn.getAttribute('data-select-analyse') || '';
        selectEl.dispatchEvent(new Event('change', { bubbles: true }));
      }
    }
    if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    const link = event.target.closest('a[href]');
    if (!link || (link.target && link.target !== '_self') || link.hasAttribute('download')) return;
    if (link.hash && link.pathname === location.pathname && link.search === location.search) return;
    if (link.origin === location.origin && (link.pathname !== location.pathname || link.search !== location.search)) {
      showProgress();
    }
  });

  document.addEventListener('submit', event => {
    if (!event.defaultPrevented && event.target.method === 'get') showProgress();
  });
  document.addEventListener('bloodlink:loading', showProgress);
  document.addEventListener('bloodlink:loaded', stopProgress);
})();
