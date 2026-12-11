(() => {
  const b64urlToBuf = (input) => {
    if (input instanceof ArrayBuffer) return input;
    if (ArrayBuffer.isView(input)) return input.buffer;
    const str = String(input || '').replace(/-/g, '+').replace(/_/g, '/');
    const pad = str.length % 4 ? '='.repeat(4 - (str.length % 4)) : '';
    const bin = atob(str + pad);
    const bytes = new Uint8Array(bin.length);
    for (let i = 0; i < bin.length; i++) bytes[i] = bin.charCodeAt(i);
    return bytes.buffer;
  };

  const bufToB64url = (buf) => {
    const bytes = new Uint8Array(buf);
    let bin = '';
    for (let i = 0; i < bytes.byteLength; i++) bin += String.fromCharCode(bytes[i]);
    return btoa(bin).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/g, '');
  };

  const setStatus = (el, text, isError = false) => {
    if (!el) return;
    el.hidden = false;
    el.textContent = text;
    el.className = isError ? 'notice' : 'notice notice-success';
  };

  window.bloodlinkInitPasskeys = () => {
    const supported = !!(window.PublicKeyCredential && navigator.credentials && window.isSecureContext);

    // 1) Connexion biométrique sur ?page=connexion
    const loginBtn = document.querySelector('[data-passkey-login]');
    if (loginBtn && !loginBtn.dataset.pkBound) {
      loginBtn.dataset.pkBound = '1';
      const statusEl = document.querySelector('[data-passkey-login-status]');
      if (!supported) {
        loginBtn.disabled = true;
        loginBtn.title = 'Nécessite HTTPS ou localhost sur un appareil compatible.';
      }
      loginBtn.addEventListener('click', async () => {
        if (!supported) {
          setStatus(statusEl, 'La biométrie nécessite HTTPS (ou localhost) sur un navigateur compatible.', true);
          return;
        }
        const emailInput = document.querySelector('#email');
        const email = emailInput ? emailInput.value.trim() : '';
        loginBtn.disabled = true;
        setStatus(statusEl, 'Vérification biométrique en cours (Face ID / Empreinte / Windows Hello)…');
        try {
          const startRes = await fetch('index.php?page=passkey-login-start', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
            body: JSON.stringify({ email }),
          });
          const startData = await startRes.json();
          if (!startRes.ok || !startData.ok) {
            throw new Error(startData.error || 'Impossible de démarrer la connexion biométrique.');
          }
          const pk = startData.publicKey;
          pk.challenge = b64urlToBuf(pk.challenge);
          if (Array.isArray(pk.allowCredentials)) {
            pk.allowCredentials = pk.allowCredentials.map((c) => ({ ...c, id: b64urlToBuf(c.id) }));
          }
          const assertion = await navigator.credentials.get({ publicKey: pk });
          if (!assertion) throw new Error('Authentification annulée.');

          const finishRes = await fetch('index.php?page=passkey-login-finish', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
            body: JSON.stringify({
              id: bufToB64url(assertion.rawId),
              clientDataJSON: bufToB64url(assertion.response.clientDataJSON),
              authenticatorData: bufToB64url(assertion.response.authenticatorData),
              signature: bufToB64url(assertion.response.signature),
              userHandle: assertion.response.userHandle ? bufToB64url(assertion.response.userHandle) : null,
            }),
          });
          const finishData = await finishRes.json();
          if (!finishRes.ok || !finishData.ok) {
            throw new Error(finishData.error || 'Échec de la vérification biométrique.');
          }
          setStatus(statusEl, 'Identité confirmée ! Redirection en cours…');
          window.location.href = finishData.redirect || 'index.php';
        } catch (err) {
          const msg = err?.name === 'NotAllowedError'
            ? 'Authentification biométrique annulée ou expirée.'
            : (err?.message || 'Erreur biométrique.');
          setStatus(statusEl, msg, true);
        } finally {
          loginBtn.disabled = false;
        }
      });
    }

    // 2) Enregistrement d'une clé biométrique sur ?page=profil
    const regBtn = document.querySelector('[data-passkey-register]');
    if (regBtn && !regBtn.dataset.pkBound) {
      regBtn.dataset.pkBound = '1';
      const statusEl = document.querySelector('[data-passkey-register-status]');
      const labelInput = document.querySelector('[data-passkey-label]');
      if (!supported) {
        regBtn.disabled = true;
        setStatus(statusEl, 'Pour enregistrer Face ID / Empreinte / Windows Hello, ouvrez le site en HTTPS ou localhost.', true);
      }
      regBtn.addEventListener('click', async () => {
        if (!supported) return;
        const csrf = regBtn.dataset.csrf || '';
        regBtn.disabled = true;
        setStatus(statusEl, 'Confirmez avec Face ID, Touch ID, Empreinte ou Windows Hello…');
        try {
          const startRes = await fetch('index.php?page=passkey-register-start', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
            body: JSON.stringify({ csrf }),
          });
          const startData = await startRes.json();
          if (!startRes.ok || !startData.ok) {
            throw new Error(startData.error || 'Impossible de préparer la clé biométrique.');
          }
          const pk = startData.publicKey;
          pk.challenge = b64urlToBuf(pk.challenge);
          pk.user.id = b64urlToBuf(pk.user.id);
          if (Array.isArray(pk.excludeCredentials)) {
            pk.excludeCredentials = pk.excludeCredentials.map((c) => ({ ...c, id: b64urlToBuf(c.id) }));
          }

          const cred = await navigator.credentials.create({ publicKey: pk });
          if (!cred) throw new Error('Enregistrement annulé.');

          const transports = typeof cred.response.getTransports === 'function' ? cred.response.getTransports() : [];
          const finishRes = await fetch('index.php?page=passkey-register-finish', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
            body: JSON.stringify({
              csrf,
              label: labelInput ? labelInput.value.trim() : '',
              transports,
              clientDataJSON: bufToB64url(cred.response.clientDataJSON),
              attestationObject: bufToB64url(cred.response.attestationObject),
            }),
          });
          const finishData = await finishRes.json();
          if (!finishRes.ok || !finishData.ok) {
            throw new Error(finishData.error || 'Enregistrement biométrique refusé.');
          }
          setStatus(statusEl, `Appareil « ${finishData.label} » enregistré ! Rechargement…`);
          setTimeout(() => window.location.reload(), 700);
        } catch (err) {
          const msg = err?.name === 'NotAllowedError'
            ? 'Enregistrement annulé ou appareil déjà enregistré.'
            : (err?.message || 'Erreur lors de l’activation biométrique.');
          setStatus(statusEl, msg, true);
        } finally {
          regBtn.disabled = false;
        }
      });
    }
  };

  document.addEventListener('DOMContentLoaded', window.bloodlinkInitPasskeys);
})();
