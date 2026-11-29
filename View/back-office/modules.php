<?php
/**
 * Vues Back-Office (ADMIN & RESPONSABLES dédiés) des 4 modules intégrés :
 * - admin-annuaire : CRUD complet (Ajout, Modification, Suppression) Établissements & Services
 * - admin-rendez-vous : CRUD complet Praticiens & gestion/édition des Rendez-vous
 * - admin-pharmacies : CRUD complet Médicaments, Gardes & Stocks (Disponibilités)
 * - admin-laboratoires : 3 onglets — Demandes & Prélèvements, Analyses médicales, Comptes rendus patients
 */
?>
<?php if ($page === 'admin-annuaire'):
  $etabs = $moduleData['etablissements'] ?? [];
  $services = $moduleData['services'] ?? [];
?>
<div class="workspace-tabs" role="tablist" data-workspace-tabs>
  <button type="button" class="wtab active" role="tab" data-tab-target="tab-etabs" aria-selected="true"><span>1 · Établissements de santé</span><b class="wtab-count"><?= count($etabs) ?></b></button>
  <button type="button" class="wtab" role="tab" data-tab-target="tab-services" aria-selected="false"><span>2 · Services médicaux</span><b class="wtab-count"><?= count($services) ?></b></button>
</div>

<section id="tab-etabs" class="wtab-panel active" role="tabpanel">
  <div class="panel" style="margin-top:0">
    <div class="panel-heading"><h2>Ajouter un établissement (Hôpital, Clinique, Pharmacie, Laboratoire)</h2></div>
    <form method="post" action="index.php?page=admin-etab-sauver" data-validate="etablissement" class="compact-form">
      <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
      <div class="form-grid">
        <div class="field"><label for="et-nom">Nom de l’établissement</label><input id="et-nom" name="nom" placeholder="Ex. Clinique Carthage"></div>
        <div class="field">
          <label for="et-type">Type</label>
          <select id="et-type" name="type">
            <?php foreach (EtablissementSante::TYPES as $k => $lbl): ?><option value="<?= e($k) ?>"><?= e($lbl) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="field"><label for="et-ville">Ville</label><input id="et-ville" name="ville" placeholder="Ex. Tunis"></div>
        <div class="field"><label for="et-adr">Adresse</label><input id="et-adr" name="adresse" placeholder="Rue, avenue…"></div>
        <div class="field"><label for="et-tel">Téléphone</label><input id="et-tel" name="telephone" placeholder="71 000 000"></div>
        <div class="field"><label for="et-mail">E-mail</label><input id="et-mail" name="email" type="email" placeholder="contact@etablissement.tn"></div>
        <div class="field full"><label for="et-desc">Description</label><input id="et-desc" name="description" placeholder="Présentation courte de l’établissement"></div>
      </div>
      <div class="form-actions"><button class="button button-primary">+ Ajouter l’établissement</button></div>
    </form>
  </div>

  <div class="panel">
    <div class="panel-heading"><h2>Établissements enregistrés</h2><div class="search-box"><input type="search" data-table-search="#etab-table" placeholder="Rechercher un établissement…"></div></div>
    <div class="table-wrap"><table class="data-table" id="etab-table">
      <thead><tr><th>Établissement</th><th>Type</th><th>Ville & Adresse</th><th>Contact</th><th>Liaisons</th><th>Actions</th></tr></thead>
      <tbody>
      <?php foreach ($etabs as $et): ?>
        <tr data-search-row>
          <td><strong><?= e($et['nom']) ?></strong></td>
          <td><span class="pill"><?= e(EtablissementSante::TYPES[$et['type']] ?? $et['type']) ?></span></td>
          <td><strong><?= e($et['ville']) ?></strong><small><?= e($et['adresse']) ?></small></td>
          <td><?= e($et['telephone'] ?? '—') ?><small><?= e($et['email'] ?? '') ?></small></td>
          <td><small><?= (int)$et['nb_services'] ?> serv. · <?= (int)$et['nb_praticiens'] ?> prat. · <?= (int)$et['nb_analyses'] ?> anal.</small></td>
          <td class="table-actions">
            <a class="button button-quiet button-small" href="index.php?page=annuaire-detail&id=<?= (int)$et['id'] ?>">Voir</a>
            <button type="button" class="button button-outline button-small" data-open-modal="modal-edit-etab-<?= (int)$et['id'] ?>">Modifier</button>
            <form method="post" action="index.php?page=admin-etab-supprimer" data-confirm="Supprimer cet établissement ?">
              <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>"><input type="hidden" name="id" value="<?= (int)$et['id'] ?>">
              <button class="button button-danger button-small">Supprimer</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
  </div>

  <?php foreach ($etabs as $et): ?>
  <div id="modal-edit-etab-<?= (int)$et['id'] ?>" class="modal-backdrop" hidden>
    <div class="modal-card" role="dialog" aria-modal="true">
      <header class="modal-header">
        <div><span class="eyebrow">MODIFICATION ÉTABLISSEMENT</span><h3><?= e($et['nom']) ?></h3></div>
        <button type="button" class="modal-close" data-close-modal aria-label="Fermer">✕</button>
      </header>
      <form method="post" action="index.php?page=admin-etab-sauver" data-validate="etablissement" class="compact-form">
        <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
        <input type="hidden" name="id" value="<?= (int)$et['id'] ?>">
        <div class="form-grid">
          <div class="field"><label>Nom</label><input name="nom" value="<?= e($et['nom']) ?>"></div>
          <div class="field"><label>Type</label><select name="type"><?php foreach (EtablissementSante::TYPES as $k => $lbl): ?><option value="<?= e($k) ?>" <?= $et['type'] === $k ? 'selected' : '' ?>><?= e($lbl) ?></option><?php endforeach; ?></select></div>
          <div class="field"><label>Ville</label><input name="ville" value="<?= e($et['ville']) ?>"></div>
          <div class="field"><label>Adresse</label><input name="adresse" value="<?= e($et['adresse']) ?>"></div>
          <div class="field"><label>Téléphone</label><input name="telephone" value="<?= e($et['telephone'] ?? '') ?>"></div>
          <div class="field"><label>E-mail</label><input name="email" type="email" value="<?= e($et['email'] ?? '') ?>"></div>
          <div class="field full"><label>Description</label><input name="description" value="<?= e($et['description'] ?? '') ?>"></div>
        </div>
        <div class="modal-footer">
          <button type="button" class="button button-quiet" data-close-modal>Annuler</button>
          <button class="button button-primary">Enregistrer</button>
        </div>
      </form>
    </div>
  </div>
  <?php endforeach; ?>
