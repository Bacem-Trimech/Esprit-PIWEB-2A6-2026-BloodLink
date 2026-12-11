(() => {
  const loadTesseract = () =>
    new Promise((resolve, reject) => {
      if (window.Tesseract) return resolve(window.Tesseract);
      const s = document.createElement('script');
      s.src = 'https://cdn.jsdelivr.net/npm/tesseract.js@5/dist/tesseract.min.js';
      s.onload = () => resolve(window.Tesseract);
      s.onerror = () => reject(new Error('Impossible de charger le moteur OCR.'));
      document.head.appendChild(s);
    });

  const parseMedicalText = (text) => {
    const out = {};
    const blood = /\b(AB|A|B|O)\s*([+-])\b/i.exec(text);
    if (blood) out.groupe_sanguin = blood[1].toUpperCase() + blood[2];
    const bp = /\b(1\d{2}|[789]\d)\s*[\/\-]\s*(1[0-4]\d|[4-9]\d)\b/.exec(text);
    if (bp) {
      out.tension_systolique = bp[1];
      out.tension_diastolique = bp[2];
    }
    const hb = /(?:hb|h[ée]moglobine)[^\d]{0,12}(\d{2}(?:[.,]\d)?)/i.exec(text);
    if (hb) out.hemoglobine = hb[1].replace(',', '.');
    const wt = /(?:poids|weight|kg)[^\d]{0,10}(\d{2,3}(?:[.,]\d)?)/i.exec(text);
    if (wt) out.poids = wt[1].replace(',', '.');
    return out;
  };

  window.bloodlinkInitOcr = () => {
    document.querySelectorAll('[data-ocr-trigger]').forEach((btn) => {
      if (btn.dataset.ocrBound) return;
      btn.dataset.ocrBound = '1';
      const form = btn.closest('form');
      const status = form?.querySelector('[data-ocr-status]');
      const fileInput = document.createElement('input');
      fileInput.type = 'file';
      fileInput.accept = 'image/*';
      fileInput.capture = 'environment';
      fileInput.hidden = true;
      btn.after(fileInput);

      btn.addEventListener('click', () => fileInput.click());
      fileInput.addEventListener('change', async () => {
        const file = fileInput.files?.[0];
        if (!file || !form) return;
        btn.disabled = true;
        if (status) {
          status.hidden = false;
          status.className = 'notice';
          status.textContent = 'Analyse OCR en cours sur le document…';
        }
        try {
          const T = await loadTesseract();
          const res = await T.recognize(file, 'fra+eng');
          const found = parseMedicalText(res?.data?.text || '');
          const keys = Object.keys(found);
          if (!keys.length) {
            if (status) status.textContent = 'Texte lu, mais aucun champ médical structuré (groupe, tension, hémoglobine) n’a été détecté.';
          } else {
            keys.forEach((k) => {
              const el = form.elements.namedItem(k);
              if (el && 'value' in el) el.value = found[k];
            });
            if (status) {
              status.className = 'notice notice-success';
              status.textContent = 'Champs détectés et pré-remplis par OCR : ' + keys.map((k) => `${k} = ${found[k]}`).join(' · ');
            }
          }
        } catch (err) {
          if (status) status.textContent = err?.message || 'Erreur OCR.';
        } finally {
          btn.disabled = false;
          fileInput.value = '';
        }
      });
    });
  };

  document.addEventListener('DOMContentLoaded', window.bloodlinkInitOcr);
})();
