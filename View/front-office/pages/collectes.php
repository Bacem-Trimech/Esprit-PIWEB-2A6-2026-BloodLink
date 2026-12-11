<div class="page-wrap">
  <div class="page-intro banner-collectes">
    <div>
      <span class="eyebrow">CALENDRIER DES CAMPAGNES DE DON</span>
      <h1>Collectes de sang en cours et à venir</h1>
      <p>Filtrez les collectes longue durée ou programmées dans le futur selon vos dates et votre tranche horaire (ex. entre 10:00 et 12:00).</p>
    </div>
    <div class="banner-stat-cluster">
      <div class="banner-metric-pill">
        <strong data-count><?= count($items) ?></strong>
        <span>Collecte(s) ouverte(s)</span>
      </div>
      <div class="banner-metric-pill">
        <strong>En ligne</strong>
        <span>Réservation immédiate</span>
      </div>
    </div>
  </div>
  <?php if (!empty($eligibilite['en_delai_12_semaines'])): ?>
  <div class="cooldown-banner">
    <div>
      <span class="eyebrow">DÉLAI DE RÉCUPÉRATION DE 12 SEMAINES</span>
      <h3>Votre dernier don date du <?= e(date('d/m/Y', strtotime((string)$eligibilite['dernier_don_le']))) ?> (<?= e((string)$eligibilite['dernier_don_titre']) ?>)</h3>
      <p>Par sécurité médicale, vous ne pouvez pas réserver une collecte ayant lieu avant le <strong><?= e(date('d/m/Y', strtotime((string)$eligibilite['prochain_don_le']))) ?></strong>.</p>
    </div>
    <div class="cooldown-timer-box">
      <small>Temps restant avant prochain don</small>
      <strong class="cooldown-timer" data-cooldown-until="<?= e((string)$eligibilite['prochain_don_iso']) ?>"><?= (int)$eligibilite['jours_restants'] ?> jour(s)</strong>
    </div>
  </div>
  <?php endif; ?>

  <!-- Barre de filtrage par Dates (Du / Au) et Horaires 24h (ex. entre 10:00 et 12:00) -->
  <section class="filter-bar-panel" data-collecte-filter-root="#public-collectes-grid [data-filter-item]">
    <div class="filter-bar-grid filter-cols-5">
      <div class="field">
        <label for="pub-f-q">Ville, centre ou titre</label>
        <input id="pub-f-q" type="search" data-filter-query placeholder="Tunis, Ariana, centre…">
      </div>
      <div class="field">
        <label for="pub-f-d1">Date : Du</label>
        <input id="pub-f-d1" type="date" data-filter-date-from>
      </div>
      <div class="field">
        <label for="pub-f-d2">Au (inclus)</label>
        <input id="pub-f-d2" type="date" data-filter-date-to>
      </div>
      <div class="field">
        <label for="pub-f-t1">De</label>
        <select id="pub-f-t1" data-filter-time-from>
          <option value="">Toute heure</option>
          <?php for ($h = 6; $h <= 22; $h++): $hm = sprintf('%02d:00', $h); ?>
            <option value="<?= $hm ?>"><?= $hm ?></option>
          <?php endfor; ?>
        </select>
      </div>
      <div class="field">
        <label for="pub-f-t2">À</label>
        <select id="pub-f-t2" data-filter-time-to>
          <option value="">Toute heure</option>
          <?php for ($h = 7; $h <= 23; $h++): $hm = sprintf('%02d:00', $h); ?>
            <option value="<?= $hm ?>"><?= $hm ?></option>
          <?php endfor; ?>
        </select>
      </div>
      <div class="filter-bar-actions">
        <button type="button" class="button button-quiet button-small" data-filter-reset>Réinitialiser</button>
        <span class="filter-count-pill" data-filter-count><?= count($items) ?> collecte(s)</span>
      </div>
    </div>
  </section>

  <?php $isSingleCol = (count($items) === 1); ?>
  <div class="collectes-showcase-grid <?= $isSingleCol ? 'has-featured-duo' : '' ?>" id="public-collectes-grid">
    <?php foreach ($items as $c):
      $aDonneIci = !empty($eligibilite['collectes_donnees'][(int)$c['id']]);
      $imgSrc = !empty($c['image_url']) ? (string)$c['image_url'] : 'View/assets/img/collecte-centre.svg';
      $nbCreneaux = (int)($c['nb_creneaux'] ?? 0);
      $placesLibres = (int)($c['places_libres'] ?? 0);
      $dStart = date('Y-m-d', strtotime($c['debut']));
      $dEnd = date('Y-m-d', strtotime($c['fin']));
      $tStart = date('H:i', strtotime($c['debut']));
      $tEnd = date('H:i', strtotime($c['fin']));
      $enCours = strtotime($c['debut']) <= time() && strtotime($c['fin']) >= time();
      $multiDay = ($dStart !== $dEnd);
    ?>
    <article class="collecte-showcase-card"
             data-filter-item
             data-start-date="<?= e($dStart) ?>"
             data-end-date="<?= e($dEnd) ?>"
             data-start-time="<?= e($tStart) ?>"
             data-end-time="<?= e($tEnd) ?>"
             data-slot-times="<?= e((string)($c['horaires_resume'] ?? '')) ?>">
      <a class="collecte-media-link" href="index.php?page=collecte&id=<?= (int)$c['id'] ?>">
        <img class="collecte-cover-img" src="<?= e($imgSrc) ?>" alt="<?= e($c['titre']) ?>">
        <div class="collecte-media-overlay">
          <div class="collecte-overlay-top">
            <span class="collecte-city-pill">📍 <?= e($c['ville']) ?></span>
            <?php if ($aDonneIci): ?>
              <span class="badge-inline badge-ok">✓ Vous avez donné ici</span>
            <?php elseif ($enCours): ?>
              <span class="collecte-status-pill">● En cours<?= $multiDay ? ' (Longue durée)' : '' ?></span>
            <?php else: ?>
              <span class="collecte-status-pill">📅 Programmée<?= $multiDay ? ' (Plusieurs jours)' : '' ?></span>
            <?php endif; ?>
          </div>
          <div class="collecte-date-chip">
            <?php if ($multiDay): ?>
              📅 Du <?= e(date('d/m/Y', strtotime($c['debut']))) ?> au <?= e(date('d/m/Y', strtotime($c['fin']))) ?> · <?= e($tStart) ?> – <?= e($tEnd) ?>
            <?php else: ?>
              📅 <?= e(date('d/m/Y', strtotime($c['debut']))) ?> · <?= e($tStart) ?> – <?= e($tEnd) ?>
            <?php endif; ?>
          </div>
        </div>
      </a>
      <div class="collecte-showcase-body">
        <span class="collecte-org-tag">ORGANISÉ PAR <?= e(mb_strtoupper((string)($c['nom_organisation'] ?: 'BloodLink'))) ?></span>
        <h2><a href="index.php?page=collecte&id=<?= (int)$c['id'] ?>"><?= e($c['titre']) ?></a></h2>
        <p class="collecte-address-line">🏢 <?= e($c['adresse']) ?>, <?= e($c['ville']) ?></p>
        <?php if (!empty($c['message_accueil'])): ?>
          <p class="collecte-welcome-snippet"><?= e($c['message_accueil']) ?></p>
        <?php endif; ?>
        <div class="collecte-showcase-footer">
          <div class="collecte-slots-meta">
            <?php if ($nbCreneaux > 0): ?>
              <strong><?= $placesLibres ?> place(s) disponible(s)</strong>
              <small>Réparties sur <?= $nbCreneaux ?> créneau(x) (<?= e($tStart) ?>–<?= e($tEnd) ?>)</small>
            <?php else: ?>
              <strong>Accueil sur place ouvert</strong>
              <small>Horaires : <?= e($tStart) ?> à <?= e($tEnd) ?></small>
            <?php endif; ?>
          </div>
          <div style="display:flex;gap:8px;flex-wrap:wrap">
            <a class="button button-outline button-small" href="index.php?page=carte&focus=collecte-<?= (int)$c['id'] ?>">🧭 Itinéraire</a>
            <a class="button button-primary button-small" href="index.php?page=collecte&id=<?= (int)$c['id'] ?>">Choisir un créneau →</a>
          </div>
        </div>
      </div>
    </article>
    <?php endforeach; ?>
    <?php if ($isSingleCol): ?>
    <aside class="donor-prep-bento" data-reveal>
      <div>
        <span class="clinical-eyebrow" style="margin-bottom:10px"><span class="clinical-pulse-dot" aria-hidden="true"></span>Avant de réserver</span>
        <h3>Conditions & déroulement</h3>
        <p>Chaque collecte est encadrée par une équipe médicale agréée avec examen pré-don inclus.</p>
      </div>
      <ul class="donor-prep-list">
        <li><span class="donor-prep-dot" aria-hidden="true"></span>Délai légal : 12 semaines entre deux dons</li>
        <li><span class="donor-prep-dot" aria-hidden="true"></span>Confirmation immédiate & code de réservation personnel</li>
        <li><span class="donor-prep-dot" aria-hidden="true"></span>Dépistages biologiques consultables dans votre espace</li>
      </ul>
      <div style="display:flex;gap:10px;flex-wrap:wrap">
        <a class="button button-outline button-small" href="index.php?page=sos">Voir les alertes SOS urgentes →</a>
      </div>
    </aside>
    <?php endif; ?>
  </div>
  <?php if (!$items): ?><div class="empty-state"><h2>Aucune collecte à venir</h2><p>Revenez bientôt.</p></div><?php endif; ?>
</div>

