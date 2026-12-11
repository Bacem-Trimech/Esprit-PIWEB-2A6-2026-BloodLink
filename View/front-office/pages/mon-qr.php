<?php
$isStaffProfile = ($current && in_array($current['role'] ?? '', Utilisateur::ROLES_STAFF, true));
$rapidPassDate = $_SESSION['rapidpass_valide_le'] ?? null;
?>
<div class="<?= $isStaffProfile ? 'staff-profile-wrap' : 'page-wrap' ?>">
<?php if (!$isStaffProfile): ?>
  <?php foreach ($errors as $err): ?><p class="notice"><?= e($err) ?></p><?php endforeach; ?>
  <?php if ($message): ?><p class="notice"><?= e($message) ?></p><?php endif; ?>
<?php endif; ?>

<div class="page-intro">
  <div>
    <span class="eyebrow">IDENTIFICATION & RAPIDPASS® (ACCESSIBLE HORS-LIGNE)</span>
    <h1>Mon QR donneur</h1>
    <p>Présentez ce code au responsable d’une collecte. Grâce à la PWA BloodLink, cette carte reste accessible même sans connexion internet.</p>
  </div>
  <div style="display:flex;gap:8px;flex-wrap:wrap">
    <a class="button button-primary button-small" href="index.php?page=pdf-carte-donneur" target="_blank">📄 Télécharger ma Carte PDF</a>
    <a class="button button-outline button-small" href="index.php?page=eligibilite">⚡ Quiz RapidPass (30s)</a>
  </div>
</div>

<div class="form-panel qr-pass-panel">
  <?php if ($rapidPassDate): ?>
    <div class="rapidpass-ribbon"><span class="badge-inline badge-ok">⚡ RAPIDPASS® VALIDÉ</span> <small>Pré-contrôle complété le <?= e(date('d/m/Y à H:i', strtotime((string)$rapidPassDate))) ?> · Accueil prioritaire</small></div>
  <?php else: ?>
    <div class="rapidpass-ribbon"><span class="badge-inline badge-neutral">RapidPass non rempli</span> <a class="text-link" href="index.php?page=eligibilite">Compléter le quiz de 30s avant d’arriver →</a></div>
  <?php endif; ?>

  <div id="donor-qr" data-code="<?= e($profile['qr_identifiant']) ?>"></div>
  <p class="muted">Code personnel : <code><?= e($profile['qr_identifiant']) ?></code></p>
  <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center">
    <form method="post" action="index.php?page=qr-renouveler" data-confirm="Renouveler le QR ? L’ancien code cessera de fonctionner.">
      <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
      <button class="button button-outline">Renouveler mon QR</button>
    </form>
    <a class="button button-quiet" href="index.php?page=pdf-carte-donneur" target="_blank">Imprimer / PDF</a>
  </div>
</div>

</div>
