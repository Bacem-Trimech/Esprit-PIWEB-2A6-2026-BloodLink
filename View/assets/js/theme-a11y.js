(() => {
  const DICT = {
    fr: {
      nav_collectes: 'Collectes',
      nav_sos: 'SOS sang',
      nav_carte: 'Carte',
      nav_annuaire: 'Annuaire',
      nav_rdv: 'Rendez-vous',
      nav_pharma: 'Pharmacies',
      nav_labo: 'Laboratoires',
      nav_dons: 'Mes dons',
      nav_login: 'Connexion',
      nav_register: 'Créer un compte',
      hero_title: 'Donnez votre sang et accédez à vos soins en Tunisie.',
      hero_sub: 'Réservez un créneau de don, répondez aux urgences SOS, consultez un médecin, une pharmacie de garde ou un laboratoire.',
      hero_search: 'Rechercher une collecte, une ville, un médecin, une pharmacie ou une analyse…',
      search_btn: 'Rechercher',
      cta_donate: 'Trouver une collecte',
      cta_sos: 'Urgences SOS',
      cta_rapidpass: 'Vérifier mon éligibilité en 30 s →',
      srv_collectes: 'Collectes',
      srv_map: 'Carte & Itinéraires',
      srv_annuaire: 'Hôpitaux',
      srv_rdv: 'Médecins',
      srv_pharma: 'Pharmacies',
      srv_labo: 'Laboratoires',
      drives_title: 'Prochaines collectes de sang',
      drives_rank: 'Classement solidaire',
      drives_all: 'Voir toutes les collectes →',
    },
    en: {
      nav_collectes: 'Blood Drives',
      nav_sos: 'SOS Alerts',
      nav_carte: 'Map',
      nav_annuaire: 'Directory',
      nav_rdv: 'Appointments',
      nav_pharma: 'Pharmacies',
      nav_labo: 'Labs',
      nav_dons: 'My Donations',
      nav_login: 'Sign in',
      nav_register: 'Create account',
      hero_title: 'Donate blood and access healthcare across Tunisia.',
      hero_sub: 'Book a blood donation slot, respond to SOS emergencies, find doctors, on-duty pharmacies, or medical labs.',
      hero_search: 'Search a blood drive, city, doctor, pharmacy, or lab test…',
      search_btn: 'Search',
      cta_donate: 'Find a blood drive',
      cta_sos: 'SOS Emergencies',
      cta_rapidpass: 'Check my eligibility in 30s →',
      srv_collectes: 'Blood Drives',
      srv_map: 'Map & Directions',
      srv_annuaire: 'Hospitals',
      srv_rdv: 'Doctors',
      srv_pharma: 'Pharmacies',
      srv_labo: 'Medical Labs',
      drives_title: 'Upcoming blood drives',
      drives_rank: 'Donor leaderboard',
      drives_all: 'View all drives →',
    },
    ar: {
      nav_collectes: 'حملات التبرع',
      nav_sos: 'نداءات عاجلة',
      nav_carte: 'الخريطة',
      nav_annuaire: 'الدليل الطبي',
      nav_rdv: 'المواعيد',
      nav_pharma: 'الصيدليات',
      nav_labo: 'المخابر',
      nav_dons: 'تبرعاتي',
      nav_login: 'تسجيل الدخول',
      nav_register: 'إنشاء حساب',
      hero_title: 'تبرع بالدم وتابع خدماتك الصحية في تونس.',
      hero_sub: 'احجز موعد تبرع بالدم، استجب لنداءات الاستغاثة، أو ابحث عن طبيب وصيدلية حراسة ومخبر تحاليل.',
      hero_search: 'ابحث عن حملة تبرع، مدينة، طبيب، صيدلية أو تحليل…',
      search_btn: 'بحث',
      cta_donate: 'ابحث عن حملة تبرع',
      cta_sos: 'نداءات الاستغاثة',
      cta_rapidpass: 'تحقق من أهليتك للتبرع في 30 ثانية ←',
      srv_collectes: 'حملات التبرع',
      srv_map: 'الخريطة والمسارات',
      srv_annuaire: 'المستشفيات',
      srv_rdv: 'الأطباء',
      srv_pharma: 'الصيدليات',
      srv_labo: 'المخابر',
      drives_title: 'حملات التبرع القادمة',
      drives_rank: 'ترتيب المتبرعين',
      drives_all: 'عرض كل الحملات ←',
    },
  };

  const SVG_SPEAKER = '<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"/><path d="M15.54 8.46a5 5 0 0 1 0 7.07"/></svg>';

  const prefs = {
    theme: localStorage.getItem('bl_theme') || 'light',
    accent: localStorage.getItem('bl_accent') || '#e11d48',
    fontScale: Number(localStorage.getItem('bl_font_scale') || '100'),
    dyslexia: localStorage.getItem('bl_dyslexia') === '1',
    lang: localStorage.getItem('bl_lang') || 'fr',
  };

  const applyPrefs = () => {
    const root = document.documentElement;
    root.dataset.theme = prefs.theme;
    root.style.setProperty('--c-crimson', prefs.accent);
    root.style.fontSize = `${Math.max(88, Math.min(125, prefs.fontScale))}%`;
    root.classList.toggle('bl-dyslexia', prefs.dyslexia);
    root.lang = prefs.lang;
    root.dir = prefs.lang === 'ar' ? 'rtl' : 'ltr';

    const dict = DICT[prefs.lang] || DICT.fr;
    document.querySelectorAll('[data-i18n]').forEach((el) => {
      const k = el.dataset.i18n;
      if (k && dict[k]) el.textContent = dict[k];
    });
    document.querySelectorAll('[data-i18n-placeholder]').forEach((el) => {
      const k = el.dataset.i18nPlaceholder;
      if (k && dict[k]) el.setAttribute('placeholder', dict[k]);
    });
  };

  const savePrefs = () => {
    localStorage.setItem('bl_theme', prefs.theme);
    localStorage.setItem('bl_accent', prefs.accent);
    localStorage.setItem('bl_font_scale', String(prefs.fontScale));
    localStorage.setItem('bl_dyslexia', prefs.dyslexia ? '1' : '0');
    localStorage.setItem('bl_lang', prefs.lang);
    applyPrefs();
  };

  applyPrefs();

  const buildDock = () => {
    if (document.getElementById('bl-a11y-btn')) return;

    const btn = document.createElement('button');
    btn.id = 'bl-a11y-btn';
    btn.type = 'button';
    btn.className = 'bl-a11y-fab';
    btn.title = 'Thème, Langue (FR/EN/AR) & Accessibilité';
    btn.setAttribute('aria-label', 'Thème, Langue et Accessibilité');
    btn.innerHTML = `<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/></svg>`;

    const panel = document.createElement('aside');
    panel.id = 'bl-a11y-panel';
    panel.className = 'bl-a11y-panel';
    panel.hidden = true;
    panel.innerHTML = `
      <header class="bl-a11y-head">
        <strong>Thème, Langue & Confort</strong>
        <button type="button" class="bl-live-close" id="bl-a11y-close" aria-label="Fermer">✕</button>
      </header>
      <div class="bl-a11y-group">
        <small>APPARENCE</small>
        <div class="bl-a11y-row">
          <button type="button" data-set-theme="light">Clair</button>
          <button type="button" data-set-theme="dark">Sombre</button>
          <button type="button" data-set-theme="contrast">Contraste+</button>
        </div>
      </div>
      <div class="bl-a11y-group">
        <small>COULEUR D’ACCENT</small>
        <div class="bl-a11y-swatches">
          <button type="button" data-set-accent="#e11d48" style="background:#e11d48" aria-label="Rouge"></button>
          <button type="button" data-set-accent="#0284c7" style="background:#0284c7" aria-label="Bleu"></button>
          <button type="button" data-set-accent="#059669" style="background:#059669" aria-label="Émeraude"></button>
          <button type="button" data-set-accent="#0f766e" style="background:#0f766e" aria-label="Sarcelle"></button>
        </div>
      </div>
      <div class="bl-a11y-group">
        <small>LANGUE / LANGUAGE / اللغة</small>
        <div class="bl-a11y-row">
          <button type="button" data-set-lang="fr">FR</button>
          <button type="button" data-set-lang="en">EN</button>
          <button type="button" data-set-lang="ar">العربية</button>
        </div>
      </div>
      <div class="bl-a11y-group">
        <small>ACCESSIBILITÉ</small>
        <div class="bl-a11y-row">
          <button type="button" id="bl-font-dec">A-</button>
          <button type="button" id="bl-font-reset">100%</button>
          <button type="button" id="bl-font-inc">A+</button>
        </div>
        <div class="bl-a11y-row" style="margin-top:6px">
          <button type="button" id="bl-toggle-dyslexia">Police Dyslexie</button>
          <button type="button" id="bl-read-page" style="display:inline-flex;align-items:center;justify-content:center;gap:5px">${SVG_SPEAKER}<span>Lire la page</span></button>
        </div>
      </div>
    `;

    document.body.append(btn, panel);

    const syncActive = () => {
      panel.querySelectorAll('[data-set-theme]').forEach((b) => b.classList.toggle('active', b.dataset.setTheme === prefs.theme));
      panel.querySelectorAll('[data-set-lang]').forEach((b) => b.classList.toggle('active', b.dataset.setLang === prefs.lang));
      panel.querySelector('#bl-toggle-dyslexia')?.classList.toggle('active', prefs.dyslexia);
    };
    syncActive();

    btn.addEventListener('click', () => { panel.hidden = !panel.hidden; syncActive(); });
    panel.querySelector('#bl-a11y-close')?.addEventListener('click', () => { panel.hidden = true; });
    panel.querySelectorAll('[data-set-theme]').forEach((b) => b.addEventListener('click', () => { prefs.theme = b.dataset.setTheme; savePrefs(); syncActive(); }));
    panel.querySelectorAll('[data-set-accent]').forEach((b) => b.addEventListener('click', () => { prefs.accent = b.dataset.setAccent; savePrefs(); }));
    panel.querySelectorAll('[data-set-lang]').forEach((b) => b.addEventListener('click', () => { prefs.lang = b.dataset.setLang; savePrefs(); syncActive(); }));
    panel.querySelector('#bl-font-dec')?.addEventListener('click', () => { prefs.fontScale = Math.max(88, prefs.fontScale - 8); savePrefs(); });
    panel.querySelector('#bl-font-reset')?.addEventListener('click', () => { prefs.fontScale = 100; savePrefs(); });
    panel.querySelector('#bl-font-inc')?.addEventListener('click', () => { prefs.fontScale = Math.min(124, prefs.fontScale + 8); savePrefs(); });
    panel.querySelector('#bl-toggle-dyslexia')?.addEventListener('click', () => { prefs.dyslexia = !prefs.dyslexia; savePrefs(); syncActive(); });
    panel.querySelector('#bl-read-page')?.addEventListener('click', () => {
      if (!('speechSynthesis' in window)) return;
      if (window.speechSynthesis.speaking) { window.speechSynthesis.cancel(); return; }
      const main = document.querySelector('main') || document.body;
      const text = (main.innerText || '').slice(0, 1200);
      const u = new SpeechSynthesisUtterance(text);
      u.lang = prefs.lang === 'ar' ? 'ar-TN' : (prefs.lang === 'en' ? 'en-US' : 'fr-FR');
      window.speechSynthesis.speak(u);
    });

    window.bloodlinkToggleTheme = () => {
      prefs.theme = prefs.theme === 'dark' ? 'light' : 'dark';
      savePrefs();
      syncActive();
    };
  };

  window.bloodlinkInitA11y = () => {
    applyPrefs();
    buildDock();
  };

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', window.bloodlinkInitA11y);
  else window.bloodlinkInitA11y();
})();
