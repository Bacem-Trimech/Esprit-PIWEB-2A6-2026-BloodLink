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
      const amount = reduced.matches ? 1 : Math.min((now - start) / 720, 1);
      if (amount === 1) {
        display.replaceWith(text);
        el.removeAttribute('aria-label');
        return;
      }
      display.textContent = formatter.format(Math.round(limit * (1 - (1 - amount) ** 3)));
      requestAnimationFrame(tick);
    }
    display.textContent = '0';
    requestAnimationFrame(tick);
  }

  function syncHeaderScroll() {
    const header = document.querySelector('.site-header, .admin-topbar');
    if (header) header.classList.toggle('is-scrolled', window.scrollY > 12);
  }

  function initReveals(root) {
    const items = [...root.querySelectorAll('[data-reveal]')];
    if (!items.length) return;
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
    }, { threshold: 0.06, rootMargin: '0px 0px -20px 0px' });
    items.forEach(el => observer.observe(el));
    requestAnimationFrame(() => {
      const vh = window.innerHeight || 900;
      items.forEach(el => {
        if (el.getBoundingClientRect().top < vh * 1.1) el.classList.add('is-visible');
      });
    });
  }

  function enhance() {
    const main = document.querySelector('.public-main, .page-content');
    if (!main || seen.has(main)) return;
    seen.add(main);
    if (!progress.isConnected) document.body.appendChild(progress);
    stopProgress();
    syncHeaderScroll();
    initReveals(main);
    if (reduced.matches) return;
    main.querySelectorAll('.kpi-number, .stat-value').forEach(animateNumber);
  }

  enhance();
  new MutationObserver(enhance).observe(document.body, { childList: true });
  window.addEventListener('scroll', syncHeaderScroll, { passive: true });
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