</section>

<section id="tab-services" class="wtab-panel" role="tabpanel" hidden>
  <div class="panel" style="margin-top:0">
    <div class="panel-heading"><h2>Ajouter un service médical interne</h2></div>
    <form method="post" action="index.php?page=admin-service-sauver" data-validate="service-medical" class="compact-form">
      <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
      <div class="form-grid">
        <div class="field">
          <label for="srv-etab">Établissement</label>
          <select id="srv-etab" name="etablissement_id">
            <option value="">— Choisir —</option>
            <?php foreach ($etabs as $et): ?><option value="<?= (int)$et['id'] ?>"><?= e($et['nom']) ?> (<?= e($et['ville']) ?>)</option><?php endforeach; ?>
          </select>
        </div>
        <div class="field"><label for="srv-nom">Nom du service</label><input id="srv-nom" name="nom" placeholder="Ex. Cardiologie"></div>
        <div class="field"><label for="srv-spec">Spécialité</label><input id="srv-spec" name="specialite" placeholder="Ex. Cardiologie interventionnelle"></div>
        <div class="field"><label for="srv-hor">Horaires</label><input id="srv-hor" name="horaires" placeholder="Ex. Lun–Sam 08:00–17:00"></div>
        <div class="field"><label for="srv-tel">Téléphone direct</label><input id="srv-tel" name="telephone" placeholder="71 000 111"></div>
        <div class="field"><label class="checkbox-line" style="margin-top:26px"><input type="checkbox" name="est_urgence" value="1"><span>Service d’urgences 24/7</span></label></div>
      </div>
      <div class="form-actions"><button class="button button-primary">+ Ajouter le service</button></div>
    </form>
  </div>

  <div class="panel">
    <div class="panel-heading"><h2>Liste des services médicaux</h2><div class="search-box"><input type="search" data-table-search="#services-table" placeholder="Rechercher un service…"></div></div>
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
            <button type="button" class="button button-outline button-small" data-open-modal="modal-edit-srv-<?= (int)$s['id'] ?>">Modifier</button>
            <form method="post" action="index.php?page=admin-service-supprimer" data-confirm="Supprimer ce service ?">
              <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>"><input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
              <button class="button button-danger button-small">Supprimer</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
  </div>

  <?php foreach ($services as $s): ?>
  <div id="modal-edit-srv-<?= (int)$s['id'] ?>" class="modal-backdrop" hidden>
    <div class="modal-card" role="dialog" aria-modal="true">
      <header class="modal-header">
        <div><span class="eyebrow">MODIFICATION SERVICE</span><h3><?= e($s['nom']) ?></h3></div>
        <button type="button" class="modal-close" data-close-modal aria-label="Fermer">✕</button>
      </header>
      <form method="post" action="index.php?page=admin-service-sauver" data-validate="service-medical" class="compact-form">
        <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
        <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
        <div class="form-grid">
          <div class="field"><label>Établissement</label><select name="etablissement_id"><?php foreach ($etabs as $et): ?><option value="<?= (int)$et['id'] ?>" <?= (int)$s['etablissement_id'] === (int)$et['id'] ? 'selected' : '' ?>><?= e($et['nom']) ?> (<?= e($et['ville']) ?>)</option><?php endforeach; ?></select></div>
          <div class="field"><label>Nom du service</label><input name="nom" value="<?= e($s['nom']) ?>"></div>
          <div class="field"><label>Spécialité</label><input name="specialite" value="<?= e($s['specialite']) ?>"></div>
          <div class="field"><label>Horaires</label><input name="horaires" value="<?= e($s['horaires'] ?? '') ?>"></div>
          <div class="field"><label>Téléphone direct</label><input name="telephone" value="<?= e($s['telephone'] ?? '') ?>"></div>
          <div class="field"><label class="checkbox-line" style="margin-top:26px"><input type="checkbox" name="est_urgence" value="1" <?= (int)$s['est_urgence'] ? 'checked' : '' ?>><span>Service d’urgences 24/7</span></label></div>
        </div>
        <div class="modal-footer">
          <button type="button" class="button button-quiet" data-close-modal>Annuler</button>
          <button class="button button-primary">Enregistrer</button>
        </div>
      </form>
    </div>
  </div>
  <?php endforeach; ?>
</section>

<?php elseif ($page === 'admin-rendez-vous'):
  $rdvs = $moduleData['rendezVous'] ?? [];
  $praticiens = $moduleData['praticiens'] ?? [];
  $etabs = $moduleData['etablissements'] ?? [];
?>
<div class="workspace-tabs" role="tablist" data-workspace-tabs>
  <button type="button" class="wtab active" role="tab" data-tab-target="tab-rdv-list" aria-selected="true"><span>1 · Rendez-vous réservés</span><b class="wtab-count"><?= count($rdvs) ?></b></button>
  <button type="button" class="wtab" role="tab" data-tab-target="tab-praticiens" aria-selected="false"><span>2 · Praticiens</span><b class="wtab-count"><?= count($praticiens) ?></b></button>
</div>

