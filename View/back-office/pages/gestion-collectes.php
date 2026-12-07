<div class="filter-bar-panel" data-collecte-filter-root="#resp-collectes-table tbody tr[data-filter-item]">
  <div class="filter-bar-grid filter-cols-5">
    <div class="field">
      <label for="resp-f-q">Recherche (Titre, ville, statut)</label>
      <input id="resp-f-q" type="search" data-filter-query placeholder="Tunis, Campus, PUBLIEE…">
    </div>
    <div class="field">
      <label for="resp-f-d1">Du (date)</label>
      <input id="resp-f-d1" type="date" data-filter-date-from>
    </div>
    <div class="field">
      <label for="resp-f-d2">Au (date)</label>
      <input id="resp-f-d2" type="date" data-filter-date-to>
    </div>
    <div class="field">
      <label for="resp-f-t1">De</label>
      <select id="resp-f-t1" data-filter-time-from>
        <option value="">Toute heure</option>
        <?php for ($h = 6; $h <= 22; $h++): $hm = sprintf('%02d:00', $h); ?>
          <option value="<?= $hm ?>"><?= $hm ?></option>
        <?php endfor; ?>
      </select>
    </div>
    <div class="field">
      <label for="resp-f-t2">À</label>
      <select id="resp-f-t2" data-filter-time-to>
        <option value="">Toute heure</option>
        <?php for ($h = 7; $h <= 23; $h++): $hm = sprintf('%02d:00', $h); ?>
          <option value="<?= $hm ?>"><?= $hm ?></option>
        <?php endfor; ?>
      </select>
    </div>
    <div class="filter-bar-actions">
      <button type="button" class="button button-quiet button-small" data-filter-reset>Réinitialiser</button>
      <a class="button button-primary button-small" href="index.php?page=collecte-formulaire">+ Nouvelle collecte</a>
    </div>
  </div>
</div>

<div class="table-wrap">
  <table class="data-table" id="resp-collectes-table">
    <thead><tr><th>Photo & Collecte</th><th>Période & Horaires</th><th>Statut</th><th>Participations</th><th>Volume total</th><th>Répartition par groupe (Sain confirmé vs Inconnu)</th><th>Actions</th></tr></thead>
    <tbody>
      <?php foreach ($items as $c):
        $dStart = date('Y-m-d', strtotime($c['debut']));
        $dEnd = date('Y-m-d', strtotime($c['fin']));
        $tStart = date('H:i', strtotime($c['debut']));
        $tEnd = date('H:i', strtotime($c['fin']));
        $multiDay = ($dStart !== $dEnd);
      ?>
      <tr data-search-row data-filter-item data-start-date="<?= e($dStart) ?>" data-end-date="<?= e($dEnd) ?>" data-start-time="<?= e($tStart) ?>" data-end-time="<?= e($tEnd) ?>">
        <td>
          <div class="collecte-table-cell">
            <img class="collecte-thumb" src="<?= e($c['image_url'] ?? 'View/assets/img/collecte-centre.svg') ?>" alt="<?= e($c['titre']) ?>">
            <div>
              <strong><?= e($c['titre']) ?></strong>
              <small><?= e($c['ville']) ?> · <?= e($c['adresse']) ?></small>
            </div>
          </div>
        </td>
        <td>
          <?php if ($multiDay): ?>
            <strong>Du <?= e(date('d/m/Y',strtotime($c['debut']))) ?> au <?= e(date('d/m/Y',strtotime($c['fin']))) ?></strong>
            <small>Horaires : <?= e($tStart) ?> – <?= e($tEnd) ?> (Longue durée)</small>
          <?php else: ?>
            <strong><?= e(date('d/m/Y',strtotime($c['debut']))) ?></strong>
            <small>Horaires : <?= e($tStart) ?> – <?= e($tEnd) ?></small>
          <?php endif; ?>
        </td>
        <td>
          <span class="pill <?= $c['statut']==='PUBLIEE'?'':($c['statut']==='BROUILLON'?'draft':'closed') ?>"><?= e($c['statut']) ?></span>
          <?php if ($c['statut']==='PUBLIEE' && strtotime($c['fin']) < time()): ?>
            <small class="badge-inline badge-warn" style="margin-top:4px;display:inline-flex">Expirée (masquée au public)</small>
          <?php endif; ?>
        </td>
        <td><strong><?= (int)$c['participations'] ?></strong> participant(s)<small><?= (int)$c['dons'] ?> poche(s)</small></td>
        <td>
          <strong class="blood-volume-highlight"><?= number_format((int)($c['volume_ml']??0),0,',',' ') ?> ml</strong>
          <small><?= number_format((int)($c['volume_sain_ml']??0),0,',',' ') ?> ml sains · <?= number_format((int)($c['volume_inconnu_ml']??0),0,',',' ') ?> ml en attente</small>
        </td>
        <td>
          <?php if (!empty($c['groupes'])): ?>
            <div class="chip-list">
              <?php foreach ($c['groupes'] as $cg): ?>
                <?php if ($cg['etat'] === 'SAIN'): ?>
                  <span class="blood-chip blood-chip-sain"><strong>✓ <?= e($cg['groupe']) ?> (Sain)</strong> · <?= (int)$cg['volume_ml'] ?> ml (<?= (int)$cg['poches'] ?>)</span>
                <?php elseif ($cg['etat'] === 'ECARTE'): ?>
                  <span class="badge-inline badge-danger">✕ Écarté · <?= (int)$cg['volume_ml'] ?> ml</span>
                <?php else: ?>
                  <span class="badge-inline badge-warn">⏳ Groupe inconnu / Labo en attente · <?= (int)$cg['volume_ml'] ?> ml (<?= (int)$cg['poches'] ?>)</span>
                <?php endif; ?>
              <?php endforeach; ?>
            </div>
          <?php else: ?>
            <span class="muted">Aucun sang prélevé</span>
          <?php endif; ?>
        </td>
        <td class="table-actions">
          <a class="button button-primary button-small" href="index.php?page=collecte-gestion&id=<?= (int)$c['id'] ?>">Suivre la collecte</a>
          <a class="button button-quiet button-small" href="index.php?page=collecte-formulaire&id=<?= (int)$c['id'] ?>">Photos & Horaires</a>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

