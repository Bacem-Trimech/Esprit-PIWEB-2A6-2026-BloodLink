(() => {
  // 1. Confetti celebration (zero-dependency lightweight canvas burst)
  window.bloodlinkCelebrate = () => {
    const c = document.createElement('canvas');
    c.style.cssText = 'position:fixed;inset:0;width:100vw;height:100vh;pointer-events:none;z-index:2000';
    c.width = window.innerWidth;
    c.height = window.innerHeight;
    document.body.appendChild(c);
    const ctx = c.getContext('2d');
    const colors = ['#e11d48', '#4f46e5', '#10b981', '#f59e0b', '#0ea5e9'];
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

  // 2. Global Ctrl+K Command Palette
  const COMMANDS = [
    { label: 'Accueil · Portail Santé Unifié', cat: 'Navigation', url: 'index.php?page=accueil' },
    { label: 'Collectes de sang ouvertes', cat: 'BloodLink', url: 'index.php?page=collectes' },
    { label: 'Alertes SOS sang en cours', cat: 'Urgence', url: 'index.php?page=sos' },
    { label: 'Publier une alerte SOS', cat: 'Urgence', url: 'index.php?page=sos-nouveau' },
    { label: 'Carte GPS & Boussole Live', cat: 'Navigation', url: 'index.php?page=carte' },
    { label: 'Quiz RapidPass Éligibilité (30s)', cat: 'BloodLink', url: 'index.php?page=eligibilite' },
    { label: 'Classement & Équipes Solidaires', cat: 'Impact', url: 'index.php?page=classement' },
    { label: 'Annuaire Médical (Hôpitaux & Cliniques)', cat: 'Modules', url: 'index.php?page=annuaire' },
    { label: 'Praticiens & Rendez-vous', cat: 'Modules', url: 'index.php?page=rendez-vous' },
    { label: 'Pharmacies de garde & Médicaments', cat: 'Modules', url: 'index.php?page=pharmacies' },
    { label: 'Laboratoires & Analyses Médicales', cat: 'Modules', url: 'index.php?page=laboratoires' },
    { label: 'Ma Carte QR Donneur (Hors-ligne)', cat: 'Compte', url: 'index.php?page=mon-qr' },
    { label: 'Mes Examens & Parcours du Sang', cat: 'Compte', url: 'index.php?page=mes-examens' },
    { label: 'Mon Profil · Biométrie & 2FA', cat: 'Compte', url: 'index.php?page=profil' },
    { label: 'Basculer Mode Sombre / Clair', cat: 'Action', action: () => window.bloodlinkToggleTheme?.() },
    { label: 'Ouvrir l’Assistant IA (Texte & Voix)', cat: 'Action', action: () => window.bloodlinkOpenAi?.() },
    { label: 'Lancer la Visite Guidée', cat: 'Action', action: () => window.bloodlinkStartTour?.() },
  ];

  const initCmdK = () => {
    if (document.getElementById('bl-cmdk-modal')) return;
    const modal = document.createElement('div');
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
                `<button type="button" class="bl-cmdk-item" data-cmd-idx="${i}"><span>${c.label}</span><small>${c.cat}</small></button>`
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

    const open = () => {
      modal.hidden = false;
      inp.value = '';
      render('');
      setTimeout(() => inp.focus(), 20);
    };

    inp.addEventListener('input', () => render(inp.value));
    modal.addEventListener('click', (e) => { if (e.target === modal) close(); });
    document.addEventListener('keydown', (e) => {
      if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
        e.preventDefault();
        if (modal.hidden) open();
        else close();
      } else if (e.key === 'Escape' && !modal.hidden) {
        close();
      }
    });
    document.addEventListener('click', (e) => {
      if (e.target instanceof Element && e.target.closest('[data-open-cmdk]')) open();
    });
  };

  // 3. Interactive Spotlight Guided Tour
  window.bloodlinkStartTour = () => {
    const steps = [
      { sel: '.home-hero-hub, .site-header', title: 'Bienvenue sur BloodLink', desc: 'Un portail santé unifié qui rassemble Don de sang, Urgences SOS, Annuaire, Rendez-vous, Pharmacies et Laboratoires.' },
      { sel: '.home-modules-grid, .main-nav', title: '5 Modules + Carte GPS', desc: 'Accédez en un clic aux collectes, pharmacies de garde, praticiens, laboratoires et à la carte GPS avec boussole téléphone.' },
      { sel: '#bl-ai-launcher', title: 'Assistant IA (Texte & Voix)', desc: 'Posez une question à voix haute ou par écrit : l’assistant interroge la base MySQL en direct et vous dirige vers la bonne page.' },
      { sel: '#bl-a11y-btn', title: 'Thème, Langue (FR/AR/EN) & Accessibilité', desc: 'Basculez en mode Sombre, Arabe (RTL), Contraste élevé, Police Dyslexie ou lecture vocale.' },
    ];
    let idx = 0;
    let overlay = document.getElementById('bl-tour-overlay');
    if (!overlay) {
      overlay = document.createElement('div');
      overlay.id = 'bl-tour-overlay';
      overlay.className = 'modal-backdrop';
      overlay.innerHTML = `
        <div class="modal-card modal-card-sm" role="dialog" aria-modal="true">
          <span class="eyebrow" id="bl-tour-badge">VISITE GUIDÉE</span>
          <h3 id="bl-tour-title" style="margin:6px 0 8px"></h3>
          <p class="muted" id="bl-tour-desc" style="margin:0 0 18px"></p>
          <div class="modal-footer">
            <button type="button" class="button button-quiet button-small" id="bl-tour-skip">Fermer</button>
            <button type="button" class="button button-primary button-small" id="bl-tour-next">Suivant →</button>
          </div>
        </div>`;
      document.body.appendChild(overlay);
    }
    const show = () => {
      const s = steps[idx];
      document.querySelectorAll('.bl-tour-highlight').forEach((el) => el.classList.remove('bl-tour-highlight'));
      const target = document.querySelector(s.sel);
      if (target) {
        target.classList.add('bl-tour-highlight');
        target.scrollIntoView({ behavior: 'smooth', block: 'center' });
      }
      overlay.querySelector('#bl-tour-badge').textContent = `VISITE GUIDÉE · ÉTAPE ${idx + 1} / ${steps.length}`;
      overlay.querySelector('#bl-tour-title').textContent = s.title;
      overlay.querySelector('#bl-tour-desc').textContent = s.desc;
      overlay.querySelector('#bl-tour-next').textContent = idx === steps.length - 1 ? 'Terminer ✓' : 'Suivant →';
      overlay.hidden = false;
    };
    const end = () => {
      document.querySelectorAll('.bl-tour-highlight').forEach((el) => el.classList.remove('bl-tour-highlight'));
      overlay.hidden = true;
    };
    overlay.querySelector('#bl-tour-skip').onclick = end;
    overlay.querySelector('#bl-tour-next').onclick = () => {
      if (idx < steps.length - 1) { idx++; show(); }
      else end();
    };
    show();
  };

  // 4. Instant Hover Prefetching (SPA-like perceived speed)
  const prefetched = new Set();
  const initPrefetch = () => {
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

  document.addEventListener('click', (e) => {
    if (e.target instanceof Element && e.target.closest('[data-start-tour]')) window.bloodlinkStartTour();
  });

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => { initCmdK(); initPrefetch(); });
  } else {
    initCmdK();
    initPrefetch();
  }
})();