<section id="tab-rdv-list" class="wtab-panel active" role="tabpanel">
  <div class="panel" style="margin-top:0">
    <div class="panel-heading"><h2>Suivi et validation des rendez-vous</h2><div class="search-box"><input type="search" data-table-search="#rdv-table" placeholder="Rechercher un patient ou praticien…"></div></div>
    <div class="table-wrap"><table class="data-table" id="rdv-table">
      <thead><tr><th>Date & Heure (24h)</th><th>Patient</th><th>Praticien & Établissement</th><th>Motif</th><th>Statut & Actions</th></tr></thead>
      <tbody>
      <?php foreach ($rdvs as $r): ?>
        <tr data-search-row>
          <td><strong><?= e(date('d/m/Y', strtotime($r['date_rendezvous']))) ?> · <?= e(substr((string)$r['heure_rendezvous'], 0, 5)) ?></strong></td>
          <td><strong><?= e($r['patient_nom'] ?: ($r['compte_nom'] ?? 'Patient')) ?></strong><small><?= e($r['compte_email'] ?? $r['patient_telephone'] ?? '') ?></small></td>
          <td><strong>Dr <?= e($r['praticien_prenom'] . ' ' . $r['praticien_nom']) ?></strong><small><?= e($r['specialite']) ?><?= !empty($r['etablissement_nom']) ? ' · ' . e($r['etablissement_nom']) : '' ?></small></td>
          <td><?= e($r['motif']) ?></td>
          <td class="table-actions">
            <form method="post" action="index.php?page=admin-rdv-statut" class="inline-role-form">
              <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>"><input type="hidden" name="id" value="<?= (int)$r['id_rendezvous'] ?>">
              <select name="statut">
                <?php foreach (RendezVous::STATUTS as $st): ?><option value="<?= e($st) ?>" <?= $r['statut'] === $st ? 'selected' : '' ?>><?= e($st) ?></option><?php endforeach; ?>
              </select>
              <button class="button button-outline button-small">OK</button>
            </form>
            <button type="button" class="button button-quiet button-small" data-open-modal="modal-edit-rdv-<?= (int)$r['id_rendezvous'] ?>">Modifier</button>
            <form method="post" action="index.php?page=admin-rdv-supprimer" data-confirm="Supprimer ce rendez-vous ?">
              <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>"><input type="hidden" name="id" value="<?= (int)$r['id_rendezvous'] ?>">
              <button class="button button-danger button-small">Supprimer</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
  </div>

  <?php foreach ($rdvs as $r): $rHeure = substr((string)$r['heure_rendezvous'], 0, 5); ?>
  <div id="modal-edit-rdv-<?= (int)$r['id_rendezvous'] ?>" class="modal-backdrop" hidden>
    <div class="modal-card" role="dialog" aria-modal="true">
      <header class="modal-header">
        <div><span class="eyebrow">MODIFICATION RENDEZ-VOUS</span><h3>RDV #<?= (int)$r['id_rendezvous'] ?></h3></div>
        <button type="button" class="modal-close" data-close-modal aria-label="Fermer">✕</button>
      </header>
      <form method="post" action="index.php?page=admin-rdv-sauver" data-validate="rendez-vous" class="compact-form">
        <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
        <input type="hidden" name="id" value="<?= (int)$r['id_rendezvous'] ?>">
        <div class="form-grid">
          <div class="field full"><label>Praticien</label><select name="id_praticien"><?php foreach ($praticiens as $p): ?><option value="<?= (int)$p['id_praticien'] ?>" <?= (int)$r['id_praticien'] === (int)$p['id_praticien'] ? 'selected' : '' ?>>Dr <?= e($p['prenom'] . ' ' . $p['nom']) ?> — <?= e($p['specialite']) ?></option><?php endforeach; ?></select></div>
          <div class="field"><label>Patient</label><input name="patient_nom" value="<?= e($r['patient_nom'] ?: ($r['compte_nom'] ?? '')) ?>"></div>
          <div class="field"><label>Téléphone</label><input name="patient_telephone" value="<?= e($r['patient_telephone'] ?? '') ?>"></div>
          <div class="field"><label>Date</label><input name="date_rendezvous" type="date" value="<?= e(substr((string)$r['date_rendezvous'], 0, 10)) ?>"></div>
          <div class="field"><label>Horaire (24h)</label><select name="heure_rendezvous"><?php for ($h = 7; $h <= 20; $h++): foreach (['00','30'] as $m): $tVal = sprintf('%02d:%s', $h, $m); ?><option value="<?= $tVal ?>" <?= $rHeure === $tVal ? 'selected' : '' ?>><?= $tVal ?></option><?php endforeach; endfor; ?></select></div>
          <div class="field full"><label>Statut</label><select name="statut"><?php foreach (RendezVous::STATUTS as $st): ?><option value="<?= e($st) ?>" <?= $r['statut'] === $st ? 'selected' : '' ?>><?= e($st) ?></option><?php endforeach; ?></select></div>
          <div class="field full"><label>Motif</label><textarea name="motif" rows="2"><?= e($r['motif']) ?></textarea></div>
        </div>
        <div class="modal-footer">
          <button type="button" class="button button-quiet" data-close-modal>Annuler</button>
          <button class="button button-primary">Enregistrer</button>
        </div>
      </form>
    </div>
  </div>
  <?php endforeach; ?>
</section>

