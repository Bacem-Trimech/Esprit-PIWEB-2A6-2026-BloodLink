(() => {
  const FACE_API_JS = 'https://cdn.jsdelivr.net/npm/@vladmandic/face-api@1.7.13/dist/face-api.js';
  const MODEL_URL = 'https://cdn.jsdelivr.net/npm/@vladmandic/face-api@1.7.13/model';
  let modelsReadyPromise = null;

  const ensureFaceModels = () => {
    if (modelsReadyPromise) return modelsReadyPromise;
    modelsReadyPromise = new Promise((resolve, reject) => {
      const boot = async () => {
        try {
          const fa = window.faceapi;
          if (!fa) throw new Error('Moteur Face ID indisponible.');
          await Promise.all([
            fa.nets.tinyFaceDetector.loadFromUri(MODEL_URL),
            fa.nets.faceLandmark68TinyNet.loadFromUri(MODEL_URL),
            fa.nets.faceRecognitionNet.loadFromUri(MODEL_URL),
          ]);
          resolve(fa);
        } catch (e) {
          modelsReadyPromise = null;
          reject(e);
        }
      };
      if (window.faceapi) {
        boot();
        return;
      }
      const s = document.createElement('script');
      s.src = FACE_API_JS;
      s.onload = boot;
      s.onerror = () => {
        modelsReadyPromise = null;
        reject(new Error('Impossible de charger le module Face ID (vérifiez la connexion réseau).'));
      };
      document.head.appendChild(s);
    });
    return modelsReadyPromise;
  };

  const openFaceModal = (modeLabel) => {
    let modal = document.getElementById('bl-faceid-modal');
    if (modal) modal.remove();
    modal = document.createElement('div');
    modal.id = 'bl-faceid-modal';
    modal.className = 'modal-backdrop';
    modal.innerHTML = `
      <div class="modal-card modal-card-sm bl-faceid-card" role="dialog" aria-modal="true" aria-labelledby="bl-faceid-title">
        <header class="modal-header">
          <h3 id="bl-faceid-title">${modeLabel}</h3>
          <button type="button" class="modal-close" data-faceid-close aria-label="Fermer">✕</button>
        </header>
        <div class="bl-faceid-viewport">
          <video id="bl-faceid-video" autoplay playsinline muted></video>
          <div class="bl-faceid-ring" id="bl-faceid-ring"></div>
        </div>
        <p class="muted" id="bl-faceid-msg" style="text-align:center;margin:12px 0 0">Initialisation de la caméra…</p>
        <div class="modal-footer" style="justify-content:center;margin-top:14px">
          <button type="button" class="button button-quiet button-small" data-faceid-close>Annuler</button>
        </div>
      </div>`;
    document.body.appendChild(modal);
    return modal;
  };

  const captureDescriptor = async (modeLabel) => {
    if (!navigator.mediaDevices?.getUserMedia) {
      throw new Error('Caméra non disponible sur cet appareil ou contexte non sécurisé (utilisez localhost ou HTTPS).');
    }
    const modal = openFaceModal(modeLabel);
    const video = modal.querySelector('#bl-faceid-video');
    const msgEl = modal.querySelector('#bl-faceid-msg');
    const ringEl = modal.querySelector('#bl-faceid-ring');
    let stream = null;
    let cancelled = false;

    const cleanup = () => {
      cancelled = true;
      if (stream) stream.getTracks().forEach((t) => t.stop());
      modal.remove();
    };
    modal.querySelectorAll('[data-faceid-close]').forEach((b) => b.addEventListener('click', cleanup));

    try {
      stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user', width: { ideal: 480 }, height: { ideal: 480 } }, audio: false });
      video.srcObject = stream;
      await video.play();
      msgEl.textContent = 'Chargement du capteur biométrique facial…';
      const fa = await ensureFaceModels();
      if (cancelled) return null;

      msgEl.textContent = 'Regardez la caméra bien en face…';
      const opts = new fa.TinyFaceDetectorOptions({ inputSize: 224, scoreThreshold: 0.5 });

      const deadline = Date.now() + 14000;
      while (!cancelled && Date.now() < deadline) {
        const det = await fa.detectSingleFace(video, opts).withFaceLandmarks(true).withFaceDescriptor();
        if (det && det.descriptor) {
          ringEl?.classList.add('is-matched');
          msgEl.textContent = 'Visage capturé avec succès !';
          const vec = Array.from(det.descriptor);
          await new Promise((r) => setTimeout(r, 320));
          cleanup();
          return vec;
        }
        await new Promise((r) => setTimeout(r, 220));
      }
      if (!cancelled) {
        cleanup();
        throw new Error('Aucun visage détecté à temps. Rapprochez-vous avec un bon éclairage.');
      }
      return null;
    } catch (err) {
      cleanup();
      if (err?.name === 'NotAllowedError') {
        throw new Error('Autorisez l’accès à la caméra dans votre navigateur pour utiliser Face ID.');
      }
      throw err;
    }
  };

  window.bloodlinkInitFaceId = () => {
    // 1) Connexion par Face ID Caméra (?page=connexion)
    const loginBtn = document.querySelector('[data-faceid-login]');
    if (loginBtn && !loginBtn.dataset.fidBound) {
      loginBtn.dataset.fidBound = '1';
      const statusEl = document.querySelector('[data-passkey-login-status]');
      loginBtn.addEventListener('click', async () => {
        loginBtn.disabled = true;
        if (statusEl) statusEl.hidden = true;
        try {
          const vec = await captureDescriptor('Connexion Face ID');
          if (!vec) return;
          const email = document.querySelector('#email')?.value?.trim() || '';
          if (statusEl) {
            statusEl.hidden = false;
            statusEl.className = 'notice';
            statusEl.textContent = 'Vérification de votre identité faciale…';
          }
          const res = await fetch('index.php?page=faceid-login', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
            body: JSON.stringify({ descriptor: vec, email }),
          });
          const data = await res.json();
          if (!res.ok || !data.ok) throw new Error(data.error || 'Visage non reconnu.');
          if (statusEl) {
            statusEl.hidden = false;
            statusEl.className = 'notice notice-success';
            statusEl.textContent = `Bienvenue ${data.nom || ''} ! Redirection…`;
          }
          window.location.href = data.redirect || 'index.php';
        } catch (err) {
          if (statusEl) {
            statusEl.hidden = false;
            statusEl.className = 'notice';
            statusEl.textContent = err?.message || 'Échec Face ID.';
          }
        } finally {
          loginBtn.disabled = false;
        }
      });
    }

    // 2) Enregistrement Face ID Caméra (?page=profil)
    const enrollBtn = document.querySelector('[data-faceid-enroll]');
    if (enrollBtn && !enrollBtn.dataset.fidBound) {
      enrollBtn.dataset.fidBound = '1';
      const statusEl = document.querySelector('[data-faceid-status]');
      enrollBtn.addEventListener('click', async () => {
        enrollBtn.disabled = true;
        try {
          const vec = await captureDescriptor('Enregistrer mon visage (Face ID)');
          if (!vec) return;
          const res = await fetch('index.php?page=faceid-enregistrer', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
            body: JSON.stringify({ csrf: enrollBtn.dataset.csrf || '', descriptor: vec }),
          });
          const data = await res.json();
          if (!res.ok || !data.ok) throw new Error(data.error || 'Enregistrement refusé.');
          if (statusEl) {
            statusEl.hidden = false;
            statusEl.className = 'notice notice-success';
            statusEl.textContent = 'Face ID enregistré avec succès ! Rechargement…';
          }
          setTimeout(() => window.location.reload(), 650);
        } catch (err) {
          if (statusEl) {
            statusEl.hidden = false;
            statusEl.className = 'notice';
            statusEl.textContent = err?.message || 'Erreur Face ID.';
          }
        } finally {
          enrollBtn.disabled = false;
        }
      });
    }
  };

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', window.bloodlinkInitFaceId);
  else window.bloodlinkInitFaceId();
})();
