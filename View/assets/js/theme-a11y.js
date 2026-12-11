(() => {
  const DICT = {
    fr: {
      hero_badge: 'PORTAIL SANTÉ UNIFIÉ · 5 MODULES · TUNISIE',
      hero_title: 'Don de sang, urgences SOS et tous vos services de santé au même endroit.',
      hero_sub: 'Réservez un don de sang, localisez une pharmacie de garde sur la carte GPS guidée, prenez rendez-vous avec un praticien ou commandez une analyse médicale — en ligne ou hors-ligne.',
      hero_search: 'Rechercher une collecte, une pharmacie, un médecin, un labo…',
      cta_donate: 'Donner mon sang →',
      cta_map: 'Carte GPS & Boussole',
      cta_rapidpass: '⚡ Quiz RapidPass (30s)',
      cta_tour: '✨ Visite guidée',
      kpi_lives: 'Vies potentiellement sauvées',
      kpi_collectes: 'Collectes ouvertes',
      kpi_etabs: 'Établissements santé',
      kpi_prats: 'Praticiens partenaires',
      mod_eyebrow: 'ÉCOSYSTÈME COMPLET',
      mod_title: 'Tout ce que vous pouvez faire sur BloodLink',
      mod_blood: 'Don de Sang & Urgences SOS',
      mod_annuaire: 'Annuaire Médical',
      mod_rdv: 'Praticiens & Rendez-vous',
      mod_pharma: 'Pharmacies & Gardes',
      mod_labo: 'Laboratoires & Analyses',
      mod_map: 'Carte Interactive & Guidage',
    },
    en: {
      hero_badge: 'UNIFIED HEALTH PORTAL · 5 MODULES · TUNISIA',
      hero_title: 'Blood donation, SOS emergencies & every healthcare service in one place.',
      hero_sub: 'Book a blood drive, navigate to on-duty pharmacies with live compass GPS, schedule doctor visits, or request lab tests — online or offline.',
      hero_search: 'Search a blood drive, pharmacy, doctor, or lab…',
      cta_donate: 'Donate Blood →',
      cta_map: 'GPS Map & Compass',
      cta_rapidpass: '⚡ RapidPass Quiz (30s)',
      cta_tour: '✨ Guided Tour',
      kpi_lives: 'Lives potentially saved',
      kpi_collectes: 'Open blood drives',
      kpi_etabs: 'Health facilities',
      kpi_prats: 'Partner doctors',
      mod_eyebrow: 'COMPLETE ECOSYSTEM',
      mod_title: 'Everything you can do on BloodLink',
      mod_blood: 'Blood Drives & SOS Alerts',
      mod_annuaire: 'Medical Directory',
      mod_rdv: 'Doctors & Appointments',
      mod_pharma: 'On-Duty Pharmacies',
      mod_labo: 'Medical Labs & Tests',
      mod_map: 'Interactive Map & Guidance',
    },
    ar: {
      hero_badge: 'بوابة الصحة الموحدة · 5 وحدات · تونس',
      hero_title: 'التبرع بالدم، نداءات الاستغاثة وكل خدماتك الصحية في مكان واحد.',
      hero_sub: 'احجز موعد تبرع بالدم، اعثر على صيدليات الحراسة عبر الخريطة والبوصلة المباشرة، احجز موعداً مع طبيب أو اطلب تحليلاً مخبرياً — مع أو بدون إنترنت.',
      hero_search: 'ابحث عن حملة تبرع، صيدلية، طبيب أو مخبر…',
      cta_donate: 'تبرع بالدم ←',
      cta_map: 'الخريطة والبوصلة المباشرة',
      cta_rapidpass: '⚡ اختبار الأهلية السريع',
      cta_tour: '✨ جولة تعريفية',
      kpi_lives: 'أرواح تم إنقاذها',
      kpi_collectes: 'حملات تبرع مفتوحة',
      kpi_etabs: 'مؤسسات صحية',
      kpi_prats: 'أطباء متعاونون',
      mod_eyebrow: 'منظومة صحية متكاملة',
      mod_title: 'كل ما يمكنك فعله على BloodLink',
      mod_blood: 'التبرع بالدم ونداءات الاستغاثة',
      mod_annuaire: 'الدليل الطبي',
      mod_rdv: 'الأطباء والمواعيد',
      mod_pharma: 'الصيدليات والحراسة',
      mod_labo: 'مخابر التحاليل الطبية',
      mod_map: 'الخريطة التفاعلية والتوجيه',
    },
  };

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
    btn.title = 'Thème, Langue (FR/AR/EN) & Accessibilité';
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
          <button type="button" data-set-accent="#2563eb" style="background:#2563eb" aria-label="Bleu"></button>
          <button type="button" data-set-accent="#059669" style="background:#059669" aria-label="Émeraude"></button>
          <button type="button" data-set-accent="#7c3aed" style="background:#7c3aed" aria-label="Violet"></button>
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
          <button type="button" id="bl-read-page">🔊 Lire la page</button>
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

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', buildDock);
  else buildDock();
})();
