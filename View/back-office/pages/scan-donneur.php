<div class="panel">
  <h2>Vérifier l’identité et l’éligibilité d’un donneur par QR</h2>
  <p>Le code QR personnel est opaque. Scannez-le avec la caméra ou collez son code de 48 caractères pour vérifier son historique et son délai de 12 semaines.</p>
  <video id="scan-video" autoplay playsinline hidden></video>
  <p id="scan-message"></p>
  <button id="scan-start" class="button button-outline" type="button">Activer la caméra QR</button>
  <form method="get" action="index.php" data-validate="scan" class="inline-fields">
    <input type="hidden" name="page" value="scan-donneur">
    <div class="field"><label for="code">Ou saisir le code personnel du QR (48 caractères)</label><input id="code" name="code" value="<?= e($_GET['code']??'') ?>"></div>
    <button class="button button-primary">Vérifier le donneur</button>
  </form>
  <?php if (isset($_GET['code'])): ?>
    <?php if ($scan): ?>
      <div class="donor-scan-card">
        <div class="donor-scan-header">
          <div>
            <span class="eyebrow">COMPTE DONNEUR N° <?= (int)$scan['id'] ?></span>
            <h3><?= e($scan['nom']) ?></h3>
            <p><?= e($scan['email']) ?> · <?= e($scan['telephone'] ?? 'Téléphone non renseigné') ?> · <?= e($scan['ville'] ?? '') ?></p>
          </div>
          <span class="blood-chip">Groupe confirmé : <strong><?= e(($eligibilite['groupe_confirme'] ?? null) ?: 'En attente labo') ?></strong></span>
        </div>
        <?php if ($eligibilite): ?>
          <div class="donor-scan-stats">
            <div><small>Dons confirmés sur le compte</small><strong><?= (int)$eligibilite['total_dons'] ?> don(s) (<?= (int)$eligibilite['volume_total_ml'] ?> ml)</strong></div>
            <div><small>Dernier don enregistré</small><strong><?= $eligibilite['dernier_don_le'] ? e(date('d/m/Y à H:i', strtotime((string)$eligibilite['dernier_don_le']))) . ' (' . e((string)$eligibilite['dernier_don_titre']) . ')' : 'Aucun don précédent' ?></strong></div>
            <div>
              <small>Statut délai 12 semaines</small>
              <?php if ($eligibilite['statut_centre'] === 'NON_AUTORISE'): ?>
                <span class="badge-inline badge-danger">Non autorisé par le centre</span>
              <?php elseif ($eligibilite['en_delai_12_semaines']): ?>
                <span class="badge-inline badge-warn">⏳ En délai de 12 semaines — Prochain don dès le <?= e(date('d/m/Y', strtotime((string)$eligibilite['prochain_don_le']))) ?> (<?= (int)$eligibilite['jours_restants'] ?> j restants)</span>
              <?php else: ?>
                <span class="badge-inline badge-ok">✓ Éligible au don aujourd’hui</span>
              <?php endif; ?>
            </div>
          </div>
        <?php endif; ?>
        <p class="muted">Utilisez le numéro de compte <strong><?= (int)$scan['id'] ?></strong> dans l’onglet « Accueil & Arrivées » de votre collecte.</p>
      </div>
    <?php else: ?>
      <p class="notice">Aucun donneur actif trouvé pour ce code QR.</p>
    <?php endif; ?>
  <?php endif; ?>
</div>
