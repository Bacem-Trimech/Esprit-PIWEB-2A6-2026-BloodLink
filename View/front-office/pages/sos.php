<?php
$isStaffProfile = ($current && in_array($current['role'] ?? '', Utilisateur::ROLES_STAFF, true));
?>
<div class="<?= $isStaffProfile ? 'staff-profile-wrap' : 'page-wrap' ?>">
<?php if (!$isStaffProfile): ?>
  <?php foreach ($errors as $err): ?><p class="notice"><?= e($err) ?></p><?php endforeach; ?>
  <?php if ($message): ?><p class="notice"><?= e($message) ?></p><?php endif; ?>
<?php endif; ?>

<div class="page-intro banner-sos">
  <div>
    <span class="eyebrow">URGENCE TRANSFUSIONNELLE (VALIDITÉ 2 HEURES)</span>
    <h1>Alertes SOS sang en cours</h1>
    <p>Appels urgents publiés par les proches ou services hospitaliers. Toute annonce expire automatiquement au bout de 2 heures.</p>
  </div>
  <div class="banner-stat-cluster">
    <div class="banner-metric-pill">
      <strong data-count><?= count($items) ?></strong>
      <span>Alerte(s) active(s)</span>
    </div>
    <a class="button button-primary" href="index.php?page=sos-nouveau">+ Publier une alerte SOS</a>
  </div>
</div>
<div class="sos-grid">
  <?php foreach ($items as $a):
    $allCompat = SosController::compatibles($a['groupe_receveur']);
    $otherCompat = array_values(array_filter($allCompat, static fn(string $g): bool => $g !== $a['groupe_receveur']));
  ?>
  <article class="sos-alert-card">
    <header class="sos-card-top">
      <div class="sos-wanted-badge">
        <span class="sos-drop-icon">♥</span>
        <div>
          <small>GROUPE RECHERCHÉ EN URGENCE</small>
          <strong>RECEVEUR <?= e($a['groupe_receveur']) ?></strong>
        </div>
      </div>
      <span class="sos-countdown-pill sos-countdown" data-expires="<?= e(date(DATE_ATOM,strtotime($a['expire_le']))) ?>">⏱ Calcul…</span>
    </header>

    <div class="sos-card-body">
      <div class="sos-location">
        <span class="sos-city-tag">📍 <?= e($a['ville']) ?></span>
        <h2><?= e($a['lieu']) ?></h2>
        <?php if (!empty($a['etablissement_id'])): ?>
          <small class="sos-annuaire-ref">Établissement référencé dans l’Annuaire médical<?= !empty($a['etablissement_adresse']) ? ' · ' . e($a['etablissement_adresse']) : '' ?></small>
        <?php endif; ?>
      </div>

      <div class="sos-compat-box">
        <div class="sos-compat-row">
          <span class="sos-compat-label">Groupe exact demandé :</span>
          <span class="blood-badge-main">♥ <?= e($a['groupe_receveur']) ?></span>
        </div>
        <div class="sos-compat-row">
          <span class="sos-compat-label">Autres groupes compatibles (globules rouges) :</span>
          <div class="chip-list">
            <?php if (!empty($otherCompat)): ?>
              <?php foreach ($otherCompat as $cg): ?>
                <span class="blood-badge-alt"><?= e($cg) ?></span>
              <?php endforeach; ?>
            <?php else: ?>
              <span class="blood-badge-alt">Uniquement <?= e($a['groupe_receveur']) ?> (donneur universel)</span>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <?php if (!empty($a['message'])): ?>
      <div class="sos-message-box">
        <small>Précision de l’annonceur :</small>
        <p><?= e($a['message']) ?></p>
      </div>
      <?php endif; ?>

      <div class="sos-card-footer">
        <div style="display:flex;gap:8px;flex-wrap:wrap;width:100%">
          <a class="button button-primary sos-call-btn" style="flex:1" href="tel:<?= e(preg_replace('/[^+0-9]/','',$a['telephone'])) ?>">
            📞 Appeler le <?= e($a['telephone']) ?>
          </a>
          <a class="button button-outline button-small" href="index.php?page=carte&focus=sos-<?= (int)$a['id'] ?>">🧭 Y aller (Boussole)</a>
        </div>
        <small class="sos-disclaimer">La compatibilité finale est systématiquement vérifiée par le centre de transfusion.</small>
      </div>
    </div>
  </article>
  <?php endforeach; ?>
</div>
<?php if (!$items): ?><div class="empty-state"><h2>Aucune alerte SOS active</h2><p>Toutes les demandes urgentes des deux dernières heures ont expiré ou ont été traitées.</p></div><?php endif; ?>

</div>
