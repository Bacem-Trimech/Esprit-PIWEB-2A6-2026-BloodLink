(() => {
  const initPdfDoc = () => {
    const qel = document.getElementById('pdf-qr-box');
    if (qel && qel.dataset.code && typeof window.qrcode === 'function') {
      const q = window.qrcode(0, 'M');
      q.addData(qel.dataset.code);
      q.make();
      qel.innerHTML = q.createSvgTag({ cellSize: 4, margin: 2 });
    }
    document.getElementById('btn-print-doc')?.addEventListener('click', () => window.print());
    document.getElementById('btn-back-doc')?.addEventListener('click', (e) => {
      if (window.history.length > 1) {
        e.preventDefault();
        window.history.back();
      }
    });
  };

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initPdfDoc);
  else initPdfDoc();
})();