<section id="tab-praticiens" class="wtab-panel" role="tabpanel" hidden>
  <div class="panel" style="margin-top:0">
    <div class="panel-heading"><h2>Ajouter un praticien (lié à l’Annuaire Médical)</h2></div>
    <form method="post" action="index.php?page=admin-praticien-sauver" data-validate="praticien" class="compact-form">
      <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
      <div class="form-grid">
        <div class="field"><label for="pr-nom">Nom</label><input id="pr-nom" name="nom" placeholder="Ex. Mansouri"></div>
        <div class="field"><label for="pr-prenom">Prénom</label><input id="pr-prenom" name="prenom" placeholder="Ex. Youssef"></div>
        <div class="field"><label for="pr-spec">Spécialité</label><input id="pr-spec" name="specialite" placeholder="Ex. Hématologie"></div>
        <div class="field">
          <label for="pr-etab">Établissement rattaché</label>
          <select id="pr-etab" name="etablissement_id">
            <option value="">— Cabinet indépendant —</option>
            <?php foreach ($etabs as $et): ?><option value="<?= (int)$et['id'] ?>"><?= e($et['nom']) ?> (<?= e($et['ville']) ?>)</option><?php endforeach; ?>
          </select>
        </div>
        <div class="field"><label for="pr-tel">Téléphone</label><input id="pr-tel" name="telephone" placeholder="71 000 000"></div>
        <div class="field"><label for="pr-mail">E-mail</label><input id="pr-mail" name="email" type="email" placeholder="dr@clinique.tn"></div>
      </div>
      <div class="form-actions"><button class="button button-primary">+ Ajouter le praticien</button></div>
    </form>
  </div>

  <div class="panel">
    <div class="panel-heading"><h2>Praticiens enregistrés</h2><div class="search-box"><input type="search" data-table-search="#prat-table" placeholder="Rechercher un praticien…"></div></div>
    <div class="table-wrap"><table class="data-table" id="prat-table">
      <thead><tr><th>Praticien</th><th>Spécialité</th><th>Établissement</th><th>Contact</th><th>Actions</th></tr></thead>
      <tbody>
      <?php foreach ($praticiens as $p): ?>
        <tr data-search-row>
          <td><strong>Dr <?= e($p['prenom'] . ' ' . $p['nom']) ?></strong></td>
          <td><span class="pill"><?= e($p['specialite']) ?></span></td>
          <td><?= e($p['etablissement_nom'] ?? $p['adresse'] ?? '—') ?></td>
          <td><?= e($p['telephone'] ?? '—') ?><small><?= e($p['email'] ?? '') ?></small></td>
          <td class="table-actions">
            <button type="button" class="button button-outline button-small" data-open-modal="modal-edit-prat-<?= (int)$p['id_praticien'] ?>">Modifier</button>
            <form method="post" action="index.php?page=admin-praticien-supprimer" data-confirm="Supprimer ce praticien ?">
              <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>"><input type="hidden" name="id" value="<?= (int)$p['id_praticien'] ?>">
              <button class="button button-danger button-small">Supprimer</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
  </div>

  <?php foreach ($praticiens as $p): ?>
  <div id="modal-edit-prat-<?= (int)$p['id_praticien'] ?>" class="modal-backdrop" hidden>
    <div class="modal-card" role="dialog" aria-modal="true">
      <header class="modal-header">
        <div><span class="eyebrow">MODIFICATION PRATICIEN</span><h3>Dr <?= e($p['prenom'] . ' ' . $p['nom']) ?></h3></div>
        <button type="button" class="modal-close" data-close-modal aria-label="Fermer">✕</button>
      </header>
      <form method="post" action="index.php?page=admin-praticien-sauver" data-validate="praticien" class="compact-form">
        <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
        <input type="hidden" name="id" value="<?= (int)$p['id_praticien'] ?>">
        <div class="form-grid">
          <div class="field"><label>Nom</label><input name="nom" value="<?= e($p['nom']) ?>"></div>
          <div class="field"><label>Prénom</label><input name="prenom" value="<?= e($p['prenom']) ?>"></div>
          <div class="field"><label>Spécialité</label><input name="specialite" value="<?= e($p['specialite']) ?>"></div>
          <div class="field"><label>Établissement</label><select name="etablissement_id"><option value="">— Cabinet indépendant —</option><?php foreach ($etabs as $et): ?><option value="<?= (int)$et['id'] ?>" <?= (int)($p['etablissement_id'] ?? 0) === (int)$et['id'] ? 'selected' : '' ?>><?= e($et['nom']) ?> (<?= e($et['ville']) ?>)</option><?php endforeach; ?></select></div>
          <div class="field"><label>Téléphone</label><input name="telephone" value="<?= e($p['telephone'] ?? '') ?>"></div>
          <div class="field"><label>E-mail</label><input name="email" type="email" value="<?= e($p['email'] ?? '') ?>"></div>
        </div>
        <div class="modal-footer">
          <button type="button" class="button button-quiet" data-close-modal>Annuler</button>
          <button class="button button-primary">Enregistrer</button>
        </div>
      </form>
    </div>
  </div>
  <?php endforeach; ?>
</section>

<?php elseif ($page === 'admin-pharmacies'):
  $pharmacies = $moduleData['pharmacies'] ?? [];
  $meds = $moduleData['medicaments'] ?? [];
  $gardes = $moduleData['gardes'] ?? [];
  $dispos = $moduleData['disponibilites'] ?? [];
