<div class="page-wrap">
  <div class="page-intro">
    <div>
      <span class="eyebrow">MON ESPACE DONNEUR</span>
      <h1>Mes réservations et mes dons</h1>
      <p>Retrouvez votre historique de prélèvements, vos codes de réservation et votre compteur d’éligibilité de 12 semaines.</p>
    </div>
  </div>
  <?php if (!empty($eligibilite)): ?>
    <?php if ($eligibilite['statut_centre'] === 'NON_AUTORISE'): ?>
      <div class="cooldown-banner cooldown-banner-danger">
        <div>
          <span class="eyebrow">AVIS DU CENTRE DE TRANSFUSION</span>
          <h3>Nouvelle réservation non autorisée actuellement</h3>
          <p>Selon le dernier suivi enregistré par le centre, une nouvelle inscription n’est pas ouverte. Veuillez contacter le centre pour plus d’informations.</p>
        </div>
      </div>
    <?php elseif ($eligibilite['en_delai_12_semaines']): ?>
      <div class="cooldown-banner">
        <div>
          <span class="eyebrow">COMPTEUR D’ÉLIGIBILITÉ · DÉLAI DE 12 SEMAINES</span>
          <h3>Merci pour votre don du <?= e(date('d/m/Y à H:i', strtotime((string)$eligibilite['dernier_don_le']))) ?> (<?= e((string)$eligibilite['dernier_don_titre']) ?>)</h3>
          <p>Vous avez cumulé <strong><?= (int)$eligibilite['total_dons'] ?> don(s) (<?= number_format((int)$eligibilite['volume_total_ml'], 0, ',', ' ') ?> ml)</strong>. Votre prochaine réservation est possible pour toute collecte à partir du <strong><?= e(date('d/m/Y', strtotime((string)$eligibilite['prochain_don_le']))) ?></strong>.</p>
        </div>
        <div class="cooldown-timer-box">
          <small>Temps restant avant prochain don</small>
          <strong class="cooldown-timer" data-cooldown-until="<?= e((string)$eligibilite['prochain_don_iso']) ?>"><?= (int)$eligibilite['jours_restants'] ?> jour(s)</strong>
        </div>
      </div>
    <?php elseif ($eligibilite['total_dons'] > 0): ?>
      <div class="cooldown-banner cooldown-banner-done">
        <div>
          <span class="eyebrow">ÉLIGIBILITÉ AU DON</span>
          <h3>✓ Vous êtes éligible pour réserver une nouvelle collecte</h3>
          <p>Votre délai de 12 semaines depuis votre dernier don (<?= e(date('d/m/Y', strtotime((string)$eligibilite['dernier_don_le']))) ?>) est écoulé. Total donné : <strong><?= (int)$eligibilite['total_dons'] ?> don(s) · <?= number_format((int)$eligibilite['volume_total_ml'], 0, ',', ' ') ?> ml</strong>.</p>
        </div>
        <a class="button button-primary" href="index.php?page=collectes">Réserver un créneau →</a>
      </div>
    <?php endif; ?>
  <?php endif; ?>

  <div class="table-wrap">
    <table class="data-table">
      <thead><tr><th>Collecte</th><th>Mode & Code</th><th>Créneau</th><th>Statut</th><th>Arrivée</th><th>Don confirmé & Délai</th><th>Action</th></tr></thead>
      <tbody>
        <?php foreach ($participations as $p):
          $finDelaiDon = $p['effectue_le'] ? strtotime($p['effectue_le'] . ' +12 weeks') : null;
          $donEnDelai = $finDelaiDon && $finDelaiDon > time();
        ?>
        <tr>
          <td>
            <strong><?= e($p['titre']) ?></strong>
            <small><?= e($p['ville']) ?> · <?= e($p['adresse']) ?></small>
          </td>
          <td>
            <span class="pill <?= $p['mode']==='SUR_PLACE'?'draft':'' ?>"><?= $p['mode']==='SUR_PLACE'?'Sur place':'En ligne' ?></span>
            <small>Code : <code><?= e($p['code_confirmation']) ?></code></small>
          </td>
          <td><?= $p['creneau_debut'] ? e(date('d/m/Y H:i',strtotime($p['creneau_debut']))) : 'Accueil sur place' ?></td>
          <td><?= e($p['statut']) ?></td>
          <td><?= $p['arrivee_le'] ? e(date('d/m/Y H:i',strtotime($p['arrivee_le']))) : '—' ?></td>
          <td>
            <?php if ($p['effectue_le']): ?>
              <span class="badge-inline badge-ok">✓ A donné ici (<?= (int)$p['volume_ml'] ?> ml)</span>
              <small><?= e(date('d/m/Y à H:i',strtotime($p['effectue_le']))) ?> · Poche <code><?= e($p['numero_poche']) ?></code></small>
              <?php if ($donEnDelai): ?>
                <small class="cooldown-note">⏳ Délai 12 sem. actif jusqu’au <?= e(date('d/m/Y', $finDelaiDon)) ?></small>
              <?php endif; ?>
            <?php else: ?>
              —
            <?php endif; ?>
          </td>
          <td>
            <?php if ($p['statut']==='CONFIRMEE' && strtotime($p['collecte_debut'])>time()): ?>
              <form method="post" action="index.php?page=annuler"><input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><button class="button button-quiet button-small">Annuler</button></form>
            <?php endif; ?>
            <a class="text-link" href="index.php?page=mes-examens">Examens & Résultats →</a>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php if (!$participations): ?><div class="empty-state">Vous n’avez pas encore de réservation ou de don.</div><?php endif; ?>
</div>

