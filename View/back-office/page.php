<?php
$flashNotice = $notice ?? '';
$pageErrors = $errors ?? [];
?>

<?php if ($flashNotice !== ''): ?>
  <div class="notice notice-success" role="status"><?= e($flashNotice) ?></div>
<?php endif; ?>

<?php if ($pageErrors): ?>
  <div class="notice notice-error" role="alert">
    <?php foreach ($pageErrors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?>
  </div>
<?php endif; ?>

<?php if ($page === 'tableau-bord'):
  $stats = $viewData['stats'] ?? [];
  $tot = $stats['totaux'] ?? [];
  $parVille = $stats['parVille'] ?? [];
  $parRole = $stats['parRole'] ?? [];
  $maxVille = max(1, ...array_map(static fn(array $r): int => (int)$r['nb_pharmacies'], $parVille ?: [['nb_pharmacies' => 1]]));
?>
  <div class="page-intro">
    <div>
      <span class="eyebrow">DIRECTION & SUPERVISION</span>
      <h1>Tableau de bord & Bilans Pharmacies</h1>
      <p>Suivi des pharmacies de garde, du catalogue des médicaments et des disponibilités par ville.</p>
    </div>
    <a class="button button-primary" href="index.php?page=admin-pharmacies">Gérer les pharmacies</a>
  </div>

  <div class="kpi-grid" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:14px;margin-bottom:20px">
    <article class="panel" style="margin:0"><small class="muted">Pharmacies référencées</small><div style="font-size:1.9rem;font-weight:800"><?= (int)($tot['pharmacies'] ?? 0) ?></div><small class="muted"><?= (int)($tot['gardes_actives'] ?? 0) ?> de garde aujourd’hui</small></article>
    <article class="panel" style="margin:0"><small class="muted">Catalogue médicaments</small><div style="font-size:1.9rem;font-weight:800;color:#1d4ed8"><?= (int)($tot['medicaments'] ?? 0) ?></div><small class="muted"><?= (int)($tot['boites_total'] ?? 0) ?> boîte(s) en stock</small></article>
    <article class="panel" style="margin:0"><small class="muted">Lignes en stock</small><div style="font-size:1.9rem;font-weight:800;color:#15803d"><?= (int)($tot['stocks_en_stock'] ?? 0) ?></div><small class="muted"><?= (int)($tot['stocks_rupture'] ?? 0) ?> en rupture</small></article>
    <article class="panel" style="margin:0"><small class="muted">Villes couvertes</small><div style="font-size:1.9rem;font-weight:800;color:#b91c1c"><?= count($parVille) ?></div><small class="muted">Réseau officinal</small></article>
  </div>

  <div class="detail-grid">
    <section class="panel" style="margin-top:0">
      <div class="panel-heading"><h2>Pharmacies par ville</h2></div>
      <div style="display:flex;flex-direction:column;gap:12px">
        <?php foreach ($parVille as $pv): $pct = round(((int)$pv['nb_pharmacies'] / $maxVille) * 100); ?>
          <div>
            <div style="display:flex;justify-content:space-between;font-size:.9rem;margin-bottom:4px">
              <strong><?= e($pv['ville']) ?></strong>
              <span><strong><?= (int)$pv['nb_pharmacies'] ?></strong> pharm. · <?= (int)$pv['nb_garde'] ?> garde · <?= (int)$pv['total_boites'] ?> boîtes</span>
            </div>
            <div style="height:10px;border-radius:999px;background:#f1f5f9;overflow:hidden"><div style="height:100%;width:<?= $pct ?>%;background:linear-gradient(90deg,#d92735,#ef4444);border-radius:999px"></div></div>
          </div>
        <?php endforeach; ?>
      </div>
    </section>

    <section class="panel" style="margin-top:0">
      <div class="panel-heading"><h2>Comptes par rôle</h2></div>
      <div class="table-wrap"><table class="data-table">
        <thead><tr><th>Rôle</th><th>Total</th><th>Actifs</th></tr></thead>
        <tbody>
          <?php foreach ($parRole as $rl): ?>
            <tr><td><span class="pill"><?= e(Utilisateur::labelForRole((string)$rl['role'])) ?></span></td><td><strong><?= (int)$rl['total'] ?></strong></td><td><span class="badge-inline badge-ok"><?= (int)$rl['actifs'] ?></span></td></tr>
          <?php endforeach; ?>
        </tbody>
      </table></div>
    </section>
  </div>

<?php elseif ($page === 'mon-profil'):
  $p = $viewData['profil'] ?? [];
?>
  <div class="page-intro">
    <div>
      <span class="eyebrow">MON COMPTE STAFF & SÉCURITÉ (MEMBRE 4)</span>
      <h1>Mon profil</h1>
      <p>Gérez votre nom d’affichage, votre couleur d’avatar et la sécurité de votre mot de passe.</p>
    </div>
  </div>

  <div class="detail-grid">
    <section class="panel" style="margin-top:0">
      <div class="panel-heading"><h2>Informations générales</h2></div>
      <form method="post" action="index.php?page=profil-sauver" data-validate="profil" class="compact-form">
        <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
        <div class="form-grid">
          <div class="field full"><label for="pf-nom">Nom complet</label><input id="pf-nom" name="nom" value="<?= e((string)($p['nom'] ?? '')) ?>"></div>
          <div class="field full"><label>Adresse e-mail</label><input value="<?= e((string)($p['email'] ?? '')) ?>" disabled></div>
          <div class="field full"><label>Rôle attribué</label><input value="<?= e(Utilisateur::labelForRole((string)($p['role'] ?? ''))) ?>" disabled></div>
          <div class="field full">
            <label for="pf-col">Couleur de l’avatar</label>
            <select id="pf-col" name="avatar_couleur">
              <?php foreach (CompteController::COULEURS as $col): ?><option value="<?= e($col) ?>" <?= ($p['avatar_couleur'] ?? '#D92735') === $col ? 'selected' : '' ?>><?= e($col) ?></option><?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="form-actions"><button class="button button-primary" type="submit">Enregistrer mon profil</button></div>
      </form>
    </section>

    <section class="panel" style="margin-top:0">
      <div class="panel-heading"><h2>Modifier mon mot de passe</h2></div>
      <form method="post" action="index.php?page=profil-password" data-validate="password" class="compact-form">
        <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
        <div class="form-grid">
          <div class="field full"><label for="pw-old">Mot de passe actuel</label><input id="pw-old" name="ancien" type="password" autocomplete="current-password"></div>
          <div class="field full"><label for="pw-new">Nouveau mot de passe (12 car. min.)</label><input id="pw-new" name="nouveau" type="password" autocomplete="new-password"></div>
          <div class="field full"><label for="pw-conf">Confirmer le nouveau mot de passe</label><input id="pw-conf" name="confirmation" type="password" autocomplete="new-password"></div>
        </div>
        <div class="form-actions"><button class="button button-primary" type="submit">Mettre à jour le mot de passe</button></div>
      </form>
    </section>
  </div>

  <section class="panel" style="border-color:rgba(185,28,28,.35)">
    <div class="panel-heading"><div><h2 style="color:#b91c1c">Désactiver mon compte</h2><p class="muted">Votre session sera immédiatement fermée. Un compte administrateur unique ne peut pas être désactivé.</p></div></div>
    <form method="post" action="index.php?page=profil-desactiver" data-validate="desactiver-compte" data-confirm="Confirmez-vous la désactivation immédiate de votre compte ?" class="inline-fields">
      <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
      <div class="field" style="flex:1;min-width:240px"><label for="deact-pass">Mot de passe actuel</label><input id="deact-pass" name="mot_de_passe_confirm" type="password" autocomplete="current-password"></div>
      <button class="button button-danger" type="submit">Désactiver mon compte</button>
    </form>
  </section>

<?php elseif ($page === 'admin-pharmacies'):
  $pharmacies = $viewData['pharmacies'] ?? [];
  $meds = $viewData['medicaments'] ?? [];
  $gardes = $viewData['gardes'] ?? [];
  $dispos = $viewData['disponibilites'] ?? [];
  $tot = $viewData['stats']['totaux'] ?? [];
?>
  <div class="page-intro">
    <div>
      <span class="eyebrow">MODULE PHARMACIES · GESTION OPÉRATIONNELLE</span>
      <h1>Médicaments, Gardes & Stocks officinaux</h1>
      <p>Gérez le catalogue des médicaments, planifiez les périodes de garde sans chevauchement et tenez les stocks à jour.</p>
    </div>
  </div>

  <div class="kpi-grid" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:12px;margin-bottom:18px">
    <article class="panel" style="margin:0"><small class="muted">Médicaments</small><div style="font-size:1.55rem;font-weight:800"><?= count($meds) ?></div></article>
    <article class="panel" style="margin:0"><small class="muted">Gardes actives</small><div style="font-size:1.55rem;font-weight:800;color:#15803d"><?= (int)($tot['gardes_actives'] ?? 0) ?></div></article>
    <article class="panel" style="margin:0"><small class="muted">Lignes de stock</small><div style="font-size:1.55rem;font-weight:800;color:#1d4ed8"><?= count($dispos) ?></div></article>
    <article class="panel" style="margin:0"><small class="muted">Ruptures</small><div style="font-size:1.55rem;font-weight:800;color:#b91c1c"><?= (int)($tot['stocks_rupture'] ?? 0) ?></div></article>
  </div>

  <div class="workspace-tabs" role="tablist" data-workspace-tabs>
    <button type="button" class="wtab active" role="tab" data-tab-target="tab-meds" aria-selected="true"><span>1 · Médicaments</span><b class="wtab-count"><?= count($meds) ?></b></button>
    <button type="button" class="wtab" role="tab" data-tab-target="tab-gardes" aria-selected="false"><span>2 · Gardes de pharmacie</span><b class="wtab-count"><?= count($gardes) ?></b></button>
    <button type="button" class="wtab" role="tab" data-tab-target="tab-stock" aria-selected="false"><span>3 · Stock / Disponibilités</span><b class="wtab-count"><?= count($dispos) ?></b></button>
  </div>

  <section id="tab-meds" class="wtab-panel active" role="tabpanel">
    <div class="panel" style="margin-top:0">
      <div class="panel-heading"><h2>Ajouter un médicament au catalogue</h2></div>
      <form method="post" action="index.php?page=admin-med-sauver" data-validate="medicament" class="compact-form">
        <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
        <div class="form-grid">
          <div class="field"><label for="m-nom">Nom commercial</label><input id="m-nom" name="name" placeholder="Ex. Doliprane"></div>
          <div class="field"><label for="m-dci">Substance active (DCI)</label><input id="m-dci" name="dci" placeholder="Ex. Paracétamol"></div>
          <div class="field">
            <label for="m-form">Forme</label>
            <input id="m-form" name="form" list="formes-suggestions" placeholder="Ex. Comprimé, Sirop">
            <datalist id="formes-suggestions"><?php foreach (Medicament::FORMES as $fm): ?><option value="<?= e($fm) ?>"><?php endforeach; ?></datalist>
          </div>
          <div class="field"><label for="m-dos">Dosage</label><input id="m-dos" name="dosage" placeholder="Ex. 1000 mg"></div>
          <div class="field full"><label class="checkbox-line"><input type="checkbox" name="requires_prescription" value="1"><span>Ordonnance médicale requise</span></label></div>
        </div>
        <div class="form-actions"><button class="button button-primary" type="submit">+ Ajouter le médicament</button></div>
      </form>
    </div>

    <div class="panel">
      <div class="panel-heading"><h2>Catalogue des médicaments</h2><div class="search-box"><input type="search" data-table-search="#meds-table" placeholder="Rechercher un médicament…"></div></div>
      <div class="table-wrap"><table class="data-table" id="meds-table">
        <thead><tr><th>Nom</th><th>DCI</th><th>Forme & Dosage</th><th>Ordonnance</th><th>Stock total</th><th>Actions</th></tr></thead>
        <tbody>
          <?php foreach ($meds as $m): ?>
            <tr data-search-row>
              <td><strong><?= e($m['name']) ?></strong></td>
              <td><?= e($m['dci'] ?? '—') ?></td>
              <td><?= e(trim($m['form'] . ' ' . ($m['dosage'] ?? ''))) ?></td>
              <td><?= (int)$m['requires_prescription'] ? '<span class="badge-inline badge-warn">Oui</span>' : '<span class="badge-inline badge-ok">Libre</span>' ?></td>
              <td><strong><?= (int)$m['total_stock'] ?></strong> <small>(<?= (int)$m['nb_pharmacies'] ?> pharm.)</small></td>
              <td class="table-actions">
                <button type="button" class="button button-outline button-small" data-open-modal="modal-edit-med-<?= (int)$m['id'] ?>">Modifier</button>
                <form method="post" action="index.php?page=admin-med-supprimer" data-confirm="Supprimer ce médicament ?">
                  <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>"><input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
                  <button class="button button-danger button-small" type="submit">Supprimer</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table></div>
    </div>

    <?php foreach ($meds as $m): ?>
      <div id="modal-edit-med-<?= (int)$m['id'] ?>" class="modal-backdrop" hidden>
        <div class="modal-card" role="dialog" aria-modal="true" aria-labelledby="title-edit-med-<?= (int)$m['id'] ?>">
          <div class="modal-head">
            <div><h3 id="title-edit-med-<?= (int)$m['id'] ?>">Modifier le médicament</h3><p class="muted"><?= e($m['name']) ?></p></div>
            <button type="button" class="modal-close" data-close-modal aria-label="Fermer">×</button>
          </div>
          <form method="post" action="index.php?page=admin-med-sauver" data-validate="medicament" class="compact-form">
            <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
            <input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
            <div class="form-grid">
              <div class="field"><label>Nom commercial</label><input name="name" value="<?= e($m['name']) ?>"></div>
              <div class="field"><label>Substance active (DCI)</label><input name="dci" value="<?= e($m['dci'] ?? '') ?>"></div>
              <div class="field"><label>Forme</label><input name="form" value="<?= e($m['form']) ?>"></div>
              <div class="field"><label>Dosage</label><input name="dosage" value="<?= e($m['dosage'] ?? '') ?>"></div>
              <div class="field full"><label class="checkbox-line"><input type="checkbox" name="requires_prescription" value="1" <?= (int)$m['requires_prescription'] ? 'checked' : '' ?>><span>Ordonnance médicale requise</span></label></div>
            </div>
            <div class="form-actions"><button type="submit" class="button button-primary">Enregistrer les modifications</button></div>
          </form>
        </div>
      </div>
    <?php endforeach; ?>
  </section>

  <section id="tab-gardes" class="wtab-panel" role="tabpanel" hidden>
    <div class="panel" style="margin-top:0">
      <div class="panel-heading"><h2>Planifier une garde de pharmacie</h2></div>
      <form method="post" action="index.php?page=admin-garde-sauver" data-validate="garde" class="compact-form">
        <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
        <div class="form-grid">
          <div class="field">
            <label for="g-etab">Pharmacie (Annuaire)</label>
            <select id="g-etab" name="etablissement_id">
              <option value="">— Choisir une pharmacie —</option>
              <?php foreach ($pharmacies as $ph): ?><option value="<?= (int)$ph['id'] ?>"><?= e($ph['nom']) ?> (<?= e($ph['ville']) ?>)</option><?php endforeach; ?>
            </select>
          </div>
          <div class="field"><label for="g-notes">Notes</label><input id="g-notes" name="notes" placeholder="Ex. Garde de nuit & week-end"></div>
          <div class="field"><label for="g-start">Date de début</label><input id="g-start" name="start_date" type="date" value="<?= date('Y-m-d') ?>"></div>
          <div class="field"><label for="g-end">Date de fin</label><input id="g-end" name="end_date" type="date" value="<?= date('Y-m-d', strtotime('+6 days')) ?>"></div>
        </div>
        <div class="form-actions"><button class="button button-primary" type="submit">+ Enregistrer la garde</button></div>
      </form>
    </div>

    <div class="panel">
      <div class="panel-heading"><h2>Périodes de garde enregistrées</h2><div class="search-box"><input type="search" data-table-search="#gardes-table" placeholder="Rechercher une pharmacie…"></div></div>
      <div class="table-wrap"><table class="data-table" id="gardes-table">
        <thead><tr><th>Pharmacie</th><th>Début</th><th>Fin</th><th>Statut</th><th>Notes</th><th>Actions</th></tr></thead>
        <tbody>
          <?php foreach ($gardes as $g): ?>
            <tr data-search-row>
              <td><strong><?= e($g['etablissement_nom']) ?></strong><small><?= e($g['etablissement_ville']) ?></small></td>
              <td><?= e(date('d/m/Y', strtotime($g['start_date']))) ?></td>
              <td><?= e(date('d/m/Y', strtotime($g['end_date']))) ?></td>
              <td><?= (int)$g['est_active'] ? '<span class="badge-inline badge-ok">En cours</span>' : '<span class="badge-inline badge-neutral">Planifiée / Passée</span>' ?></td>
              <td><?= e($g['notes'] ?? '—') ?></td>
              <td class="table-actions">
                <button type="button" class="button button-outline button-small" data-open-modal="modal-edit-garde-<?= (int)$g['id'] ?>">Modifier</button>
                <form method="post" action="index.php?page=admin-garde-supprimer" data-confirm="Supprimer cette garde ?">
                  <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>"><input type="hidden" name="id" value="<?= (int)$g['id'] ?>">
                  <button class="button button-danger button-small" type="submit">Supprimer</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table></div>
    </div>

    <?php foreach ($gardes as $g): ?>
      <div id="modal-edit-garde-<?= (int)$g['id'] ?>" class="modal-backdrop" hidden>
        <div class="modal-card" role="dialog" aria-modal="true" aria-labelledby="title-edit-garde-<?= (int)$g['id'] ?>">
          <div class="modal-head">
            <div><h3 id="title-edit-garde-<?= (int)$g['id'] ?>">Modifier la période de garde</h3><p class="muted"><?= e($g['etablissement_nom']) ?></p></div>
            <button type="button" class="modal-close" data-close-modal aria-label="Fermer">×</button>
          </div>
          <form method="post" action="index.php?page=admin-garde-sauver" data-validate="garde" class="compact-form">
            <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
            <input type="hidden" name="id" value="<?= (int)$g['id'] ?>">
            <div class="form-grid">
              <div class="field">
                <label>Pharmacie</label>
                <select name="etablissement_id">
                  <?php foreach ($pharmacies as $ph): ?><option value="<?= (int)$ph['id'] ?>" <?= (int)$g['etablissement_id'] === (int)$ph['id'] ? 'selected' : '' ?>><?= e($ph['nom']) ?> (<?= e($ph['ville']) ?>)</option><?php endforeach; ?>
                </select>
              </div>
              <div class="field"><label>Notes</label><input name="notes" value="<?= e($g['notes'] ?? '') ?>"></div>
              <div class="field"><label>Date de début</label><input name="start_date" type="date" value="<?= e(substr($g['start_date'], 0, 10)) ?>"></div>
              <div class="field"><label>Date de fin</label><input name="end_date" type="date" value="<?= e(substr($g['end_date'], 0, 10)) ?>"></div>
            </div>
            <div class="form-actions"><button type="submit" class="button button-primary">Enregistrer les modifications</button></div>
          </form>
        </div>
      </div>
    <?php endforeach; ?>
  </section>

  <section id="tab-stock" class="wtab-panel" role="tabpanel" hidden>
    <div class="panel" style="margin-top:0">
      <div class="panel-heading"><h2>Mettre à jour un stock (Pharmacie × Médicament)</h2></div>
      <form method="post" action="index.php?page=admin-stock-sauver" data-validate="stock" class="inline-fields">
        <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
        <div class="field">
          <label for="st-ph">Pharmacie</label>
          <select id="st-ph" name="etablissement_id">
            <?php foreach ($pharmacies as $ph): ?><option value="<?= (int)$ph['id'] ?>"><?= e($ph['nom']) ?> (<?= e($ph['ville']) ?>)</option><?php endforeach; ?>
          </select>
        </div>
        <div class="field">
          <label for="st-med">Médicament</label>
          <select id="st-med" name="medicament_id">
            <?php foreach ($meds as $m): ?><option value="<?= (int)$m['id'] ?>"><?= e($m['name'] . ' ' . ($m['dosage'] ?? '')) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="field"><label for="st-qty">Quantité (boîtes)</label><input id="st-qty" name="quantity" type="number" min="0" value="10"></div>
        <button class="button button-primary" type="submit">Enregistrer le stock</button>
      </form>
    </div>

    <div class="panel">
      <div class="panel-heading"><h2>Stocks déclarés</h2><div class="search-box"><input type="search" data-table-search="#stock-table" placeholder="Filtrer par pharmacie ou médicament…"></div></div>
      <div class="table-wrap"><table class="data-table" id="stock-table">
        <thead><tr><th>Pharmacie</th><th>Médicament</th><th>Quantité</th><th>Actions</th></tr></thead>
        <tbody>
          <?php foreach ($dispos as $d): ?>
            <tr data-search-row>
              <td><strong><?= e($d['etablissement_nom']) ?></strong><small><?= e($d['etablissement_ville']) ?></small></td>
              <td><strong><?= e($d['medicament_name']) ?></strong><small><?= e(trim(($d['medicament_form'] ?? '') . ' ' . ($d['medicament_dosage'] ?? ''))) ?></small></td>
              <td><span class="badge-inline <?= (int)$d['quantity'] > 0 ? 'badge-ok' : 'badge-danger' ?>"><?= (int)$d['quantity'] ?> boîte(s)</span></td>
              <td>
                <form method="post" action="index.php?page=admin-stock-supprimer" data-confirm="Retirer cette ligne de stock ?">
                  <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>"><input type="hidden" name="id" value="<?= (int)$d['id'] ?>">
                  <button class="button button-danger button-small" type="submit">Supprimer</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table></div>
    </div>
  </section>
<?php endif; ?>