?>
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
        <div class="field"><label for="m-form">Forme</label><input id="m-form" name="form" placeholder="Ex. Comprimé, Sirop"></div>
        <div class="field"><label for="m-dos">Dosage</label><input id="m-dos" name="dosage" placeholder="Ex. 1000 mg"></div>
        <div class="field full"><label class="checkbox-line"><input type="checkbox" name="requires_prescription" value="1"><span>Ordonnance médicale requise</span></label></div>
      </div>
      <div class="form-actions"><button class="button button-primary">+ Ajouter le médicament</button></div>
    </form>
  </div>

  <div class="panel">
    <div class="panel-heading"><h2>Catalogue des médicaments</h2><div class="search-box"><input type="search" data-table-search="#meds-table" placeholder="Rechercher un médicament…"></div></div>
    <div class="table-wrap"><table class="data-table" id="meds-table">
      <thead><tr><th>Nom</th><th>DCI</th><th>Forme & Dosage</th><th>Ordonnance</th><th>Actions</th></tr></thead>
      <tbody>
      <?php foreach ($meds as $m): ?>
        <tr data-search-row>
          <td><strong><?= e($m->getName()) ?></strong></td>
          <td><?= e($m->getDci() ?? '—') ?></td>
          <td><?= e($m->getForm() . ' ' . ($m->getDosage() ?? '')) ?></td>
          <td><?= $m->getRequiresPrescription() ? '<span class="badge-inline badge-warn">Oui</span>' : '<span class="badge-inline badge-ok">Libre</span>' ?></td>
          <td class="table-actions">
            <button type="button" class="button button-outline button-small" data-open-modal="modal-edit-med-<?= $m->getId() ?>">Modifier</button>
            <form method="post" action="index.php?page=admin-med-supprimer" data-confirm="Supprimer ce médicament ?">
              <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>"><input type="hidden" name="id" value="<?= $m->getId() ?>">
              <button class="button button-danger button-small">Supprimer</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
  </div>

  <?php foreach ($meds as $m): ?>
  <div id="modal-edit-med-<?= $m->getId() ?>" class="modal-backdrop" hidden>
    <div class="modal-card" role="dialog" aria-modal="true">
      <header class="modal-header">
        <div><span class="eyebrow">MODIFICATION MÉDICAMENT</span><h3><?= e($m->getName()) ?></h3></div>
        <button type="button" class="modal-close" data-close-modal aria-label="Fermer">✕</button>
      </header>
      <form method="post" action="index.php?page=admin-med-sauver" data-validate="medicament" class="compact-form">
        <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
        <input type="hidden" name="id" value="<?= $m->getId() ?>">
        <div class="form-grid">
          <div class="field"><label>Nom commercial</label><input name="name" value="<?= e($m->getName()) ?>"></div>
          <div class="field"><label>Substance active (DCI)</label><input name="dci" value="<?= e($m->getDci() ?? '') ?>"></div>
          <div class="field"><label>Forme</label><input name="form" value="<?= e($m->getForm()) ?>"></div>
          <div class="field"><label>Dosage</label><input name="dosage" value="<?= e($m->getDosage() ?? '') ?>"></div>
          <div class="field full"><label class="checkbox-line"><input type="checkbox" name="requires_prescription" value="1" <?= $m->getRequiresPrescription() ? 'checked' : '' ?>><span>Ordonnance médicale requise</span></label></div>
        </div>
        <div class="modal-footer">
          <button type="button" class="button button-quiet" data-close-modal>Annuler</button>
          <button class="button button-primary">Enregistrer</button>
        </div>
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
          <label for="g-etab">Pharmacie (depuis l’Annuaire)</label>
          <select id="g-etab" name="etablissement_id">
            <option value="">— Choisir une pharmacie —</option>
            <?php foreach ($pharmacies as $ph): ?><option value="<?= $ph->getId() ?>"><?= e($ph->getNom()) ?> (<?= e($ph->getVille()) ?>)</option><?php endforeach; ?>
          </select>
        </div>
        <div class="field"><label for="g-notes">Notes</label><input id="g-notes" name="notes" placeholder="Ex. Garde de nuit"></div>
        <div class="field"><label for="g-start">Date de début</label><input id="g-start" name="start_date" type="date" value="<?= date('Y-m-d') ?>"></div>
        <div class="field"><label for="g-end">Date de fin</label><input id="g-end" name="end_date" type="date" value="<?= date('Y-m-d', strtotime('+6 days')) ?>"></div>
      </div>
      <div class="form-actions"><button class="button button-primary">+ Enregistrer la garde</button></div>
    </form>
  </div>

  <div class="panel">
    <div class="panel-heading"><h2>Périodes de garde enregistrées</h2><div class="search-box"><input type="search" data-table-search="#gardes-table" placeholder="Rechercher une pharmacie…"></div></div>
    <div class="table-wrap"><table class="data-table" id="gardes-table">
      <thead><tr><th>Pharmacie</th><th>Début</th><th>Fin</th><th>Notes</th><th>Actions</th></tr></thead>
      <tbody>
      <?php foreach ($gardes as $g): ?>
        <tr data-search-row>
          <td><strong><?= e($g->getEtablissementName()) ?></strong></td>
          <td><?= e(date('d/m/Y', strtotime($g->getStartDate()))) ?></td>
          <td><?= e(date('d/m/Y', strtotime($g->getEndDate()))) ?></td>
          <td><?= e($g->getNotes() ?? '—') ?></td>
          <td class="table-actions">
            <button type="button" class="button button-outline button-small" data-open-modal="modal-edit-garde-<?= $g->getId() ?>">Modifier</button>
            <form method="post" action="index.php?page=admin-garde-supprimer" data-confirm="Supprimer cette garde ?">
              <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>"><input type="hidden" name="id" value="<?= $g->getId() ?>">
              <button class="button button-danger button-small">Supprimer</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
  </div>

  <?php foreach ($gardes as $g): ?>
  <div id="modal-edit-garde-<?= $g->getId() ?>" class="modal-backdrop" hidden>
    <div class="modal-card" role="dialog" aria-modal="true">
      <header class="modal-header">
        <div><span class="eyebrow">MODIFICATION GARDE</span><h3><?= e($g->getEtablissementName()) ?></h3></div>
        <button type="button" class="modal-close" data-close-modal aria-label="Fermer">✕</button>
      </header>
      <form method="post" action="index.php?page=admin-garde-sauver" data-validate="garde" class="compact-form">
        <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
        <input type="hidden" name="id" value="<?= $g->getId() ?>">
        <div class="form-grid">
          <div class="field"><label>Pharmacie</label><select name="etablissement_id"><?php foreach ($pharmacies as $ph): ?><option value="<?= $ph->getId() ?>" <?= $g->getEtablissementId() === $ph->getId() ? 'selected' : '' ?>><?= e($ph->getNom()) ?> (<?= e($ph->getVille()) ?>)</option><?php endforeach; ?></select></div>
          <div class="field"><label>Notes</label><input name="notes" value="<?= e($g->getNotes() ?? '') ?>"></div>
          <div class="field"><label>Date de début</label><input name="start_date" type="date" value="<?= e(substr($g->getStartDate(), 0, 10)) ?>"></div>
          <div class="field"><label>Date de fin</label><input name="end_date" type="date" value="<?= e(substr($g->getEndDate(), 0, 10)) ?>"></div>
        </div>
        <div class="modal-footer">
          <button type="button" class="button button-quiet" data-close-modal>Annuler</button>
          <button class="button button-primary">Enregistrer</button>
        </div>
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
          <?php foreach ($pharmacies as $ph): ?><option value="<?= $ph->getId() ?>"><?= e($ph->getNom()) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label for="st-med">Médicament</label>
        <select id="st-med" name="medicament_id">
          <?php foreach ($meds as $m): ?><option value="<?= $m->getId() ?>"><?= e($m->getName() . ' ' . ($m->getDosage() ?? '')) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="field"><label for="st-qty">Quantité</label><input id="st-qty" name="quantity" type="number" min="0" value="10"></div>
      <button class="button button-primary">Enregistrer le stock</button>
    </form>
  </div>

  <div class="panel">
    <div class="panel-heading"><h2>Stocks déclarés</h2><div class="search-box"><input type="search" data-table-search="#stock-table" placeholder="Filtrer par pharmacie ou médicament…"></div></div>
    <div class="table-wrap"><table class="data-table" id="stock-table">
      <thead><tr><th>Pharmacie</th><th>Médicament</th><th>Quantité</th><th>Actions</th></tr></thead>
      <tbody>
      <?php foreach ($dispos as $d): ?>
        <tr data-search-row>
          <td><strong><?= e($d->getEtablissementName()) ?></strong></td>
          <td><?= e($d->getMedicamentName()) ?></td>
          <td><span class="badge-inline <?= $d->getQuantity() > 0 ? 'badge-ok' : 'badge-danger' ?>"><?= $d->getQuantity() ?> boîte(s)</span></td>
          <td>
            <form method="post" action="index.php?page=admin-stock-supprimer" data-confirm="Retirer cette ligne de stock ?">
              <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>"><input type="hidden" name="id" value="<?= $d->getId() ?>">
              <button class="button button-danger button-small">Supprimer</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
  </div>
