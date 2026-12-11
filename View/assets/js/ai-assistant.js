(() => {
  const initAssistant = () => {
    if (document.getElementById('bl-ai-launcher')) return;

    const launcher = document.createElement('button');
    launcher.id = 'bl-ai-launcher';
    launcher.type = 'button';
    launcher.className = 'bl-ai-launcher';
    launcher.setAttribute('aria-label', 'Ouvrir l’assistant IA BloodLink');
    launcher.innerHTML = `
      <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="M12 3l1.9 4.9L19 10l-5.1 2.1L12 17l-1.9-4.9L5 10l5.1-2.1L12 3z"/>
        <path d="M19 16l.9 2.1L22 19l-2.1.9L19 22l-.9-2.1L16 19l2.1-.9L19 16z"/>
      </svg>
      <span>Assistant IA</span>
    `;

    const drawer = document.createElement('section');
    drawer.id = 'bl-ai-drawer';
    drawer.className = 'bl-ai-drawer';
    drawer.hidden = true;
    drawer.setAttribute('aria-label', 'Assistant IA BloodLink');
    drawer.innerHTML = `
      <header class="bl-ai-head">
        <div>
          <span class="eyebrow" style="margin:0">ASSISTANT IA · BASE DE DONNÉES EN DIRECT</span>
          <strong>BloodLink Copilot</strong>
        </div>
        <div class="bl-ai-head-tools">
          <button type="button" class="bl-ai-icon-btn" id="bl-ai-tts-toggle" title="Activer/désactiver la lecture vocale">🔊</button>
          <button type="button" class="bl-ai-icon-btn" id="bl-ai-close" aria-label="Fermer">✕</button>
        </div>
      </header>
      <div class="bl-ai-quick-chips">
        <button type="button" data-ai-q="Où puis-je donner mon sang ?">Collectes ouvertes</button>
        <button type="button" data-ai-q="Puis-je donner mon sang aujourd'hui ?">Mon éligibilité</button>
        <button type="button" data-ai-q="Quelles sont les alertes SOS urgentes ?">Alertes SOS</button>
        <button type="button" data-ai-q="Quelles pharmacies de garde sont disponibles ?">Pharmacies</button>
        <button type="button" data-ai-q="Comment activer Face ID ou empreinte ?">Guide Face ID</button>
      </div>
      <div class="bl-ai-messages" id="bl-ai-messages">
        <div class="bl-ai-msg is-bot">
          <p>Bonjour ! Je suis connecté en direct à la base BloodLink. Demandez-moi où donner, vérifiez votre éligibilité, ou laissez-moi vous guider vers la bonne page.</p>
        </div>
      </div>
      <form class="bl-ai-form" id="bl-ai-form">
        <input type="text" id="bl-ai-input" placeholder="Posez une question ou parlez…" autocomplete="off">
        <button type="button" class="bl-ai-icon-btn" id="bl-ai-mic" title="Dictée vocale">🎤</button>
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
        utt.lang = document.documentElement.lang === 'ar' ? 'ar-TN' : (document.documentElement.lang === 'en' ? 'en-US' : 'fr-FR');
        window.speechSynthesis.speak(utt);
      } catch {}
    };

    const ask = async (question) => {
      const q = question.trim();
      if (!q) return;
      appendMsg('user', `<p>${escapeHtml(q)}</p>`);
      const thinking = appendMsg('bot', '<p class="muted">Recherche en direct dans BloodLink…</p>');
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
        thinking.innerHTML = '<p>Mode hors-ligne : consultez vos pages déjà enregistrées (Carte QR, Participations, Collectes).</p>';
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
      ttsBtn.title = ttsEnabled ? 'Lecture vocale activée' : 'Lecture vocale désactivée';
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

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initAssistant);
  else initAssistant();
})();
