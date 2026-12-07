<?php
$isStaffProfile = ($current && in_array($current['role'] ?? '', Utilisateur::ROLES_STAFF, true));
?>
<div class="<?= $isStaffProfile ? 'staff-profile-wrap' : 'page-wrap' ?>">
<?php if (!$isStaffProfile): ?>
  <?php foreach ($errors as $err): ?><p class="notice"><?= e($err) ?></p><?php endforeach; ?>
  <?php if ($message): ?><p class="notice"><?= e($message) ?></p><?php endif; ?>
<?php endif; ?>

<div class="page-intro"><div><span class="eyebrow">IDENTIFICATION</span><h1>Mon QR donneur</h1><p>Présentez ce code au responsable d’une collecte. Il permet de retrouver votre compte après connexion du responsable.</p></div></div><div class="form-panel"><div id="donor-qr" data-code="<?= e($profile['qr_identifiant']) ?>"></div><p class="muted">Code personnel : <code><?= e($profile['qr_identifiant']) ?></code></p><form method="post" action="index.php?page=qr-renouveler" data-confirm="Renouveler le QR ? L’ancien code cessera de fonctionner."><input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>"><button class="button button-outline">Renouveler mon QR</button></form></div>

</div>