</section>

<?php elseif ($page === 'admin-laboratoires'):
  $demandes = $moduleData['demandes'] ?? [];
  $analyses = $moduleData['analyses'] ?? [];
  $labos = $moduleData['laboratoires'] ?? [];
  $crs = $moduleData['comptesRendus'] ?? [];
  $allUsers = $moduleData['utilisateurs'] ?? [];
?>
<div class="workspace-tabs" role="tablist" data-workspace-tabs>
  <button type="button" class="wtab active" role="tab" data-tab-target="tab-demandes" aria-selected="true"><span>1 · Demandes & Prélèvements</span><b class="wtab-count"><?= count($demandes) ?></b></button>
  <button type="button" class="wtab" role="tab" data-tab-target="tab-analyses" aria-selected="false"><span>2 · Analyses médicales</span><b class="wtab-count"><?= count($analyses) ?></b></button>
  <button type="button" class="wtab" role="tab" data-tab-target="tab-cr" aria-selected="false"><span>3 · Comptes rendus patients</span><b class="wtab-count"><?= count($crs) ?></b></button>
</div>

<section id="tab-demandes" class="wtab-panel active" role="tabpanel">
  <div class="panel" style="margin-top:0">
    <div class="panel-heading"><h2>Demandes de prélèvement</h2><div class="search-box"><input type="search" data-table-search="#demandes-table" placeholder="Rechercher un patient, analyse ou lieu…"></div></div>
    <div class="table-wrap"><table class="data-table" id="demandes-table">
      <thead><tr><th>Patient</th><th>Analyse & Lieu</th><th>Date souhaitée (24h)</th><th>Statut & Actions</th></tr></thead>
      <tbody>
      <?php foreach ($demandes as $dem):
        [$stLbl, $stCol] = LaboratoireController::DEMANDE_STATUTS[$dem['statut']] ?? [$dem['statut'], 'neutral'];
      ?>
        <tr data-search-row>
          <td><strong>#<?= (int)$dem['id'] ?> · <?= e($dem['nom_patient']) ?></strong><small><?= e($dem['compte_email'] ?? '') ?></small></td>
          <td><strong><?= e($dem['analyse_nom']) ?></strong><small><?= (int)$dem['a_domicile'] ? 'À domicile · ' . e((string)$dem['adresse_domicile']) : e($dem['laboratoire_nom'] ?: 'Laboratoire') ?></small></td>
          <td><strong><?= e(date('d/m/Y', strtotime($dem['date_souhaitee']))) ?> · <?= e(substr((string)$dem['heure_souhaitee'], 0, 5)) ?></strong></td>
          <td class="table-actions">
            <span class="badge-inline badge-<?= e($stCol) ?>"><?= e($stLbl) ?></span>
            <form method="post" action="index.php?page=admin-demande-statut" class="inline-role-form">
              <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>"><input type="hidden" name="id" value="<?= (int)$dem['id'] ?>">
              <select name="statut"><?php foreach (LaboratoireController::DEMANDE_STATUTS as $sk => [$sl]): ?><option value="<?= e($sk) ?>" <?= $dem['statut'] === $sk ? 'selected' : '' ?>><?= e($sl) ?></option><?php endforeach; ?></select>
              <button class="button button-outline button-small">OK</button>
            </form>
            <form method="post" action="index.php?page=admin-demande-supprimer" data-confirm="Supprimer définitivement cette demande ?">
              <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>"><input type="hidden" name="id" value="<?= (int)$dem['id'] ?>">
              <button class="button button-danger button-small">Supprimer</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
  </div>
</section>

