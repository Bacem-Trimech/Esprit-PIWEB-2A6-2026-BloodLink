<?php
  $aDonneDansCetteCollecte = !empty($eligibilite['collectes_donnees'][(int)$detail['id']]);
  $bloqueParDelai12s = !empty($eligibilite['prochain_don_le']) && strtotime($detail['debut']) < strtotime((string)$eligibilite['prochain_don_le']);
  $heroImg = !empty($detail['image_url']) ? (string)$detail['image_url'] : 'View/assets/img/collecte-centre.svg';
  $galeriePhotos = !empty($detail['galerie']) && is_array($detail['galerie'])
      ? array_slice($detail['galerie'], 0, CollecteSang::MAX_GALERIE_IMAGES)
      : [$heroImg, 'View/assets/img/collecte-mobile.svg', 'View/assets/img/collecte-campus.svg'];
  $totalPlacesLibres = 0;
  foreach ($slots as $sl) {
      if ($sl['statut'] === 'OUVERT') {
          $totalPlacesLibres += max(0, (int)$sl['capacite'] - (int)$sl['places_prises']);
      }
  }
  $dStart = date('Y-m-d', strtotime($detail['debut']));
  $dEnd = date('Y-m-d', strtotime($detail['fin']));
  $multiDay = ($dStart !== $dEnd);
  $userWaitlist = $moduleData['waitlist'] ?? [];
