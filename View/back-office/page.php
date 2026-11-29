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
  $parType = $stats['parType'] ?? [];
  $parVille = $stats['parVille'] ?? [];
  $parRole = $stats['parRole'] ?? [];
  $maxType = max(1, ...array_map(static fn(array $r): int => (int)$r['nb_etabs'], $parType ?: [['nb_etabs' => 1]]));
?>
  <div class="page-intro">
    <div>
      <span class="eyebrow">DIRECTION & SUPERVISION</span>
      <h1>Tableau de bord & Bilans Annuaire</h1>
      <p>Vue d’ensemble des établissements de santé, des services médicaux et des comptes utilisateurs.</p>
    </div>
    <a class="button button-primary" href="index.php?page=admin-annuaire">Gérer l’annuaire</a>
  </div>

  <div class="kpi-grid" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:14px;margin-bottom:20px">
    <article class="panel" style="margin:0"><small class="muted">Établissements</small><div style="font-size:1.9rem;font-weight:800"><?= (int)($tot['etablissements'] ?? 0) ?></div></article>
    <article class="panel" style="margin:0"><small class="muted">Services médicaux</small><div style="font-size:1.9rem;font-weight:800;color:#1d4ed8"><?= (int)($tot['services'] ?? 0) ?></div></article>
    <article class="panel" style="margin:0"><small class="muted">Services d’urgences 24/7</small><div style="font-size:1.9rem;font-weight:800;color:#b91c1c"><?= (int)($tot['urgences'] ?? 0) ?></div></article>
    <article class="panel" style="margin:0"><small class="muted">Villes couvertes</small><div style="font-size:1.9rem;font-weight:800;color:#15803d"><?= (int)($tot['villes'] ?? 0) ?></div></article>
  </div>

  <div class="detail-grid">
    <section class="panel" style="margin-top:0">
      <div class="panel-heading"><h2>Établissements par type</h2></div>
      <div style="display:flex;flex-direction:column;gap:12px">
        <?php foreach ($parType as $pt): $pct = round(((int)$pt['nb_etabs'] / $maxType) * 100); ?>
          <div>
            <div style="display:flex;justify-content:space-between;font-size:.9rem;margin-bottom:4px">
              <strong><?= e(EtablissementSante::TYPES[$pt['type']] ?? $pt['type']) ?></strong>
              <span><strong><?= (int)$pt['nb_etabs'] ?></strong> étab. · <?= (int)$pt['nb_services'] ?> serv.</span>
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

  <section class="panel">
    <div class="panel-heading">
      <h2>Couverture par ville</h2>
      <div class="search-box"><input type="search" data-table-search="#ville-table" placeholder="Rechercher une ville…"></div>
    </div>
    <div class="table-wrap"><table class="data-table" id="ville-table">
      <thead><tr><th>Ville</th><th>Établissements</th><th>Services</th><th>Urgences</th></tr></thead>
      <tbody>
        <?php foreach ($parVille as $pv): ?>
          <tr data-search-row><td><strong><?= e($pv['ville']) ?></strong></td><td><?= (int)$pv['nb_etabs'] ?></td><td><?= (int)$pv['nb_services'] ?></td><td><span class="badge-inline badge-danger"><?= (int)$pv['nb_urgences'] ?></span></td></tr>
        <?php endforeach; ?>
      </tbody>
    </table></div>
  </section>

<?php elseif ($page === 'admin-annuaire'):
  $etabs = $viewData['etablissements'] ?? [];
  $tousEtabs = $viewData['tousEtablissements'] ?? [];
  $services = $viewData['services'] ?? [];
  $tot = $viewData['stats']['totaux'] ?? [];
  $typeFilter = (string)($viewData['typeFilter'] ?? '');
  $etabFilter = (int)($viewData['etabFilter'] ?? 0);