<section id="tab-analyses" class="wtab-panel" role="tabpanel" hidden>
  <div class="panel" style="margin-top:0">
    <div class="panel-heading"><h2>Ajouter une analyse médicale (liée à un laboratoire)</h2></div>
    <form method="post" action="index.php?page=admin-analyse-sauver" data-validate="analyse" class="compact-form">
      <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
      <div class="form-grid">
        <div class="field"><label for="an-nom">Nom de l’analyse</label><input id="an-nom" name="nom" placeholder="Ex. Bilan hépatique"></div>
        <div class="field">
          <label for="an-lab">Laboratoire</label>
          <select id="an-lab" name="etablissement_id">
            <option value="">— Laboratoire partenaire —</option>
            <?php foreach ($labos as $lb): ?><option value="<?= (int)$lb['id'] ?>"><?= e($lb['nom']) ?> (<?= e($lb['ville']) ?>)</option><?php endforeach; ?>
          </select>
        </div>
        <div class="field">
          <label for="an-type">Type d’échantillon</label>
          <select id="an-type" name="type_echantillon">
            <?php foreach (AnalyseMedicale::TYPES_ECHANTILLON as $te): ?><option value="<?= e($te) ?>"><?= e($te) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="field"><label for="an-prix">Prix (DT)</label><input id="an-prix" name="prix" type="number" step="0.5" placeholder="25.00"></div>
        <div class="field"><label for="an-delai">Délai de résultat (heures)</label><input id="an-delai" name="delai_heures" type="number" value="24"></div>
        <div class="field"><label class="checkbox-line" style="margin-top:26px"><input type="checkbox" name="a_jeun" value="1"><span>Patient à jeun requis</span></label></div>
        <div class="field full"><label for="an-desc">Description</label><input id="an-desc" name="description" placeholder="Paramètres mesurés par cette analyse…"></div>
      </div>
      <div class="form-actions"><button class="button button-primary">+ Ajouter l’analyse</button></div>
    </form>
  </div>

  <div class="panel">
    <div class="panel-heading"><h2>Catalogue des analyses</h2><div class="search-box"><input type="search" data-table-search="#analyses-table" placeholder="Rechercher une analyse…"></div></div>
    <div class="table-wrap"><table class="data-table" id="analyses-table">
      <thead><tr><th>Analyse</th><th>Laboratoire</th><th>Échantillon</th><th>Prix & Délai</th><th>Actions</th></tr></thead>
      <tbody>
      <?php foreach ($analyses as $an): ?>
        <tr data-search-row>
          <td><strong><?= e($an['nom']) ?></strong><small><?= e($an['description']) ?></small></td>
          <td><?= e($an['laboratoire_nom'] ?? '—') ?></td>
          <td><span class="pill"><?= e($an['type_echantillon']) ?></span></td>
          <td><strong><?= number_format((float)$an['prix'], 2, ',', ' ') ?> DT</strong> · <?= (int)$an['delai_heures'] ?> h</td>
          <td class="table-actions">
            <button type="button" class="button button-outline button-small" data-open-modal="modal-edit-analyse-<?= (int)$an['id'] ?>">Modifier</button>
            <form method="post" action="index.php?page=admin-analyse-supprimer" data-confirm="Supprimer cette analyse ?">
              <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>"><input type="hidden" name="id" value="<?= (int)$an['id'] ?>">
              <button class="button button-danger button-small">Supprimer</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
  </div>

  <?php foreach ($analyses as $an): ?>
  <div id="modal-edit-analyse-<?= (int)$an['id'] ?>" class="modal-backdrop" hidden>
    <div class="modal-card" role="dialog" aria-modal="true">
      <header class="modal-header">
        <div><span class="eyebrow">MODIFICATION ANALYSE</span><h3><?= e($an['nom']) ?></h3></div>
        <button type="button" class="modal-close" data-close-modal aria-label="Fermer">✕</button>
      </header>
      <form method="post" action="index.php?page=admin-analyse-sauver" data-validate="analyse" class="compact-form">
        <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
        <input type="hidden" name="id" value="<?= (int)$an['id'] ?>">
        <div class="form-grid">
          <div class="field"><label>Nom de l’analyse</label><input name="nom" value="<?= e($an['nom']) ?>"></div>
          <div class="field"><label>Laboratoire</label><select name="etablissement_id"><option value="">— Laboratoire partenaire —</option><?php foreach ($labos as $lb): ?><option value="<?= (int)$lb['id'] ?>" <?= (int)($an['etablissement_id'] ?? 0) === (int)$lb['id'] ? 'selected' : '' ?>><?= e($lb['nom']) ?> (<?= e($lb['ville']) ?>)</option><?php endforeach; ?></select></div>
          <div class="field"><label>Échantillon</label><select name="type_echantillon"><?php foreach (AnalyseMedicale::TYPES_ECHANTILLON as $te): ?><option value="<?= e($te) ?>" <?= $an['type_echantillon'] === $te ? 'selected' : '' ?>><?= e($te) ?></option><?php endforeach; ?></select></div>
          <div class="field"><label>Prix (DT)</label><input name="prix" type="number" step="0.5" value="<?= e((string)$an['prix']) ?>"></div>
          <div class="field"><label>Délai (heures)</label><input name="delai_heures" type="number" value="<?= (int)$an['delai_heures'] ?>"></div>
          <div class="field"><label class="checkbox-line" style="margin-top:26px"><input type="checkbox" name="a_jeun" value="1" <?= (int)$an['a_jeun'] ? 'checked' : '' ?>><span>À jeun requis</span></label></div>
          <div class="field full"><label>Description</label><input name="description" value="<?= e($an['description']) ?>"></div>
        </div>
        <div class="modal-footer">
          <button type="button" class="button button-quiet" data-close-modal>Annuler</button>
          <button class="button button-primary">Enregistrer</button>
        </div>
      </form>
    </div>
  </div>
  <?php endforeach; ?>
</section>

