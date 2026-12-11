(() => {
  // 1. RapidPass® 5-Step Typeform Eligibility Wizard
  const initRapidPass = () => {
    const wizard = document.getElementById('rapidpass-wizard');
    if (!wizard || wizard.dataset.rpBound) return;
    wizard.dataset.rpBound = '1';

    const csrf = wizard.dataset.csrf || '';
    const questions = [
      { id: 'age', title: 'Avez-vous entre 18 et 65 ans ?', hint: 'L’âge légal pour donner son sang en Tunisie est compris entre 18 et 65 ans.', ok: 'yes' },
      { id: 'poids', title: 'Pesez-vous au moins 50 kg ?', hint: 'Ce seuil protège le donneur lors d’un prélèvement standard de 450 ml.', ok: 'yes' },
      { id: 'sante', title: 'Vous sentez-vous en bonne santé aujourd’hui (sans fièvre ni infection) ?', hint: 'Pas de rhume fébrile, d’angine ou d’antibiotiques en cours.', ok: 'yes' },
      { id: 'delai', title: 'Votre dernier don de sang remonte-t-il à plus de 12 semaines (ou est-ce votre premier don) ?', hint: 'Un délai légal de 12 semaines est requis entre deux dons.', ok: 'yes' },
      { id: 'chir', title: 'Avez-vous subi une chirurgie lourde ou un tatouage au cours des 4 derniers mois ?', hint: 'Un délai de précaution de 4 mois s’applique après tatouage ou chirurgie.', ok: 'no' }
    ];
    let idx = 0;
    const answers = {};
    const stage = document.getElementById('rp-stage');
    const bar = document.getElementById('rp-progress-bar');
    const count = document.getElementById('rp-step-count');
    const verifying = document.getElementById('rp-verifying');
    const resultEl = document.getElementById('rp-result');

    const render = () => {
      const q = questions[idx];
      if (bar) bar.style.width = `${Math.round(((idx + 1) / questions.length) * 100)}%`;
      if (count) count.textContent = `Question ${idx + 1} sur ${questions.length}`;
      stage.innerHTML = `
        <h2>${q.title}</h2>
        <p class="muted">${q.hint}</p>
        <div class="rp-choices">
          <button type="button" class="button button-primary" data-ans="yes">Oui</button>
          <button type="button" class="button button-outline" data-ans="no">Non</button>
        </div>
        ${idx > 0 ? '<button type="button" class="button button-quiet button-small" id="rp-prev">← Question précédente</button>' : ''}
      `;
      stage.querySelectorAll('[data-ans]').forEach((b) => {
        b.addEventListener('click', () => {
          answers[q.id] = b.dataset.ans;
          if (idx < questions.length - 1) { idx++; render(); }
          else finish();
        });
      });
      stage.querySelector('#rp-prev')?.addEventListener('click', () => { idx--; render(); });
    };

    const finish = async () => {
      stage.hidden = true;
      verifying.hidden = false;
      const steps = verifying.querySelectorAll('[data-vs]');
      for (let i = 0; i < steps.length; i++) {
        steps[i].classList.add('done');
        await new Promise((r) => setTimeout(r, 300));
      }
      const eligible = questions.every((q) => answers[q.id] === q.ok);
      if (eligible) {
        try {
          await fetch('index.php?page=rapidpass-valider', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
            body: JSON.stringify({ csrf })
          });
        } catch {}
        window.bloodlinkCelebrate?.();
      }
      verifying.hidden = true;
      resultEl.hidden = false;
      resultEl.innerHTML = eligible
        ? `<span class="badge-inline badge-ok">✓ RAPIDPASS VALIDÉ</span>
           <h2>Vous semblez éligible pour donner votre sang !</h2>
           <p class="muted">Votre pré-contrôle RapidPass est actif. L’examen pré-don sur place confirmera définitivement votre aptitude médicale.</p>
           <div class="rp-result-actions">
             <a class="button button-primary" href="index.php?page=collectes">Choisir une collecte →</a>
             <a class="button button-outline" href="index.php?page=mon-qr">▣ Voir ma carte QR RapidPass</a>
             <a class="button button-quiet" href="index.php?page=carte">🧭 Carte GPS</a>
           </div>`
        : `<span class="badge-inline badge-warn">REPORT TEMPORAIRE RECOMMANDÉ</span>
           <h2>Mieux vaut reporter votre don pour le moment</h2>
           <p class="muted">Au moins un critère de précaution suggère d’attendre avant de donner. Vous pouvez quand même partager une alerte SOS ou vérifier avec un médecin sur place.</p>
           <div class="rp-result-actions">
             <a class="button button-primary" href="index.php?page=sos">Partager les alertes SOS</a>
             <button type="button" class="button button-quiet" data-rp-restart>Recommencer le quiz</button>
           </div>`;
      resultEl.querySelector('[data-rp-restart]')?.addEventListener('click', () => {
        idx = 0;
        resultEl.hidden = true;
        stage.hidden = false;
        steps.forEach((s) => s.classList.remove('done'));
        render();
      });
    };
    render();
  };

  // 2. SOS Interactive Blood Compatibility Explorer & "Je suis en route" Optimistic Pledge
  const initSosWidgets = () => {
    const canDonateTo = {
      'O-': ['O-','O+','A-','A+','B-','B+','AB-','AB+'],
      'O+': ['O+','A+','B+','AB+'],
      'A-': ['A-','A+','AB-','AB+'],
      'A+': ['A+','AB+'],
      'B-': ['B-','B+','AB-','AB+'],
      'B+': ['B+','AB+'],
      'AB-': ['AB-','AB+'],
      'AB+': ['AB+']
    };
    const summary = document.getElementById('compat-summary');
    document.querySelectorAll('[data-donor-blood]').forEach((btn) => {
      if (btn.dataset.cbBound) return;
      btn.dataset.cbBound = '1';
      btn.addEventListener('click', () => {
        const g = btn.dataset.donorBlood;
        const targets = canDonateTo[g] || [];
        document.querySelectorAll('[data-donor-blood]').forEach((b) => b.classList.toggle('active', b === btn));
        document.querySelectorAll('[data-rec-blood]').forEach((p) => p.classList.toggle('is-match', targets.includes(p.dataset.recBlood)));
        let matchingSos = 0;
        document.querySelectorAll('[data-sos-receveur]').forEach((card) => {
          const hit = targets.includes(card.dataset.sosReceveur);
          card.classList.toggle('sos-compat-highlight', hit);
          if (hit) matchingSos++;
        });
        if (summary) summary.innerHTML = `<strong>${g}</strong> peut sauver : ${targets.join(', ')} · <strong>${matchingSos} alerte(s) SOS active(s) compatible(s)</strong>.`;
      });
    });

    document.querySelectorAll('[data-sos-pledge]').forEach((btn) => {
      if (btn.dataset.spBound) return;
      btn.dataset.spBound = '1';
      btn.addEventListener('click', async () => {
        const id = btn.dataset.sosPledge;
        const badge = document.querySelector(`[data-en-route-count="${id}"]`);
        const prevText = badge ? badge.textContent : '';
        const curNum = parseInt((prevText || '').replace(/\D/g, ''), 10) || 0;
        btn.disabled = true;
        btn.textContent = '✓ En route !';
        if (badge) badge.textContent = `🚗 ${curNum + 1} en route`;
        try {
          const res = await fetch('index.php?page=sos-engager', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
            body: JSON.stringify({ id: Number(id), csrf: btn.dataset.csrf })
          });
          const data = await res.json();
          if (data.ok && badge) badge.textContent = `🚗 ${data.total} en route`;
          window.bloodlinkCelebrate?.();
        } catch {
          if (badge) badge.textContent = prevText;
          btn.disabled = false;
          btn.textContent = '🚗 Je suis en route';
        }
      });
    });
  };

  // 3. Chart.js Loader for Donor Vitals & Admin AI Shortage Forecast
  const ensureChartJs = () =>
    new Promise((resolve, reject) => {
      if (window.Chart) return resolve(window.Chart);
      const s = document.createElement('script');
      s.src = 'https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js';
      s.onload = () => resolve(window.Chart);
      s.onerror = () => reject(new Error('Chart.js indisponible'));
      document.head.appendChild(s);
    });

  const initCharts = async () => {
    const vitalsCanvas = document.getElementById('donor-vitals-chart');
    const vitalsDataNode = document.getElementById('donor-vitals-data');
    if (vitalsCanvas && vitalsDataNode && !vitalsCanvas.dataset.chartInit) {
      vitalsCanvas.dataset.chartInit = '1';
      try {
        const Chart = await ensureChartJs();
        const data = JSON.parse(vitalsDataNode.textContent || '[]');
        new Chart(vitalsCanvas, {
          type: 'line',
          data: {
            labels: data.map((d) => d.date),
            datasets: [
              { label: 'Systolique (mmHg)', data: data.map((d) => d.sys), borderColor: '#e11d48', tension: 0.35, fill: false },
              { label: 'Diastolique (mmHg)', data: data.map((d) => d.dia), borderColor: '#4f46e5', tension: 0.35, fill: false },
              { label: 'Hémoglobine ×10 (g/dL)', data: data.map((d) => Math.round(d.hb * 10)), borderColor: '#059669', borderDash: [5, 4], tension: 0.35, fill: false }
            ]
          },
          options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }
        });
      } catch {}
    }

    const aiCanvas = document.getElementById('ai-shortage-chart');
    const aiDataNode = document.getElementById('ai-shortage-data');
    if (aiCanvas && aiDataNode && !aiCanvas.dataset.chartInit) {
      aiCanvas.dataset.chartInit = '1';
      try {
        const Chart = await ensureChartJs();
        const rows = JSON.parse(aiDataNode.textContent || '[]');
        new Chart(aiCanvas, {
          type: 'bar',
          data: {
            labels: rows.map((r) => r.groupe),
            datasets: [{
              label: 'Risque de pénurie 14j (%)',
              data: rows.map((r) => r.risque),
              backgroundColor: rows.map((r) => r.niveau === 'CRITIQUE' ? 'rgba(225,29,72,0.82)' : (r.niveau === 'MODERE' ? 'rgba(245,158,11,0.82)' : 'rgba(16,185,129,0.82)')),
              borderRadius: 8
            }]
          },
          options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true, max: 100 } }, plugins: { legend: { display: false } } }
        });
      } catch {}
    }
  };

  window.bloodlinkInitWidgets = () => {
    initRapidPass();
    initSosWidgets();
    initCharts();
  };

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', window.bloodlinkInitWidgets);
  else window.bloodlinkInitWidgets();
})();
