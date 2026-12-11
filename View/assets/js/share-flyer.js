(() => {
  const drawFlyer = (opts) => {
    const c = document.createElement('canvas');
    c.width = 1080;
    c.height = 1080;
    const ctx = c.getContext('2d');

    const grad = ctx.createLinearGradient(0, 0, 1080, 1080);
    if (opts.kind === 'sos') {
      grad.addColorStop(0, '#9f1239');
      grad.addColorStop(0.55, '#e11d48');
      grad.addColorStop(1, '#1e1b4b');
    } else {
      grad.addColorStop(0, '#e11d48');
      grad.addColorStop(0.55, '#4f46e5');
      grad.addColorStop(1, '#0284c7');
    }
    ctx.fillStyle = grad;
    ctx.fillRect(0, 0, 1080, 1080);

    // Subtle frosted card
    ctx.fillStyle = 'rgba(255,255,255,0.14)';
    ctx.beginPath();
    ctx.roundRect(72, 72, 936, 936, 48);
    ctx.fill();
    ctx.strokeStyle = 'rgba(255,255,255,0.35)';
    ctx.lineWidth = 3;
    ctx.stroke();

    ctx.fillStyle = '#ffffff';
    ctx.font = '800 34px system-ui, -apple-system, sans-serif';
    ctx.fillText('BLOODLINK TUNISIE', 130, 165);

    if (opts.kind === 'sos') {
      ctx.fillStyle = '#fecdd3';
      ctx.font = '800 30px system-ui, sans-serif';
      ctx.fillText('URGENCE TRANSFUSIONNELLE · SOS SANG', 130, 240);

      ctx.fillStyle = '#ffffff';
      ctx.font = '900 170px system-ui, sans-serif';
      ctx.fillText(opts.groupe || 'O-', 130, 445);

      ctx.font = '800 48px system-ui, sans-serif';
      ctx.fillText((opts.lieu || 'Hôpital').slice(0, 32), 130, 560);

      ctx.fillStyle = '#e0e7ff';
      ctx.font = '600 38px system-ui, sans-serif';
      ctx.fillText('Ville : ' + (opts.ville || 'Tunisie'), 130, 635);
      ctx.fillText('Contact : ' + (opts.tel || ''), 130, 705);

      ctx.fillStyle = '#ffffff';
      ctx.font = '700 32px system-ui, sans-serif';
      ctx.fillText('Partagez cette affiche pour sauver une vie aujourd’hui.', 130, 860);
    } else {
      ctx.fillStyle = '#fde68a';
      ctx.font = '800 30px system-ui, sans-serif';
      ctx.fillText('CARTE D’IMPACT DONNEUR SOLIDAIRE', 130, 245);

      ctx.fillStyle = '#ffffff';
      ctx.font = '900 132px system-ui, sans-serif';
      ctx.fillText(`${opts.lives || 3} VIES`, 130, 420);
      ctx.font = '800 62px system-ui, sans-serif';
      ctx.fillText('POTENTIELLEMENT SAUVÉES', 130, 505);

      ctx.fillStyle = '#e0e7ff';
      ctx.font = '700 42px system-ui, sans-serif';
      ctx.fillText((opts.name || 'Donneur BloodLink') + ` · ${opts.dons || 1} don(s) validé(s)`, 130, 640);

      ctx.fillStyle = '#ffffff';
      ctx.font = '600 32px system-ui, sans-serif';
      ctx.fillText('Rejoignez le mouvement sur BloodLink Tunisie.', 130, 860);
    }

    ctx.fillStyle = 'rgba(255,255,255,0.75)';
    ctx.font = '600 24px system-ui, sans-serif';
    ctx.fillText('Portail Santé & Don de Sang · ESPRIT PIWEB', 130, 945);
    return c;
  };

  window.bloodlinkInitShareFlyers = () => {
    document.querySelectorAll('[data-share-flyer]').forEach((btn) => {
      if (btn.dataset.sfBound) return;
      btn.dataset.sfBound = '1';
      btn.addEventListener('click', async () => {
        const canvas = drawFlyer({
          kind: btn.dataset.shareFlyer,
          groupe: btn.dataset.flyerGroupe,
          lieu: btn.dataset.flyerLieu,
          ville: btn.dataset.flyerVille,
          tel: btn.dataset.flyerTel,
          name: btn.dataset.flyerName,
          lives: btn.dataset.flyerLives,
          dons: btn.dataset.flyerDons,
        });
        canvas.toBlob(async (blob) => {
          if (!blob) return;
          const file = new File([blob], `bloodlink-${btn.dataset.shareFlyer}.png`, { type: 'image/png' });
          if (navigator.canShare && navigator.canShare({ files: [file] })) {
            try {
              await navigator.share({ title: 'BloodLink Tunisie', text: 'Partage solidaire BloodLink', files: [file] });
              return;
            } catch {}
          }
          const url = URL.createObjectURL(blob);
          const a = document.createElement('a');
          a.href = url;
          a.download = file.name;
          a.click();
          setTimeout(() => URL.revokeObjectURL(url), 4000);
        }, 'image/png');
      });
    });
  };

  document.addEventListener('DOMContentLoaded', window.bloodlinkInitShareFlyers);
})();