<section id="tab-cr" class="wtab-panel" role="tabpanel" hidden>
  <div class="panel" style="margin-top:0">
    <div class="panel-heading"><h2>Publier un compte rendu d’analyse</h2></div>
    <form method="post" action="index.php?page=admin-cr-sauver" data-validate="compte-rendu" class="compact-form">
      <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
      <div class="form-grid">
        <div class="field full">
          <label for="cr-dem">Demande associée (facultatif — remplit automatiquement patient & analyse et passe la demande à Terminée)</label>
          <select id="cr-dem" name="demande_id">
            <option value="">— Sans demande associée —</option>
            <?php foreach ($demandes as $dem): if ($dem['statut'] === 'ANNULE') continue; ?>
              <option value="<?= (int)$dem['id'] ?>">#<?= (int)$dem['id'] ?> · <?= e($dem['nom_patient']) ?> — <?= e($dem['analyse_nom']) ?> (<?= e(date('d/m/Y', strtotime($dem['date_souhaitee']))) ?>)</option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field">
          <label for="cr-an">Analyse réalisée (si sans demande)</label>
          <select id="cr-an" name="id_analyse">
            <option value="">— Choisir —</option>
            <?php foreach ($analyses as $an): ?><option value="<?= (int)$an['id'] ?>"><?= e($an['nom']) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="field">
          <label for="cr-user">Compte utilisateur associé (facultatif)</label>
          <select id="cr-user" name="utilisateur_id">
            <option value="">— Patient externe —</option>
            <?php foreach ($allUsers as $u): ?><option value="<?= (int)$u['id'] ?>"><?= e($u['nom']) ?> (<?= e($u['email']) ?>)</option><?php endforeach; ?>
          </select>
        </div>
        <div class="field"><label for="cr-pat">Nom du patient</label><input id="cr-pat" name="nom_patient" placeholder="Ex. Donneur Démo Un"></div>
        <div class="field"><label for="cr-date">Date de prélèvement</label><input id="cr-date" name="date_prelevement" type="date" value="<?= date('Y-m-d') ?>"></div>
        <div class="field">
          <label for="cr-int">Interprétation</label>
          <select id="cr-int" name="interpretation">
            <option value="Normal">Normal</option>
            <option value="Anormal">Anormal</option>
          </select>
        </div>
        <div class="field"><label for="cr-com">Commentaire du biologiste</label><input id="cr-com" name="commentaire" placeholder="Recommandation facultative"></div>
        <div class="field full"><label for="cr-res">Résultat détaillé</label><textarea id="cr-res" name="resultat" rows="2" placeholder="Valeurs mesurées…"></textarea></div>
      </div>
      <div class="form-actions"><button class="button button-primary">+ Enregistrer le compte rendu</button></div>
    </form>
  </div>

  <div class="panel">
    <div class="panel-heading"><h2>Comptes rendus enregistrés</h2></div>
    <div class="table-wrap"><table class="data-table">
      <thead><tr><th>Patient</th><th>Analyse</th><th>Date</th><th>Interprétation</th><th>Actions</th></tr></thead>
      <tbody>
      <?php foreach ($crs as $cr): ?>
        <tr>
          <td><strong><?= e($cr['nom_patient']) ?></strong><small><?= e($cr['compte_email'] ?? '') ?></small></td>
          <td><strong><?= e($cr['analyse_nom']) ?></strong><small><?= e($cr['resultat']) ?></small></td>
          <td><?= e(date('d/m/Y', strtotime($cr['date_prelevement']))) ?></td>
          <td><span class="badge-inline <?= $cr['interpretation']==='Normal'?'badge-ok':'badge-danger' ?>"><?= e($cr['interpretation']) ?></span></td>
          <td class="table-actions">
            <button type="button" class="button button-outline button-small" data-open-modal="modal-edit-cr-<?= (int)$cr['id'] ?>">Modifier</button>
            <form method="post" action="index.php?page=admin-cr-supprimer" data-confirm="Supprimer ce compte rendu ?">
              <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>"><input type="hidden" name="id" value="<?= (int)$cr['id'] ?>">
              <button class="button button-danger button-small">Supprimer</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
  </div>

  <?php foreach ($crs as $cr): ?>
  <div id="modal-edit-cr-<?= (int)$cr['id'] ?>" class="modal-backdrop" hidden>
    <div class="modal-card" role="dialog" aria-modal="true">
      <header class="modal-header">
        <div><span class="eyebrow">MODIFICATION COMPTE RENDU</span><h3><?= e($cr['nom_patient'] . ' · ' . $cr['analyse_nom']) ?></h3></div>
        <button type="button" class="modal-close" data-close-modal aria-label="Fermer">✕</button>
      </header>
      <form method="post" action="index.php?page=admin-cr-sauver" data-validate="compte-rendu" class="compact-form">
        <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
        <input type="hidden" name="id" value="<?= (int)$cr['id'] ?>">
        <input type="hidden" name="demande_id" value="<?= (int)($cr['demande_id'] ?? 0) ?>">
        <div class="form-grid">
          <div class="field"><label>Analyse</label><select name="id_analyse"><?php foreach ($analyses as $an): ?><option value="<?= (int)$an['id'] ?>" <?= (int)$cr['id_analyse'] === (int)$an['id'] ? 'selected' : '' ?>><?= e($an['nom']) ?></option><?php endforeach; ?></select></div>
          <div class="field"><label>Compte patient</label><select name="utilisateur_id"><option value="">— Patient externe —</option><?php foreach ($allUsers as $u): ?><option value="<?= (int)$u['id'] ?>" <?= (int)($cr['utilisateur_id'] ?? 0) === (int)$u['id'] ? 'selected' : '' ?>><?= e($u['nom']) ?> (<?= e($u['email']) ?>)</option><?php endforeach; ?></select></div>
          <div class="field"><label>Nom du patient</label><input name="nom_patient" value="<?= e($cr['nom_patient']) ?>"></div>
          <div class="field"><label>Date de prélèvement</label><input name="date_prelevement" type="date" value="<?= e(substr((string)$cr['date_prelevement'], 0, 10)) ?>"></div>
          <div class="field"><label>Interprétation</label><select name="interpretation"><option value="Normal" <?= $cr['interpretation']==='Normal'?'selected':'' ?>>Normal</option><option value="Anormal" <?= $cr['interpretation']==='Anormal'?'selected':'' ?>>Anormal</option></select></div>
          <div class="field"><label>Commentaire</label><input name="commentaire" value="<?= e($cr['commentaire'] ?? '') ?>"></div>
          <div class="field full"><label>Résultat détaillé</label><textarea name="resultat" rows="3"><?= e($cr['resultat']) ?></textarea></div>
        </div>
        <div class="modal-footer">
          <button type="button" class="button button-quiet" data-close-modal>Annuler</button>
          <button class="button button-primary">Enregistrer</button>
        </div>
      </form>
    </div>
  </div>
  <?php endforeach; ?>
</section>
<?php endif; ?>
