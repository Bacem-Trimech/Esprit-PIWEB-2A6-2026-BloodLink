<?php
$isStaffProfile = ($current && in_array($current['role'] ?? '', Utilisateur::ROLES_STAFF, true));
$vitalsSeries = [];
foreach (array_reverse($examens) as $ex) {
    if (!empty($ex['decision']) && (!empty($ex['tension_systolique']) || !empty($ex['hemoglobine_g_dl']))) {
        $vitalsSeries[] = [
            'date' => date('d/m/Y', strtotime((string)($ex['examen_saisi_le'] ?: $ex['debut']))),
            'sys' => (int)($ex['tension_systolique'] ?? 0),
            'dia' => (int)($ex['tension_diastolique'] ?? 0),
            'hb' => (float)($ex['hemoglobine_g_dl'] ?? 0),
            'pouls' => (int)($ex['pouls'] ?? 0),
        ];
    }
}
?>
<div class="<?= $isStaffProfile ? 'staff-profile-wrap' : 'page-wrap' ?>">
<?php if (!$isStaffProfile): ?>
  <?php foreach ($errors as $err): ?><p class="notice"><?= e($err) ?></p><?php endforeach; ?>
  <?php if ($message): ?><p class="notice"><?= e($message) ?></p><?php endif; ?>
<?php endif; ?>

<div class="page-intro">
  <div>
    <span class="eyebrow">PARCOURS DU SANG & CARNET DE CONSTANTES</span>
    <h1>Mes examens, parcours & résultats</h1>
    <p>Suivez chaque étape du parcours de votre don (comme un suivi de vie sauvée) ainsi que l’évolution de vos constantes médicales.</p>
  </div>
  <div style="display:flex;gap:8px;flex-wrap:wrap">
    <a class="button button-outline button-small" href="index.php?page=pdf-carte-donneur" target="_blank">📄 Carte Donneur PDF</a>
    <a class="button button-primary button-small" href="index.php?page=classement">🏆 Mon Impact & Badges</a>
  </div>
</div>

<?php if (!empty($vitalsSeries)): ?>
<section class="panel vitals-chart-panel">
  <div class="panel-heading">
    <div>
      <span class="eyebrow">MON CARNET DE CONSTANTES</span>
      <h2>Évolution de ma tension & hémoglobine</h2>
    </div>
    <span class="pill"><?= count($vitalsSeries) ?> mesure(s)</span>
  </div>
  <div style="position:relative;height:250px;width:100%"><canvas id="donor-vitals-chart"></canvas></div>
  <script id="donor-vitals-data" type="application/json"><?= json_encode($vitalsSeries, JSON_UNESCAPED_UNICODE) ?></script>
</section>
<?php endif; ?>

<?php foreach ($examens as $x):
  $step1 = !empty($x['arrivee_le']);
  $step2 = !empty($x['effectue_le']);
  $step3 = !empty($x['resultat_statut']) && $x['resultat_statut'] !== 'EN_ATTENTE';
  $step4 = ($x['resultat_statut'] ?? '') === 'VALIDE';
  $step5 = $step4 && !empty($x['groupe_confirme']);
?>
<article class="panel blood-journey-card">
  <div class="panel-heading">
    <div>
      <h2><?= e($x['titre']) ?> · <?= e(date('d/m/Y', strtotime($x['debut']))) ?></h2>
      <p class="muted"><strong>Arrivée :</strong> <?= $x['arrivee_le'] ? e(date('d/m/Y à H:i', strtotime($x['arrivee_le']))) : 'Non enregistrée' ?> · <strong>Don confirmé :</strong> <?= $x['effectue_le'] ? e(date('d/m/Y à H:i', strtotime($x['effectue_le']))) : 'En attente' ?></p>
    </div>
    <?php if (!empty($x['effectue_le']) && !empty($x['id'])): ?>
      <a class="button button-outline button-small" href="index.php?page=pdf-attestation&id=<?= (int)$x['id'] ?>" target="_blank">📄 Attestation PDF</a>
    <?php endif; ?>
  </div>

  <!-- Track Your Blood Journey (5-step visual tracker) -->
  <ol class="blood-journey-steps" aria-label="Parcours de votre don de sang">
    <li class="<?= $step1 ? 'done' : '' ?>"><span>1</span><strong>Accueil & Pré-don</strong><small><?= $step1 ? 'Validé' : 'En attente' ?></small></li>
    <li class="<?= $step2 ? 'done' : '' ?>"><span>2</span><strong>Prélèvement</strong><small><?= $step2 ? 'Poche collectée' : 'À venir' ?></small></li>
    <li class="<?= $step3 ? 'done' : '' ?>"><span>3</span><strong>Analyse Labo</strong><small><?= $step3 ? 'Tests terminés' : 'En cours' ?></small></li>
    <li class="<?= $step4 ? 'done' : '' ?>"><span>4</span><strong>Sang Qualifié</strong><small><?= $step4 ? 'Sain & conforme' : 'En attente' ?></small></li>
    <li class="<?= $step5 ? 'done' : '' ?>"><span>5</span><strong>Impact Hôpital</strong><small><?= $step5 ? 'Prêt à sauver 3 vies' : 'Prochainement' ?></small></li>
  </ol>

  <p>Examen avant don : <strong><?= e($x['decision'] ?? 'En attente') ?></strong><?php if ($x['examen_saisi_le']): ?> · enregistré le <?= e(date('d/m/Y à H:i', strtotime($x['examen_saisi_le']))) ?><?php endif; ?></p>
  <?php if ($x['decision']): ?>
    <p>Tension : <?= e((string)($x['tension_systolique'] ?? '—')) ?>/<?= e((string)($x['tension_diastolique'] ?? '—')) ?> mmHg · Pouls : <?= e((string)($x['pouls'] ?? '—')) ?>/min · Température : <?= e((string)($x['temperature_c'] ?? '—')) ?> °C · Hémoglobine : <?= e((string)($x['hemoglobine_g_dl'] ?? '—')) ?> g/dL · Poids : <?= e((string)($x['poids_kg'] ?? '—')) ?> kg</p>
  <?php endif; ?>
  <p>Résultat du centre : <?= e($x['resultat_statut'] ?? 'En attente') ?><?php if ($x['resultat_statut'] === 'VALIDE' && $x['groupe_confirme']): ?> · Groupe confirmé sain : <span class="blood-chip blood-chip-sain"><strong>✓ <?= e($x['groupe_confirme']) ?></strong></span><?php endif; ?></p>
  <p><strong>Prochain don :</strong> <?php if (($x['statut_prochain_don'] ?? '') === 'AUTORISE' && $x['prochain_don_le']): ?>Avis favorable du centre à partir du <?= e(date('d/m/Y', strtotime($x['prochain_don_le']))) ?>.<?php elseif (($x['statut_prochain_don'] ?? '') === 'NON_AUTORISE'): ?>Non autorisé selon le dernier avis saisi. Contactez le centre.<?php else: ?>Avis en cours.<?php endif; ?></p>
</article>
<?php endforeach; ?>
<?php if (!$examens): ?><div class="empty-state">Aucun examen enregistré.</div><?php endif; ?>

</div>
