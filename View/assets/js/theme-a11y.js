(() => {
  const DICT = {
    fr: {
      nav_rdv: 'Rendez-vous',
      nav_pharma_labo: 'Pharmacies & Labos',
      nav_carte: 'Carte',
      nav_don_sang: 'Don de sang',
      nav_annuaire: 'Annuaire',
      dd_pharma: 'Pharmacies de garde',
      dd_pharma_sub: 'Officines ouvertes & stock médicaments',
      dd_labo: 'Laboratoires d’analyses',
      dd_labo_sub: 'Catalogue biologique & comptes rendus',
      dd_collectes: 'Collectes',
      dd_collectes_sub: 'Calendrier des campagnes & créneaux',
      dd_sos: 'Urgences SOS',
      dd_sos_sub: 'Appels urgents 2h & compatibilité ABO',
      dd_elig: 'Éligibilité',
      dd_elig_sub: 'Auto-évaluation rapide en 30 secondes',
      nav_dons: 'Mes dons & Carte QR',
      nav_login: 'Connexion',
      nav_register: 'Créer un compte',
      hero_title: 'Votre santé en Tunisie, centralisée et accessible.',
      hero_sub: 'Consultations médicales, pharmacies de garde, analyses biologiques et don de sang réunis sur un seul portail.',
      hero_search: 'Médecin, spécialité, pharmacie, analyse ou collecte…',
      search_btn: 'Rechercher',
      pill_rdv: 'Prendre rendez-vous',
      pill_pharma: 'Pharmacie de garde',
      pill_labo: 'Analyses labo',
      pill_blood: 'Don de sang & SOS',
      bento_heading: 'Quatre pôles connectés pour vos soins quotidiens',
      bento_dir_link: 'Explorer l’annuaire médical →',
      bento_care_title: 'Soins & Rendez-vous',
      bento_care_desc: 'Réservez une consultation auprès d’un spécialiste ou accédez aux services hospitaliers.',
      bento_care_cta: 'Prendre RDV →',
      bento_pharma_title: 'Pharmacies & Laboratoires',
      bento_pharma_desc: 'Trouvez une officine de garde ouverte et planifiez vos bilans biologiques.',
      bento_blood_title: 'Don de sang & Urgences SOS',
      bento_blood_desc: 'Réservez un créneau de prélèvement ou répondez aux appels urgents compatibles.',
      bento_map_title: 'Carte interactive en direct',
      bento_map_desc: 'Localisez instantanément hôpitaux, officines de garde et collectes avec itinéraire routier ou piéton.',
      bento_map_cta: 'Ouvrir la carte →',
      tabs_heading: 'Disponibilités en direct',
      tab_doctors: 'Médecins disponibles',
      tab_pharmacies: 'Pharmacies de garde',
      tab_drives: 'Collectes de sang',
    },
    en: {
      nav_rdv: 'Appointments',
      nav_pharma_labo: 'Pharmacies & Labs',
      nav_carte: 'Map',
      nav_don_sang: 'Blood Donation',
      nav_annuaire: 'Directory',
      dd_pharma: 'On-duty Pharmacies',
      dd_pharma_sub: 'Open pharmacies & medicine stock',
      dd_labo: 'Medical Laboratories',
      dd_labo_sub: 'Lab test catalog & reports',
      dd_collectes: 'Blood Drives',
      dd_collectes_sub: 'Upcoming drives & slot booking',
      dd_sos: 'SOS Emergencies',
      dd_sos_sub: '2h urgent calls & ABO matching',
      dd_elig: 'Eligibility',
      dd_elig_sub: 'Quick 30-second self-check',
      nav_dons: 'My Donations & QR',
      nav_login: 'Sign in',
      nav_register: 'Create account',
      hero_title: 'Your healthcare in Tunisia, centralized and accessible.',
      hero_sub: 'Medical appointments, on-duty pharmacies, lab analyses, and blood donation brought together in one portal.',
      hero_search: 'Doctor, specialty, on-duty pharmacy, lab test, or blood drive…',
      search_btn: 'Search',
      pill_rdv: 'Book appointment',
      pill_pharma: 'On-duty pharmacy',
      pill_labo: 'Lab analyses',
      pill_blood: 'Blood donation & SOS',
      bento_heading: 'Four connected pillars for everyday care',
      bento_dir_link: 'Explore medical directory →',
      bento_care_title: 'Care & Appointments',
      bento_care_desc: 'Book a specialist consultation or browse partner hospital departments.',
      bento_care_cta: 'Book visit →',
      bento_pharma_title: 'Pharmacies & Laboratories',
      bento_pharma_desc: 'Locate an open on-duty pharmacy and schedule your biological lab tests.',
      bento_blood_title: 'Blood Donation & SOS Alerts',
      bento_blood_desc: 'Reserve a donation time slot online or respond to compatible urgent SOS calls.',
      bento_map_title: 'Live Interactive Map',
      bento_map_desc: 'Instantly locate nearby hospitals, on-duty pharmacies, and blood drives with driving or walking routes.',
      bento_map_cta: 'Open live map →',
      tabs_heading: 'Live availability',
      tab_doctors: 'Available doctors',
      tab_pharmacies: 'On-duty pharmacies',
      tab_drives: 'Blood drives',
    },
    ar: {
      nav_rdv: 'المواعيد',
      nav_pharma_labo: 'الصيدليات والمخابر',
      nav_carte: 'الخريطة',
      nav_don_sang: 'التبرع بالدم',
      nav_annuaire: 'الدليل الطبي',
      dd_pharma: 'صيدليات الحراسة',
      dd_pharma_sub: 'الصيدليات المفتوحة ومخزون الأدوية',
      dd_labo: 'مخابر التحاليل',
      dd_labo_sub: 'فهرس التحاليل والنتائج الطبية',
      dd_collectes: 'حملات التبرع',
      dd_collectes_sub: 'روزنامة الحملات وحجز المواعيد',
      dd_sos: 'نداءات عاجلة SOS',
      dd_sos_sub: 'نداءات ساعتين وتوافق الفصائل',
      dd_elig: 'شروط الأهلية',
      dd_elig_sub: 'اختبار سريع في 30 ثانية',
      nav_dons: 'تبرعاتي وبطاقة QR',
      nav_login: 'تسجيل الدخول',
      nav_register: 'إنشاء حساب',
      hero_title: 'صحتك في تونس، موحدة وفي متناولك.',
      hero_sub: 'الاستشارات الطبية، صيدليات الحراسة، التحاليل المخبرية والتبرع بالدم في بوابة واحدة.',
      hero_search: 'طبيب، اختصاص، صيدلية حراسة، تحليل أو حملة تبرع…',
      search_btn: 'بحث',
      pill_rdv: 'حجز موعد طبي',
      pill_pharma: 'صيدلية حراسة',
      pill_labo: 'تحاليل مخبرية',
      pill_blood: 'تبرع بالدم ونداءات',
      bento_heading: 'أربعة أقطاب مترابطة لرعايتك اليومية',
      bento_dir_link: 'تصفح الدليل الطبي ←',
      bento_care_title: 'الرعاية والمواعيد الطبية',
      bento_care_desc: 'احجز استشارة مع طبيب مختص أو تصفح أقسام المستشفيات الشريكة.',
      bento_care_cta: 'احجز موعداً ←',
      bento_pharma_title: 'الصيدليات والمخابر',
      bento_pharma_desc: 'اعثر على صيدلية حراسة مفتوحة وخطط لتحاليلك البيولوجية.',
      bento_blood_title: 'التبرع بالدم ونداءات الاستغاثة',
      bento_blood_desc: 'احجز موعد تبرع عبر الإنترنت أو استجب للنداءات العاجلة المتوافقة.',
      bento_map_title: 'الخريطة التفاعلية المباشرة',
      bento_map_desc: 'حدد مواقع المستشفيات وصيدليات الحراسة وحملات التبرع مع حساب المسار فوراً.',
      bento_map_cta: 'افتح الخريطة ←',
      tabs_heading: 'التوفر المباشر الآن',
      tab_doctors: 'أطباء متاحون',
      tab_pharmacies: 'صيدليات الحراسة',
      tab_drives: 'حملات التبرع',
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