?>
  <div class="page-intro">
    <div>
      <span class="eyebrow">MODULE ANNUAIRE · GESTION OPÉRATIONNELLE</span>
      <h1>Établissements de santé & Services médicaux</h1>
      <p>Ajoutez, modifiez ou supprimez les établissements et leurs services internes (urgences 24/7 comprises).</p>
    </div>
  </div>

  <div class="kpi-grid" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:12px;margin-bottom:18px">
    <article class="panel" style="margin:0"><small class="muted">Établissements</small><div style="font-size:1.55rem;font-weight:800"><?= (int)($tot['etablissements'] ?? count($tousEtabs)) ?></div></article>
    <article class="panel" style="margin:0"><small class="muted">Services</small><div style="font-size:1.55rem;font-weight:800;color:#1d4ed8"><?= (int)($tot['services'] ?? 0) ?></div></article>
    <article class="panel" style="margin:0"><small class="muted">Urgences 24/7</small><div style="font-size:1.55rem;font-weight:800;color:#b91c1c"><?= (int)($tot['urgences'] ?? 0) ?></div></article>
    <article class="panel" style="margin:0"><small class="muted">Villes</small><div style="font-size:1.55rem;font-weight:800;color:#15803d"><?= (int)($tot['villes'] ?? 0) ?></div></article>
  </div>

  <div class="workspace-tabs" role="tablist" data-workspace-tabs>
    <button type="button" class="wtab <?= $etabFilter === 0 ? 'active' : '' ?>" role="tab" data-tab-target="tab-etabs" aria-selected="<?= $etabFilter === 0 ? 'true' : 'false' ?>"><span>1 · Établissements de santé</span><b class="wtab-count"><?= count($etabs) ?></b></button>
    <button type="button" class="wtab <?= $etabFilter > 0 ? 'active' : '' ?>" role="tab" data-tab-target="tab-services" aria-selected="<?= $etabFilter > 0 ? 'true' : 'false' ?>"><span>2 · Services médicaux</span><b class="wtab-count"><?= count($services) ?></b></button>
  </div>

  <section id="tab-etabs" class="wtab-panel <?= $etabFilter === 0 ? 'active' : '' ?>" role="tabpanel"<?= $etabFilter > 0 ? ' hidden' : '' ?>>
    <div class="panel" style="margin-top:0">
      <div class="panel-heading"><h2>Ajouter un établissement</h2></div>
      <form method="post" action="index.php?page=admin-etab-sauver" data-validate="etablissement" class="compact-form">
        <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
        <div class="form-grid">
          <div class="field"><label for="et-nom">Nom</label><input id="et-nom" name="nom" placeholder="Ex. Clinique Carthage"></div>
          <div class="field">
            <label for="et-type">Type</label>
            <select id="et-type" name="type"><?php foreach (EtablissementSante::TYPES as $k => $lbl): ?><option value="<?= e($k) ?>"><?= e($lbl) ?></option><?php endforeach; ?></select>
          </div>
          <div class="field"><label for="et-ville">Ville</label><input id="et-ville" name="ville" placeholder="Ex. Tunis"></div>
          <div class="field"><label for="et-adr">Adresse</label><input id="et-adr" name="adresse" placeholder="Rue, avenue…"></div>
          <div class="field"><label for="et-tel">Téléphone</label><input id="et-tel" name="telephone" placeholder="71 000 000"></div>
          <div class="field"><label for="et-mail">E-mail</label><input id="et-mail" name="email" type="email" placeholder="contact@etablissement.tn"></div>
          <div class="field full"><label for="et-desc">Description</label><input id="et-desc" name="description" placeholder="Présentation courte"></div>
        </div>
        <div class="form-actions"><button class="button button-primary" type="submit">+ Ajouter l’établissement</button></div>
      </form>
    </div>

    <div class="panel">
      <div class="panel-heading" style="flex-wrap:wrap;gap:10px">
        <h2>Établissements enregistrés</h2>
        <div class="search-box" style="flex:1;min-width:220px"><input type="search" data-table-search="#etab-table" placeholder="Rechercher un établissement…"></div>
        <form method="get" action="index.php" class="inline-role-form">
          <input type="hidden" name="page" value="admin-annuaire">
          <select name="type">
            <option value="">Tous les types</option>
            <?php foreach (EtablissementSante::TYPES as $k => $lbl): ?><option value="<?= e($k) ?>" <?= $typeFilter === $k ? 'selected' : '' ?>><?= e($lbl) ?></option><?php endforeach; ?>
          </select>
          <button class="button button-outline button-small" type="submit">Filtrer</button>
        </form>
      </div>
      <div class="table-wrap"><table class="data-table" id="etab-table">
        <thead><tr><th>Établissement</th><th>Type</th><th>Ville & Adresse</th><th>Contact</th><th>Liaisons</th><th>Actions</th></tr></thead>
        <tbody>
          <?php foreach ($etabs as $et): ?>
            <tr data-search-row>
              <td><strong><?= e($et['nom']) ?></strong></td>
              <td><span class="pill"><?= e($et['type_label']) ?></span></td>
              <td><strong><?= e($et['ville']) ?></strong><small><?= e($et['adresse']) ?></small></td>
              <td><?= e($et['telephone'] ?? '—') ?><small><?= e($et['email'] ?? '') ?></small></td>
              <td><small><?= (int)$et['nb_services'] ?> serv. · <?= (int)$et['nb_praticiens'] ?> prat. · <?= (int)$et['nb_analyses'] ?> anal.</small></td>
              <td class="table-actions">
                <a class="button button-quiet button-small" href="index.php?page=annuaire-detail&id=<?= (int)$et['id'] ?>">Voir</a>
                <button type="button" class="button button-outline button-small" data-open-modal="modal-edit-etab-<?= (int)$et['id'] ?>">Modifier</button>
                <form method="post" action="index.php?page=admin-etab-supprimer" data-confirm="Supprimer cet établissement ?">
                  <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>"><input type="hidden" name="id" value="<?= (int)$et['id'] ?>">
                  <button class="button button-danger button-small" type="submit">Supprimer</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table></div>
    </div>

    <?php foreach ($etabs as $et): ?>
      <div id="modal-edit-etab-<?= (int)$et['id'] ?>" class="modal-backdrop" hidden>
        <div class="modal-card" role="dialog" aria-modal="true" aria-labelledby="title-edit-etab-<?= (int)$et['id'] ?>">
          <div class="modal-head">
            <div><h3 id="title-edit-etab-<?= (int)$et['id'] ?>">Modifier l’établissement</h3><p class="muted"><?= e($et['nom']) ?></p></div>
            <button type="button" class="modal-close" data-close-modal aria-label="Fermer">×</button>
          </div>
          <form method="post" action="index.php?page=admin-etab-sauver" data-validate="etablissement" class="compact-form">
            <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
            <input type="hidden" name="id" value="<?= (int)$et['id'] ?>">
            <div class="form-grid">
              <div class="field"><label>Nom</label><input name="nom" value="<?= e($et['nom']) ?>"></div>
              <div class="field">
                <label>Type</label>
                <select name="type"><?php foreach (EtablissementSante::TYPES as $k => $lbl): ?><option value="<?= e($k) ?>" <?= $et['type'] === $k ? 'selected' : '' ?>><?= e($lbl) ?></option><?php endforeach; ?></select>
              </div>
              <div class="field"><label>Ville</label><input name="ville" value="<?= e($et['ville']) ?>"></div>
              <div class="field"><label>Adresse</label><input name="adresse" value="<?= e($et['adresse']) ?>"></div>
              <div class="field"><label>Téléphone</label><input name="telephone" value="<?= e($et['telephone'] ?? '') ?>"></div>
              <div class="field"><label>E-mail</label><input name="email" type="email" value="<?= e($et['email'] ?? '') ?>"></div>
              <div class="field full"><label>Description</label><input name="description" value="<?= e($et['description'] ?? '') ?>"></div>
            </div>
            <div class="form-actions"><button type="submit" class="button button-primary">Enregistrer les modifications</button></div>
          </form>
        </div>
      </div>
    <?php endforeach; ?>
  </section>

  <section id="tab-services" class="wtab-panel <?= $etabFilter > 0 ? 'active' : '' ?>" role="tabpanel"<?= $etabFilter === 0 ? ' hidden' : '' ?>>
    <div class="panel" style="margin-top:0">
      <div class="panel-heading"><h2>Ajouter un service médical</h2></div>
      <form method="post" action="index.php?page=admin-service-sauver" data-validate="service-medical" class="compact-form">
        <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
        <div class="form-grid">
          <div class="field">
            <label for="srv-etab">Établissement</label>
            <select id="srv-etab" name="etablissement_id">
              <option value="">— Choisir —</option>
              <?php foreach ($tousEtabs as $et): ?><option value="<?= (int)$et['id'] ?>"><?= e($et['nom']) ?> (<?= e($et['ville']) ?>)</option><?php endforeach; ?>
            </select>
          </div>
          <div class="field"><label for="srv-nom">Nom du service</label><input id="srv-nom" name="nom" placeholder="Ex. Cardiologie"></div>
          <div class="field"><label for="srv-spec">Spécialité</label><input id="srv-spec" name="specialite" placeholder="Ex. Cardiologie interventionnelle"></div>
          <div class="field"><label for="srv-hor">Horaires</label><input id="srv-hor" name="horaires" placeholder="Ex. Lun–Sam 08:00–17:00"></div>
          <div class="field"><label for="srv-tel">Téléphone direct</label><input id="srv-tel" name="telephone" placeholder="71 000 111"></div>
          <div class="field"><label class="checkbox-line" style="margin-top:26px"><input type="checkbox" name="est_urgence" value="1"><span>Service d’urgences 24/7</span></label></div>
        </div>
        <div class="form-actions"><button class="button button-primary" type="submit">+ Ajouter le service</button></div>
      </form>
    </div>

    <div class="panel">
      <div class="panel-heading" style="flex-wrap:wrap;gap:10px">
        <h2>Liste des services médicaux</h2>
        <div class="search-box" style="flex:1;min-width:220px"><input type="search" data-table-search="#services-table" placeholder="Rechercher un service…"></div>
        <form method="get" action="index.php" class="inline-role-form">
          <input type="hidden" name="page" value="admin-annuaire">
          <select name="etablissement_id">
            <option value="">Tous les établissements</option>
            <?php foreach ($tousEtabs as $et): ?><option value="<?= (int)$et['id'] ?>" <?= $etabFilter === (int)$et['id'] ? 'selected' : '' ?>><?= e($et['nom']) ?></option><?php endforeach; ?>
          </select>
          <button class="button button-outline button-small" type="submit">Filtrer</button>
        </form>
      </div>
      <div class="table-wrap"><table class="data-table" id="services-table">
        <thead><tr><th>Service</th><th>Établissement</th><th>Spécialité & Horaires</th><th>Urgences</th><th>Actions</th></tr></thead>
        <tbody>
          <?php foreach ($services as $s): ?>
            <tr data-search-row>
              <td><strong><?= e($s['nom']) ?></strong></td>
              <td><?= e($s['etablissement_nom']) ?><small><?= e($s['etablissement_ville']) ?></small></td>
              <td><?= e($s['specialite']) ?><small><?= e($s['horaires'] ?? '—') ?></small></td>
              <td><?= (int)$s['est_urgence'] ? '<span class="badge-inline badge-danger">Urgences 24/7</span>' : '<span class="badge-inline badge-neutral">Standard</span>' ?></td>
              <td class="table-actions">
                <button type="button" class="button button-outline button-small" data-open-modal="modal-edit-service-<?= (int)$s['id'] ?>">Modifier</button>
                <form method="post" action="index.php?page=admin-service-supprimer" data-confirm="Supprimer ce service ?">
                  <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>"><input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
                  <button class="button button-danger button-small" type="submit">Supprimer</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table></div>
    </div>

    <?php foreach ($services as $s): ?>
      <div id="modal-edit-service-<?= (int)$s['id'] ?>" class="modal-backdrop" hidden>
        <div class="modal-card" role="dialog" aria-modal="true" aria-labelledby="title-edit-service-<?= (int)$s['id'] ?>">
          <div class="modal-head">
            <div><h3 id="title-edit-service-<?= (int)$s['id'] ?>">Modifier le service médical</h3><p class="muted"><?= e($s['nom']) ?></p></div>
            <button type="button" class="modal-close" data-close-modal aria-label="Fermer">×</button>
          </div>
          <form method="post" action="index.php?page=admin-service-sauver" data-validate="service-medical" class="compact-form">
            <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
            <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
            <div class="form-grid">
              <div class="field">
                <label>Établissement</label>
                <select name="etablissement_id">
                  <option value="">— Choisir —</option>
                  <?php foreach ($tousEtabs as $et): ?><option value="<?= (int)$et['id'] ?>" <?= (int)$s['etablissement_id'] === (int)$et['id'] ? 'selected' : '' ?>><?= e($et['nom']) ?> (<?= e($et['ville']) ?>)</option><?php endforeach; ?>
                </select>
              </div>
              <div class="field"><label>Nom du service</label><input name="nom" value="<?= e($s['nom']) ?>"></div>
              <div class="field"><label>Spécialité</label><input name="specialite" value="<?= e($s['specialite']) ?>"></div>
              <div class="field"><label>Horaires</label><input name="horaires" value="<?= e($s['horaires'] ?? '') ?>"></div>
              <div class="field"><label>Téléphone direct</label><input name="telephone" value="<?= e($s['telephone'] ?? '') ?>"></div>
              <div class="field"><label class="checkbox-line" style="margin-top:26px"><input type="checkbox" name="est_urgence" value="1" <?= (int)$s['est_urgence'] ? 'checked' : '' ?>><span>Service d’urgences 24/7</span></label></div>
            </div>
            <div class="form-actions"><button type="submit" class="button button-primary">Enregistrer les modifications</button></div>
          </form>
        </div>
      </div>
    <?php endforeach; ?>
  </section>
<?php endif; ?>