?>
<div class="page-wrap">
  <a class="back-link" href="index.php?page=collectes">← Retour à toutes les collectes</a>
  <?php foreach ($errors as $err): ?><p class="notice"><?= e($err) ?></p><?php endforeach; ?>
  <?php if ($message): ?><p class="notice"><?= e($message) ?></p><?php endif; ?>

  <?php if ($aDonneDansCetteCollecte): ?>
  <div class="cooldown-banner cooldown-banner-done">
    <div>
      <h3>Vous avez déjà effectué un don lors de cette collecte</h3>
      <p>Don enregistré le <strong><?= e(date('d/m/Y à H:i', strtotime((string)$eligibilite['collectes_donnees'][(int)$detail['id']]))) ?></strong>. Merci pour votre engagement !</p>
    </div>
    <?php if (!empty($eligibilite['en_delai_12_semaines'])): ?>
    <div class="cooldown-timer-box">
      <small>Prochain don possible dans</small>
      <strong class="cooldown-timer" data-cooldown-until="<?= e((string)$eligibilite['prochain_don_iso']) ?>"><?= (int)$eligibilite['jours_restants'] ?> jour(s)</strong>
    </div>
    <?php endif; ?>
  </div>
  <?php elseif ($bloqueParDelai12s): ?>
  <div class="cooldown-banner">
    <div>
      <h3>Cette collecte a lieu avant la fin de votre délai de récupération (12 semaines)</h3>
      <p>Votre dernier don a été effectué le <strong><?= e(date('d/m/Y', strtotime((string)$eligibilite['dernier_don_le']))) ?></strong>. Vous pourrez participer à une collecte à partir du <strong><?= e(date('d/m/Y', strtotime((string)$eligibilite['prochain_don_le']))) ?></strong>.</p>
    </div>
    <div class="cooldown-timer-box">
      <small>Déblocage dans</small>
      <strong class="cooldown-timer" data-cooldown-until="<?= e((string)$eligibilite['prochain_don_iso']) ?>"><?= (int)$eligibilite['jours_restants'] ?> jour(s)</strong>
    </div>
  </div>
  <?php endif; ?>

  <article class="collecte-hero-card">
    <div class="collecte-hero-gallery-left">
      <div class="hero-main-photo-frame">
        <img id="hero-main-photo" src="<?= e($galeriePhotos[0]) ?>" alt="<?= e($detail['titre']) ?>">
        <span class="hero-photo-counter"><?= count($galeriePhotos) ?> photo(s) du lieu</span>
      </div>
      <div class="hero-thumbs-strip" role="region" aria-label="Galerie photos de la collecte">
        <?php foreach ($galeriePhotos as $idx => $gUrl): ?>
          <button type="button" class="hero-thumb-btn <?= $idx === 0 ? 'active' : '' ?>" data-gallery-thumb="<?= e($gUrl) ?>" data-gallery-target="#hero-main-photo" aria-label="Voir photo <?= $idx + 1 ?>">
            <img src="<?= e($gUrl) ?>" alt="Miniature <?= $idx + 1 ?>">
          </button>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="collecte-hero-content">
      <div class="collecte-hero-badges">
        <span class="pill">Collecte ouverte</span>
        <span class="sos-city-tag"><?= e($detail['ville']) ?></span>
        <?php if ($detail['nom_organisation']): ?>
          <span class="badge-inline badge-neutral"><?= e($detail['nom_organisation']) ?></span>
        <?php endif; ?>
      </div>
      <h1><?= e($detail['titre']) ?></h1>
      <p class="collecte-hero-address"><strong>Lieu d’accueil :</strong> <?= e($detail['adresse']) ?>, <?= e($detail['ville']) ?></p>
      <?php if (!empty($detail['message_accueil'])): ?>
        <div class="collecte-hero-welcome">
          <strong>Consignes du centre aux donneurs :</strong>
          <p><?= e($detail['message_accueil']) ?></p>
        </div>
      <?php endif; ?>
      <div class="collecte-hero-facts">
        <div class="hero-fact-tile">
          <small>PÉRIODE DE COLLECTE</small>
          <strong><?= $multiDay ? 'Du ' . e(date('d/m/Y', strtotime($detail['debut']))) . ' au ' . e(date('d/m/Y', strtotime($detail['fin']))) : e(date('d/m/Y', strtotime($detail['debut']))) ?></strong>
        </div>
        <div class="hero-fact-tile">
          <small>HORAIRES</small>
          <strong><?= e(date('H:i', strtotime($detail['debut']))) ?> – <?= e(date('H:i', strtotime($detail['fin']))) ?></strong>
        </div>
        <div class="hero-fact-tile">
          <small>DISPONIBILITÉ EN LIGNE</small>
          <strong><?= count($slots) > 0 ? $totalPlacesLibres . ' place(s) sur ' . count($slots) . ' créneau(x)' : 'Accueil direct sur place' ?></strong>
        </div>
      </div>
      <?php if (!empty($detail['contact_public'])): ?>
        <p class="collecte-hero-contact">Contact organisateur : <a href="mailto:<?= e($detail['contact_public']) ?>"><?= e($detail['contact_public']) ?></a></p>
      <?php endif; ?>
      <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:10px">
        <a class="button button-outline button-small" href="index.php?page=carte&focus=collecte-<?= (int)$detail['id'] ?>">
          <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="3 11 22 2 13 21 11 13 3 11"/></svg>
          <span>Itinéraire sur la carte</span>
        </a>
        <a class="button button-quiet button-small" href="index.php?page=export-ics&id=<?= (int)$detail['id'] ?>">
          <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
          <span>Ajouter au calendrier (.ics)</span>
        </a>
        <a class="button button-quiet button-small" href="index.php?page=eligibilite">
          <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
          <span>Test d’éligibilité (30s)</span>
        </a>
      </div>
    </div>
  </article>

  <section class="panel slots-booking-panel" data-collecte-filter-root="#detail-slots-grid [data-filter-item]">
    <div class="panel-heading">
      <div>
        <h2>Créneaux horaires disponibles</h2>
        <p class="muted">Choisissez ou filtrez votre tranche horaire (ex. entre 10:00 et 12:00).</p>
      </div>
      <?php if (count($slots) > 0): ?>
        <div class="slots-inline-filter">
          <label>Entre
            <select data-filter-time-from aria-label="Heure de début">
              <option value="">Toute heure</option>
              <?php for ($h = 6; $h <= 22; $h++): $hm = sprintf('%02d:00', $h); ?>
                <option value="<?= $hm ?>"><?= $hm ?></option>
              <?php endfor; ?>
            </select>
          </label>
          <label>et
            <select data-filter-time-to aria-label="Heure de fin">
              <option value="">Toute heure</option>
              <?php for ($h = 7; $h <= 23; $h++): $hm = sprintf('%02d:00', $h); ?>
                <option value="<?= $hm ?>"><?= $hm ?></option>
              <?php endfor; ?>
            </select>
          </label>
          <button type="button" class="button button-quiet button-small" data-filter-reset>Tous</button>
          <span class="pill" data-filter-count><?= count($slots) ?> créneau(x)</span>
        </div>
      <?php endif; ?>
    </div>

    <?php if (count($slots) > 0): ?>
      <div class="slot-cards-grid" id="detail-slots-grid">
        <?php foreach ($slots as $s):
          $cap = max(1, (int)$s['capacite']);
          $prises = (int)$s['places_prises'];
          $libres = max(0, $cap - $prises);
          $pctOcc = min(100, round(($prises / $cap) * 100));
          $estComplet = ($libres <= 0 || $s['statut'] !== 'OUVERT');
          $sDate = date('Y-m-d', strtotime($s['debut']));
          $sStart = date('H:i', strtotime($s['debut']));
          $sEnd = date('H:i', strtotime($s['fin']));
          $wlStatut = $userWaitlist[(int)$s['id']] ?? null;
        ?>
        <article class="slot-booking-card <?= $estComplet ? 'slot-card-full' : '' ?>"
                 data-filter-item
                 data-start-date="<?= e($sDate) ?>"
                 data-end-date="<?= e($sDate) ?>"
                 data-start-time="<?= e($sStart) ?>"
                 data-end-time="<?= e($sEnd) ?>">
          <div class="slot-card-top">
            <div class="slot-time-badge">
              <span>Créneau</span>
              <strong><?= e($sStart) ?> – <?= e($sEnd) ?></strong>
            </div>
            <?php if ($estComplet): ?>
              <span class="badge-inline badge-danger">Complet</span>
            <?php else: ?>
              <span class="badge-inline badge-ok"><?= $libres ?> / <?= $cap ?> libre(s)</span>
            <?php endif; ?>
          </div>
          <div class="slot-progress-bar">
            <div style="width:<?= $pctOcc ?>%"></div>
          </div>
          <div class="slot-card-bottom">
            <small><?= e(date('d/m/Y', strtotime($s['debut']))) ?></small>
            <?php if ($current && $current['role'] === 'DONNEUR' && !$estComplet): ?>
              <?php if ($aDonneDansCetteCollecte): ?>
                <span class="badge-inline badge-ok">Don effectué ici</span>
              <?php elseif ($bloqueParDelai12s): ?>
                <span class="badge-inline badge-warn">Délai 12 sem.</span>
              <?php else: ?>
                <form method="post" action="index.php?page=reserver">
                  <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
                  <input type="hidden" name="creneau_id" value="<?= (int)$s['id'] ?>">
                  <button class="button button-primary button-small">Réserver ce créneau</button>
                </form>
              <?php endif; ?>
            <?php elseif ($current && $current['role'] === 'DONNEUR' && $estComplet): ?>
              <?php if ($wlStatut !== null): ?>
                <span class="badge-inline badge-ok">Inscrit sur liste d’attente</span>
              <?php else: ?>
                <form method="post" action="index.php?page=waitlist-rejoindre">
                  <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
                  <input type="hidden" name="collecte_id" value="<?= (int)$detail['id'] ?>">
                  <input type="hidden" name="creneau_id" value="<?= (int)$s['id'] ?>">
                  <button class="button button-outline button-small">Rejoindre la liste d’attente</button>
                </form>
              <?php endif; ?>
            <?php elseif (!$current && !$estComplet): ?>
              <a class="button button-outline button-small" href="index.php?page=connexion">Se connecter pour réserver</a>
            <?php endif; ?>
          </div>
        </article>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <div class="walkin-welcome-card">
        <div>
          <h3>Accueil direct sur place sans rendez-vous</h3>
          <p>Cette collecte accueille les donneurs directement sur place le <strong><?= e(date('d/m/Y', strtotime($detail['debut']))) ?></strong> entre <strong><?= e(date('H:i', strtotime($detail['debut']))) ?> et <?= e(date('H:i', strtotime($detail['fin']))) ?></strong> à l’adresse <strong><?= e($detail['adresse']) ?>, <?= e($detail['ville']) ?></strong>.</p>
        </div>
        <?php if ($current && $current['role'] === 'DONNEUR'): ?>
          <a class="button button-outline" href="index.php?page=mon-qr">Afficher mon QR donneur</a>
        <?php elseif (!$current): ?>
          <a class="button button-primary" href="index.php?page=connexion">Se connecter</a>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </section>
</div>
