(() => {
  const SVG_CHAT = '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>';
  const SVG_SPEAKER = '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"/><path d="M15.54 8.46a5 5 0 0 1 0 7.07"/></svg>';
  const SVG_MIC = '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 2a3 3 0 0 0-3 3v7a3 3 0 0 0 6 0V5a3 3 0 0 0-3-3Z"/><path d="M19 10v2a7 7 0 0 1-14 0v-2"/><line x1="12" y1="19" x2="12" y2="22"/></svg>';
  const SVG_CLOSE = '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>';

  window.bloodlinkInitAi = () => {
    if (document.getElementById('bl-ai-launcher')) return;

    const launcher = document.createElement('button');
    launcher.id = 'bl-ai-launcher';
    launcher.type = 'button';
    launcher.className = 'bl-ai-launcher';
    launcher.setAttribute('aria-label', 'Ouvrir l’assistant BloodLink');
    launcher.innerHTML = `${SVG_CHAT}<span>Aide & IA</span>`;

    const drawer = document.createElement('section');
    drawer.id = 'bl-ai-drawer';
    drawer.className = 'bl-ai-drawer';
    drawer.hidden = true;
    drawer.setAttribute('aria-label', 'Assistant BloodLink');
    drawer.innerHTML = `
      <header class="bl-ai-head">
        <div>
          <strong>Assistant BloodLink</strong>
          <small class="bl-ai-sub">Connecté aux données en direct (FR / EN)</small>
        </div>
        <div class="bl-ai-head-tools">
          <button type="button" class="bl-ai-icon-btn" id="bl-ai-tts-toggle" title="Lecture vocale" aria-label="Activer ou désactiver la lecture vocale">${SVG_SPEAKER}</button>
          <button type="button" class="bl-ai-icon-btn" id="bl-ai-close" aria-label="Fermer">${SVG_CLOSE}</button>
        </div>
      </header>
      <div class="bl-ai-quick-chips">
        <button type="button" data-ai-q="Quelles collectes sont ouvertes ?">Collectes ouvertes</button>
        <button type="button" data-ai-q="Où voir le délai de 12 semaines après mon don ?">Délai 12 sem.</button>
        <button type="button" data-ai-q="Quelles sont les alertes SOS urgentes ?">Alertes SOS</button>
        <button type="button" data-ai-q="Quelles pharmacies de garde sont disponibles ?">Pharmacies</button>
        <button type="button" data-ai-q="Comment activer Face ID ?">Face ID</button>
      </div>
      <div class="bl-ai-messages" id="bl-ai-messages">
        <div class="bl-ai-msg is-bot">
          <p>Posez votre question en français ou en anglais : collectes ouvertes, délai après un don, urgences SOS, pharmacies, rendez-vous ou laboratoires.</p>
        </div>
      </div>
      <form class="bl-ai-form" id="bl-ai-form">
        <input type="text" id="bl-ai-input" placeholder="Ex. Quelles collectes sont ouvertes ?" autocomplete="off">
        <button type="button" class="bl-ai-icon-btn" id="bl-ai-mic" title="Dictée vocale" aria-label="Dictée vocale">${SVG_MIC}</button>
        <button type="submit" class="button button-primary button-small">Envoyer</button>
      </form>
    `;

    document.body.append(launcher, drawer);

    const msgsEl = drawer.querySelector('#bl-ai-messages');
    const inputEl = drawer.querySelector('#bl-ai-input');
    const formEl = drawer.querySelector('#bl-ai-form');
    const micBtn = drawer.querySelector('#bl-ai-mic');
    const ttsBtn = drawer.querySelector('#bl-ai-tts-toggle');
    let ttsEnabled = false;

    const escapeHtml = (s) =>
      String(s || '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

    const appendMsg = (role, html) => {
      const div = document.createElement('div');
      div.className = `bl-ai-msg is-${role}`;
      div.innerHTML = html;
      msgsEl.appendChild(div);
      msgsEl.scrollTop = msgsEl.scrollHeight;
      return div;
    };

    const speak = (text) => {
      if (!ttsEnabled || !('speechSynthesis' in window)) return;
      try {
        window.speechSynthesis.cancel();
        const utt = new SpeechSynthesisUtterance(text);
        utt.lang = /\b(your|blood|drives|elapsed|sign in)\b/i.test(text) ? 'en-US' : 'fr-FR';
        window.speechSynthesis.speak(utt);
      } catch {}
    };

    const ask = async (question) => {
      const q = question.trim();
      if (!q) return;
      appendMsg('user', `<p>${escapeHtml(q)}</p>`);
      const thinking = appendMsg('bot', '<p class="muted">Recherche en cours…</p>');
      try {
        const res = await fetch('index.php?page=api-ai-chat', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
          credentials: 'same-origin',
          body: JSON.stringify({ question: q }),
        });
        const data = await res.json();
        let html = `<p>${escapeHtml(data.answer || 'Je n’ai pas pu répondre.')}</p>`;
        if (Array.isArray(data.steps) && data.steps.length) {
          html += `<ol class="bl-ai-steps">${data.steps.map((s) => `<li>${escapeHtml(s)}</li>`).join('')}</ol>`;
        }
        if (Array.isArray(data.actions) && data.actions.length) {
          html += `<div class="bl-ai-actions">${data.actions
            .map((a) => `<a class="button button-outline button-small" href="${escapeHtml(a.url)}">${escapeHtml(a.label)} →</a>`)
            .join('')}</div>`;
        }
        thinking.innerHTML = html;
        msgsEl.scrollTop = msgsEl.scrollHeight;
        speak(data.answer || '');
      } catch {
        thinking.innerHTML = '<p>Hors-ligne : consultez vos pages déjà ouvertes (Carte QR, Participations, Collectes).</p>';
      }
    };

    launcher.addEventListener('click', () => {
      drawer.hidden = !drawer.hidden;
      if (!drawer.hidden) inputEl?.focus();
    });
    drawer.querySelector('#bl-ai-close')?.addEventListener('click', () => { drawer.hidden = true; });
    ttsBtn?.addEventListener('click', () => {
      ttsEnabled = !ttsEnabled;
      ttsBtn.classList.toggle('active', ttsEnabled);
      ttsBtn.setAttribute('aria-pressed', ttsEnabled ? 'true' : 'false');
    });

    drawer.querySelectorAll('[data-ai-q]').forEach((btn) => {
      btn.addEventListener('click', () => ask(btn.dataset.aiQ || ''));
    });

    formEl?.addEventListener('submit', (e) => {
      e.preventDefault();
      const val = inputEl.value;
      inputEl.value = '';
      ask(val);
    });

    const SpeechRec = window.SpeechRecognition || window.webkitSpeechRecognition;
    if (micBtn) {
      if (!SpeechRec) {
        micBtn.hidden = true;
      } else {
        micBtn.addEventListener('click', () => {
          const rec = new SpeechRec();
          rec.lang = document.documentElement.lang === 'ar' ? 'ar-TN' : (document.documentElement.lang === 'en' ? 'en-US' : 'fr-FR');
          rec.interimResults = false;
          micBtn.classList.add('is-recording');
          rec.onresult = (ev) => {
            const transcript = ev.results?.[0]?.[0]?.transcript || '';
            if (transcript) {
              inputEl.value = transcript;
              ask(transcript);
            }
          };
          rec.onend = () => micBtn.classList.remove('is-recording');
          rec.onerror = () => micBtn.classList.remove('is-recording');
          rec.start();
        });
      }
    }

    window.bloodlinkOpenAi = (prefill = '') => {
      drawer.hidden = false;
      if (prefill) ask(prefill);
      else inputEl?.focus();
    };
  };

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', window.bloodlinkInitAi);
  else window.bloodlinkInitAi();
})();
