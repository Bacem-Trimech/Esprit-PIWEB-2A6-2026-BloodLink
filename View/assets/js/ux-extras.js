(() => {
  // 1. Confetti celebration (zero-dependency lightweight canvas burst)
  window.bloodlinkCelebrate = () => {
    const c = document.createElement('canvas');
    c.style.cssText = 'position:fixed;inset:0;width:100vw;height:100vh;pointer-events:none;z-index:2000';
    c.width = window.innerWidth;
    c.height = window.innerHeight;
    document.body.appendChild(c);
    const ctx = c.getContext('2d');
    const colors = ['#e11d48', '#0284c7', '#10b981', '#f59e0b', '#0d9488'];
    const parts = Array.from({ length: 70 }, () => ({
      x: c.width * (0.2 + Math.random() * 0.6),
      y: c.height * 0.25,
      vx: (Math.random() - 0.5) * 10,
      vy: -Math.random() * 9 - 2,
      size: 6 + Math.random() * 6,
      color: colors[Math.floor(Math.random() * colors.length)],
      rot: Math.random() * 360,
    }));
    let frames = 0;
    const step = () => {
      ctx.clearRect(0, 0, c.width, c.height);
      parts.forEach((p) => {
        p.x += p.vx;
        p.y += p.vy;
        p.vy += 0.28;
        p.rot += 6;
        ctx.save();
        ctx.translate(p.x, p.y);
        ctx.rotate((p.rot * Math.PI) / 180);
        ctx.fillStyle = p.color;
        ctx.fillRect(-p.size / 2, -p.size / 2, p.size, p.size * 0.6);
        ctx.restore();
      });
      if (++frames < 95) requestAnimationFrame(step);
      else c.remove();
    };
    requestAnimationFrame(step);
  };

  const escapeHtml = (s) =>
    String(s || '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

  // 2. Accessible Navbar Dropdowns (Pharmacies & Labos / Don de sang)
  window.bloodlinkInitNavDropdowns = () => {
    const dropdowns = [...document.querySelectorAll('[data-nav-dropdown]')];
    dropdowns.forEach((dd) => {
      if (dd.dataset.ddBound) return;
      dd.dataset.ddBound = '1';
      const trigger = dd.querySelector('.nav-dropdown-trigger');
      if (!trigger) return;

      const setOpen = (open) => {
        dd.classList.toggle('is-open', open);
        trigger.setAttribute('aria-expanded', open ? 'true' : 'false');
      };

      trigger.addEventListener('click', (e) => {
        e.stopPropagation();
        const justHoveredOpen = dd.classList.contains('is-open') && performance.now() - (dd._hoverOpenedAt || 0) < 480;
        const willOpen = justHoveredOpen ? true : !dd.classList.contains('is-open');
        dropdowns.forEach((other) => {
          if (other !== dd) {
            other.classList.remove('is-open');
            other.querySelector('.nav-dropdown-trigger')?.setAttribute('aria-expanded', 'false');
          }
        });
        setOpen(willOpen);
      });

      dd.addEventListener('mouseenter', () => {
        if (window.matchMedia('(hover: hover) and (min-width: 861px)').matches) {
          dropdowns.forEach((other) => {
            if (other !== dd) {
              other.classList.remove('is-open');
              other.querySelector('.nav-dropdown-trigger')?.setAttribute('aria-expanded', 'false');
            }
          });
          if (!dd.classList.contains('is-open')) {
            dd._hoverOpenedAt = performance.now();
          }
          setOpen(true);
        }
      });

      dd.addEventListener('mouseleave', () => {
        if (window.matchMedia('(hover: hover) and (min-width: 861px)').matches) {
          setOpen(false);
        }
      });
    });
  };

  // 3. Home Page Segmented 3-Tab Live Preview (Doctors | Pharmacies | Blood Drives)
  window.bloodlinkInitHomeTabs = () => {
    const root = document.querySelector('[data-home-tabs]');
    if (!root || root.dataset.tabsBound) return;
    root.dataset.tabsBound = '1';

    const tablist = root.querySelector('.home-segmented-tabs');
    const buttons = [...root.querySelectorAll('[data-tab-btn]')];
    const panels = [...root.querySelectorAll('[data-tab-panel]')];

    const activateTab = (btn, focusBtn = false) => {
      const key = btn.dataset.tabBtn;
      const idx = Number(btn.dataset.tabIndex || 0);
      if (tablist) tablist.style.setProperty('--tab-idx', String(idx));

      buttons.forEach((b) => {
        const active = b === btn;
        b.classList.toggle('active', active);
        b.setAttribute('aria-selected', active ? 'true' : 'false');
        b.tabIndex = active ? 0 : -1;
      });

      panels.forEach((p) => {
        const match = p.dataset.tabPanel === key;
        p.hidden = !match;
        p.classList.remove('is-active');
        if (match) {
          void p.offsetWidth;
          p.classList.add('is-active');
        }
      });

      if (focusBtn) btn.focus();
    };

    buttons.forEach((btn, i) => {
      btn.tabIndex = i === 0 ? 0 : -1;
      btn.addEventListener('click', () => activateTab(btn, false));
      btn.addEventListener('keydown', (e) => {
        if (e.key === 'ArrowRight' || e.key === 'ArrowLeft') {
          e.preventDefault();
          const dir = e.key === 'ArrowRight' ? 1 : -1;
          const next = buttons[(i + dir + buttons.length) % buttons.length];
          activateTab(next, true);
        }
      });
    });
  };

  // 4. Unified Live Search on Home Page (#home-live-search -> api-search)
  window.bloodlinkInitHomeSearch = () => {
    const input = document.getElementById('home-live-search');
    const dropdown = document.getElementById('home-search-results');
    const form = document.getElementById('home-search-form');
    if (!input || !dropdown || input.dataset.hsBound) return;
    input.dataset.hsBound = '1';

    let timer = null;
    let lastResults = [];

    const renderDropdown = (items, query) => {
      lastResults = items;
      if (!query || query.length < 2) {
        dropdown.hidden = true;
        dropdown.innerHTML = '';
        return;
      }
      if (!items.length) {
        dropdown.innerHTML = `<div class="home-search-empty">Aucun résultat direct pour « ${escapeHtml(query)} ». <button type="button" class="text-link" data-ask-ai-q="${escapeHtml(query)}">Demander à l’assistant →</button></div>`;
        dropdown.hidden = false;
        dropdown.querySelector('[data-ask-ai-q]')?.addEventListener('click', () => {
          dropdown.hidden = true;
          window.bloodlinkOpenAi?.(query);
        });
        return;
      }
      dropdown.innerHTML = items
        .map(
          (it) => `
          <a class="home-search-hit" href="${escapeHtml(it.url)}" role="option">
            <div>
              <strong>${escapeHtml(it.title)}</strong>
              <span>${escapeHtml(it.sub || '')}</span>
            </div>
            <small class="home-search-cat">${escapeHtml(it.cat)}</small>
          </a>`
        )
        .join('');
      dropdown.hidden = false;
    };

    input.addEventListener('input', () => {
      const q = input.value.trim();
      clearTimeout(timer);
      if (q.length < 2) {
        dropdown.hidden = true;
        return;
      }
      timer = setTimeout(async () => {
        try {
          const res = await fetch(`index.php?page=api-search&q=${encodeURIComponent(q)}`, {
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
          });
          const data = await res.json();
          renderDropdown(Array.isArray(data.results) ? data.results : [], q);
        } catch {
          dropdown.hidden = true;
        }
      }, 150);
    });

    form?.addEventListener('submit', (e) => {
      if (lastResults.length > 0 && !dropdown.hidden) {
        e.preventDefault();
        window.location.href = lastResults[0].url;
      }
    });

    input.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') dropdown.hidden = true;
    });
  };

  // 5. Global Ctrl+K Command Palette
  const COMMANDS = [
    { label: 'Accueil · Portail Santé', cat: 'Navigation', url: 'index.php?page=accueil' },
    { label: 'Praticiens & Rendez-vous', cat: 'Soins', url: 'index.php?page=rendez-vous' },
    { label: 'Pharmacies de garde & Médicaments', cat: 'Pharmacies', url: 'index.php?page=pharmacies' },
    { label: 'Laboratoires & Analyses Médicales', cat: 'Analyses', url: 'index.php?page=laboratoires' },
    { label: 'Carte Interactive & Itinéraires', cat: 'Navigation', url: 'index.php?page=carte' },
    { label: 'Annuaire Médical (Hôpitaux & Cliniques)', cat: 'Soins', url: 'index.php?page=annuaire' },
    { label: 'Collectes de sang ouvertes', cat: 'Don de sang', url: 'index.php?page=collectes' },
    { label: 'Alertes SOS sang en cours', cat: 'Don de sang', url: 'index.php?page=sos' },
    { label: 'Test d’éligibilité (30s)', cat: 'Don de sang', url: 'index.php?page=eligibilite' },
    { label: 'Classement & Équipes Solidaires', cat: 'Impact', url: 'index.php?page=classement' },
    { label: 'Ma Carte QR Donneur (Hors-ligne)', cat: 'Compte', url: 'index.php?page=mon-qr' },
    { label: 'Mes Examens & Parcours du Sang', cat: 'Compte', url: 'index.php?page=mes-examens' },
    { label: 'Mon Profil · Face ID & 2FA', cat: 'Compte', url: 'index.php?page=profil' },
    { label: 'Basculer Mode Sombre / Clair', cat: 'Action', action: () => window.bloodlinkToggleTheme?.() },
    { label: 'Ouvrir l’Assistant IA (Texte & Voix)', cat: 'Action', action: () => window.bloodlinkOpenAi?.() },
  ];

  const ensureCmdKModal = () => {
    let modal = document.getElementById('bl-cmdk-modal');
    if (modal) return modal;
    modal = document.createElement('div');
    modal.id = 'bl-cmdk-modal';
    modal.className = 'modal-backdrop';
    modal.hidden = true;
    modal.innerHTML = `
      <div class="modal-card bl-cmdk-card" role="dialog" aria-modal="true" aria-label="Recherche rapide">
        <div class="bl-cmdk-input-row">
          <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
          <input type="search" id="bl-cmdk-input" placeholder="Rechercher une page, un module ou une action…" autocomplete="off">
          <kbd>ESC</kbd>
        </div>
        <div id="bl-cmdk-list" class="bl-cmdk-list"></div>
      </div>`;
    document.body.appendChild(modal);

    const inp = modal.querySelector('#bl-cmdk-input');
    const list = modal.querySelector('#bl-cmdk-list');
    const close = () => { modal.hidden = true; };

    const render = (q = '') => {
      const needle = q.trim().toLowerCase();
      const hits = COMMANDS.filter((c) => !needle || `${c.label} ${c.cat}`.toLowerCase().includes(needle));
      list.innerHTML = hits.length
        ? hits
            .map(
              (c, i) =>
                `<button type="button" class="bl-cmdk-item" data-cmd-idx="${i}"><span>${escapeHtml(c.label)}</span><small>${escapeHtml(c.cat)}</small></button>`
            )
            .join('')
        : '<p class="muted" style="padding:14px">Aucun résultat.</p>';
      list.querySelectorAll('[data-cmd-idx]').forEach((btn) => {
        btn.addEventListener('click', () => {
          const item = hits[Number(btn.dataset.cmdIdx)];
          close();
          if (item?.action) item.action();
          else if (item?.url) window.location.href = item.url;
        });
      });
    };

    modal.__openCmdK = () => {
      modal.hidden = false;
      inp.value = '';
      render('');
      setTimeout(() => inp.focus(), 20);
    };

    inp.addEventListener('input', () => render(inp.value));
    modal.addEventListener('click', (e) => { if (e.target === modal) close(); });
    return modal;
  };

  const closeAllNavDropdowns = () => {
    document.querySelectorAll('[data-nav-dropdown].is-open').forEach((dd) => {
      dd.classList.remove('is-open');
      dd.querySelector('.nav-dropdown-trigger')?.setAttribute('aria-expanded', 'false');
    });
  };

  // 6. Instant Hover Prefetching & Global Listeners (bound once)
  const prefetched = new Set();
  const bindGlobalOnce = () => {
    if (window.__blUxDocBound) return;
    window.__blUxDocBound = true;

    document.addEventListener('keydown', (e) => {
      const modal = ensureCmdKModal();
      if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
        e.preventDefault();
        if (modal.hidden) modal.__openCmdK();
        else modal.hidden = true;
      } else if (e.key === 'Escape') {
        if (!modal.hidden) modal.hidden = true;
        closeAllNavDropdowns();
      }
    });

    document.addEventListener('click', (e) => {
      if (!(e.target instanceof Element)) return;
      if (e.target.closest('[data-open-cmdk]')) {
        ensureCmdKModal().__openCmdK();
      }
      if (!e.target.closest('[data-nav-dropdown]')) {
        closeAllNavDropdowns();
      }
      const dd = document.getElementById('home-search-results');
      if (dd && !dd.hidden && !e.target.closest('[data-home-search]')) {
        dd.hidden = true;
      }
    });

    document.addEventListener('mouseover', (e) => {
      const a = e.target instanceof Element ? e.target.closest('a[href^="index.php?page="]') : null;
      if (!a) return;
      const href = a.getAttribute('href');
      if (!href || prefetched.has(href) || href.includes('deconnexion') || href.includes('export-') || href.includes('pdf-')) return;
      prefetched.add(href);
      const lk = document.createElement('link');
      lk.rel = 'prefetch';
      lk.href = href;
      document.head.appendChild(lk);
    });
  };

  window.bloodlinkInitUxExtras = () => {
    ensureCmdKModal();
    bindGlobalOnce();
    window.bloodlinkInitNavDropdowns();
    window.bloodlinkInitHomeTabs();
    window.bloodlinkInitHomeSearch();
  };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', window.bloodlinkInitUxExtras);
  } else {
    window.bloodlinkInitUxExtras();
  }
})();
