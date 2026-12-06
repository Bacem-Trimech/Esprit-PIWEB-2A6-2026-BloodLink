<?php
$flashNotice = $notice ?? '';
$pageErrors = $errors ?? [];
$rdvDans24h = static function (array $rdv): bool {
    if (!in_array($rdv['statut'] ?? '', ['En attente', 'Confirmé'], true)) return false;
    try {
        $debut = new DateTimeImmutable((string)$rdv['date_rendezvous'] . ' ' . (string)$rdv['heure_rendezvous']);
        $maintenant = new DateTimeImmutable();
        return $debut > $maintenant && $debut <= $maintenant->modify('+24 hours');
    } catch (Throwable) {
        return false;
    }
};
$horaires24h = [];
for ($h = 7; $h <= 20; $h++) {
    $horaires24h[] = sprintf('%02d:00', $h);
    $horaires24h[] = sprintf('%02d:30', $h);
}
$horaires24h[] = '21:00';
?>

<?php if ($flashNotice !== ''): ?>
  <div class="notice notice-success" role="status"><?= e($flashNotice) ?></div>
<?php endif; ?>

<?php if ($pageErrors): ?>
  <div class="notice notice-error" role="alert">
    <?php foreach ($pageErrors as $err): ?>
      <div><?= e($err) ?></div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php if ($page === 'tableau-bord'):
  $stats = $viewData['stats'] ?? [];
  $tot = $stats['totaux'] ?? [];
  $parSpec = $stats['parSpecialite'] ?? [];
  $parPrat = $stats['parPraticien'] ?? [];
  $parRole = $stats['parRole'] ?? [];
  $maxSpecRdv = max(1, ...array_map(static fn(array $r): int => (int)$r['nb_rdv'], $parSpec ?: [['nb_rdv' => 1]]));
?>
  <div class="page-intro">
    <div>
      <span class="eyebrow">DIRECTION & SUPERVISION</span>
      <h1>Tableau de bord & Bilans Rendez-vous</h1>
      <p>Vue analytique des consultations médicales, des praticiens actifs et des comptes utilisateurs par rôle.</p>
    </div>
    <div style="display:flex;gap:10px;flex-wrap:wrap">
      <a class="button button-outline" href="index.php?page=utilisateurs">Gérer les utilisateurs</a>
      <a class="button button-primary" href="index.php?page=admin-rendez-vous">Gérer les RDV & Praticiens</a>
    </div>
  </div>

  <div class="kpi-grid" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:14px;margin-bottom:20px">
    <article class="panel" style="margin:0">
      <small class="muted">Rendez-vous enregistrés</small>
      <div style="font-size:1.9rem;font-weight:800;color:#0f172a;margin-top:4px"><?= (int)($tot['rdv_total'] ?? 0) ?></div>
      <small class="muted"><?= (int)($tot['a_venir'] ?? 0) ?> à venir (actifs)</small>
    </article>
    <article class="panel" style="margin:0">
      <small class="muted">Confirmés / En attente</small>
      <div style="font-size:1.9rem;font-weight:800;color:#15803d;margin-top:4px"><?= (int)($tot['confirmes'] ?? 0) ?> <span style="font-size:1rem;color:#b45309">/ <?= (int)($tot['en_attente'] ?? 0) ?></span></div>
      <small class="muted"><?= (int)($tot['termines'] ?? 0) ?> terminé(s) · <?= (int)($tot['annules'] ?? 0) ?> annulé(s)</small>
    </article>
    <article class="panel" style="margin:0">
      <small class="muted">Praticiens référencés</small>
      <div style="font-size:1.9rem;font-weight:800;color:#b91c1c;margin-top:4px"><?= (int)($tot['praticiens'] ?? 0) ?></div>
      <small class="muted"><?= count($parSpec) ?> spécialité(s) couverte(s)</small>
    </article>
    <article class="panel" style="margin:0">
      <small class="muted">Comptes utilisateurs</small>
      <div style="font-size:1.9rem;font-weight:800;color:#1d4ed8;margin-top:4px"><?= (int)($tot['utilisateurs'] ?? 0) ?></div>
      <small class="muted"><?= (int)($tot['utilisateurs_actifs'] ?? 0) ?> compte(s) actif(s)</small>
    </article>
  </div>

  <div class="detail-grid">
    <section class="panel" style="margin-top:0">
      <div class="panel-heading"><h2>Rendez-vous par spécialité médicale</h2></div>
      <?php if ($parSpec): ?>
        <div style="display:flex;flex-direction:column;gap:12px">
          <?php foreach ($parSpec as $sp):
            $pct = round(((int)$sp['nb_rdv'] / $maxSpecRdv) * 100);
          ?>
            <div>
              <div style="display:flex;justify-content:space-between;font-size:.9rem;margin-bottom:4px">
                <strong><?= e($sp['specialite']) ?> <span class="muted">(<?= (int)$sp['nb_praticiens'] ?> prat.)</span></strong>
                <span><strong><?= (int)$sp['nb_rdv'] ?></strong> RDV (<?= (int)$sp['nb_confirmes'] ?> conf.)</span>
              </div>
              <div style="height:10px;border-radius:999px;background:#f1f5f9;overflow:hidden">
                <div style="height:100%;width:<?= $pct ?>%;background:linear-gradient(90deg,#d92735,#ef4444);border-radius:999px"></div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <p class="muted">Aucune spécialité enregistrée.</p>
      <?php endif; ?>
    </section>

    <section class="panel" style="margin-top:0">
      <div class="panel-heading"><h2>Utilisateurs par rôle</h2><a class="text-link" href="index.php?page=utilisateurs">Gérer →</a></div>
      <div class="table-wrap"><table class="data-table">
        <thead><tr><th>Rôle</th><th>Total</th><th>Actifs</th></tr></thead>
        <tbody>
          <?php foreach ($parRole as $rl): ?>
            <tr>
              <td><span class="pill"><?= e(Utilisateur::labelForRole((string)$rl['role'])) ?></span></td>
              <td><strong><?= (int)$rl['total'] ?></strong></td>
              <td><span class="badge-inline badge-ok"><?= (int)$rl['actifs'] ?> actif(s)</span></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table></div>
    </section>
  </div>

  <section class="panel">
    <div class="panel-heading">
      <h2>Activité par praticien</h2>
      <div class="search-box"><input type="search" data-table-search="#dash-prat-table" placeholder="Rechercher un praticien ou établissement…"></div>
    </div>
    <div class="table-wrap"><table class="data-table" id="dash-prat-table">
      <thead><tr><th>Praticien</th><th>Spécialité</th><th>Établissement</th><th>Total RDV</th><th>Confirmés</th><th>En attente</th><th>Terminés</th></tr></thead>
      <tbody>
        <?php foreach ($parPrat as $pp): ?>
          <tr data-search-row>
            <td><strong>Dr <?= e($pp['prenom'] . ' ' . $pp['nom']) ?></strong></td>
            <td><span class="pill"><?= e($pp['specialite']) ?></span></td>
            <td><?= e($pp['etablissement_nom'] ?: 'Cabinet indépendant') ?></td>
            <td><strong><?= (int)$pp['total_rdv'] ?></strong></td>
            <td><span class="badge-inline badge-ok"><?= (int)$pp['confirmes'] ?></span></td>
            <td><span class="badge-inline badge-warn"><?= (int)$pp['en_attente'] ?></span></td>
            <td><span class="badge-inline badge-neutral"><?= (int)$pp['termines'] ?></span></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table></div>
  </section>

<?php elseif ($page === 'utilisateurs'):
  $users = $viewData['utilisateurs'] ?? [];
  $roleFilter = (string)($viewData['roleFilter'] ?? '');
?>
  <div class="page-intro">
    <div>
      <span class="eyebrow">MODULE UTILISATEURS & RÔLES (CRUD COMPLET)</span>
      <h1>Utilisateurs & Rôles</h1>
      <p>Ajoutez un compte, recherchez par nom/e-mail/rôle, attribuez un rôle en ligne, activez/désactivez ou supprimez un utilisateur.</p>
    </div>
    <button type="button" class="button button-primary" data-open-modal="modal-add-user">+ Ajouter un utilisateur</button>
  </div>

  <section class="panel" style="margin-top:0">
    <div class="panel-heading" style="flex-wrap:wrap;gap:12px">
      <div class="search-box" style="flex:1;min-width:240px">
        <input type="search" data-table-search="#users-table" placeholder="Rechercher un utilisateur par nom, e-mail ou rôle…">
      </div>
      <form method="get" action="index.php" class="inline-role-form">
        <input type="hidden" name="page" value="utilisateurs">
        <select name="role">
          <option value="">Tous les rôles (<?= count($users) ?>)</option>
          <?php foreach (Utilisateur::ROLES as $rk => $rlbl): ?>
            <option value="<?= e($rk) ?>" <?= $roleFilter === $rk ? 'selected' : '' ?>><?= e($rlbl) ?></option>
          <?php endforeach; ?>
        </select>
        <button class="button button-outline button-small" type="submit">Filtrer</button>
      </form>
    </div>

    <div class="table-wrap"><table class="data-table" id="users-table">
      <thead><tr><th>Utilisateur</th><th>Contact</th><th>Statut</th><th>RDV</th><th>Rôle & Actions</th></tr></thead>
      <tbody>
        <?php foreach ($users as $u):
          $isSelf = ((int)$u['id'] === (int)($current['id'] ?? 0));
        ?>
          <tr data-search-row>
            <td>
              <strong><?= e($u['nom']) ?></strong>
              <?php if ($isSelf): ?><span class="badge-inline badge-ok">Vous</span><?php endif; ?>
              <small><?= e($u['email']) ?></small>
            </td>
            <td><?= e($u['telephone'] ?: '—') ?><small><?= e($u['ville'] ?: '') ?></small></td>
            <td><?= !empty($u['actif']) ? '<span class="badge-inline badge-ok">Actif</span>' : '<span class="badge-inline badge-danger">Désactivé</span>' ?></td>
            <td><strong><?= (int)($u['nb_rdv'] ?? 0) ?></strong></td>
            <td class="table-actions">
              <form method="post" action="index.php?page=admin-utilisateur-sauver" class="inline-role-form">
                <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
                <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                <select name="role" aria-label="Rôle de <?= e($u['nom']) ?>">
                  <?php foreach (Utilisateur::ROLES as $rk => $rlbl): ?>
                    <option value="<?= e($rk) ?>" <?= $u['role'] === $rk ? 'selected' : '' ?>><?= e($rlbl) ?></option>
                  <?php endforeach; ?>
                </select>
                <button class="button button-outline button-small" type="submit">Changer rôle</button>
              </form>
              <?php if (!$isSelf): ?>
                <form method="post" action="index.php?page=admin-utilisateur-actif" data-confirm="<?= !empty($u['actif']) ? 'Désactiver ce compte ?' : 'Réactiver ce compte ?' ?>">
                  <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
                  <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                  <button class="button button-quiet button-small" type="submit"><?= !empty($u['actif']) ? 'Désactiver' : 'Réactiver' ?></button>
                </form>
                <form method="post" action="index.php?page=admin-utilisateur-supprimer" data-confirm="Supprimer définitivement ce compte utilisateur ?">
                  <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
                  <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                  <button class="button button-danger button-small" type="submit">Supprimer</button>
                </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table></div>
  </section>

  <div id="modal-add-user" class="modal-backdrop" hidden>
    <div class="modal-card" role="dialog" aria-modal="true" aria-labelledby="title-add-user">
      <div class="modal-head">
        <div>
          <h3 id="title-add-user">Ajouter un utilisateur</h3>
          <p class="muted">Créez un nouveau compte avec un mot de passe chiffré (12 caractères min.).</p>
        </div>
        <button type="button" class="modal-close" data-close-modal aria-label="Fermer">×</button>
      </div>
      <form method="post" action="index.php?page=admin-utilisateur-sauver" data-validate="utilisateur" class="compact-form">
        <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
        <input type="hidden" name="id" value="0">
        <div class="form-grid">
          <div class="field"><label for="u-nom">Nom complet</label><input id="u-nom" name="nom" placeholder="Ex. Nadia Trabelsi"></div>
          <div class="field"><label for="u-email">Adresse e-mail</label><input id="u-email" name="email" type="email" placeholder="nadia@bloodlink.test"></div>
          <div class="field">
            <label for="u-role">Rôle</label>
            <select id="u-role" name="role">
              <?php foreach (Utilisateur::ROLES as $rk => $rlbl): ?>
                <option value="<?= e($rk) ?>"><?= e($rlbl) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field"><label for="u-pass">Mot de passe (12 car. min.)</label><input id="u-pass" name="mot_de_passe" type="password" autocomplete="new-password"></div>
          <div class="field"><label for="u-tel">Téléphone (facultatif)</label><input id="u-tel" name="telephone" placeholder="+216 98 000 000"></div>
          <div class="field"><label for="u-ville">Ville (facultatif)</label><input id="u-ville" name="ville" placeholder="Tunis"></div>
          <div class="field full"><label class="checkbox-line"><input type="checkbox" name="actif" value="1" checked><span>Compte immédiatement actif</span></label></div>
        </div>
        <div class="form-actions"><button type="submit" class="button button-primary">Créer l’utilisateur</button></div>
      </form>
    </div>
  </div>

<?php elseif ($page === 'admin-rendez-vous'):
  $rdvs = $viewData['rendezVous'] ?? [];
  $praticiens = $viewData['praticiens'] ?? [];
  $etabs = $viewData['etablissements'] ?? [];
  $patients = $viewData['patients'] ?? [];
  $tot = $viewData['stats']['totaux'] ?? [];
  $statutFilter = (string)($viewData['statutFilter'] ?? '');
?>
  <div class="page-intro">
    <div>
      <span class="eyebrow">MODULE 2 · GESTION OPÉRATIONNELLE</span>
      <h1>Praticiens & Rendez-vous médicaux</h1>
      <p>Validez les demandes patients, modifiez un créneau en 24h et gérez les praticiens rattachés aux établissements.</p>
    </div>
    <button type="button" class="button button-primary" data-open-modal="modal-add-rdv">+ Ajouter un rendez-vous</button>
  </div>

  <div class="kpi-grid" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:12px;margin-bottom:18px">
    <article class="panel" style="margin:0"><small class="muted">Total RDV</small><div style="font-size:1.55rem;font-weight:800"><?= (int)($tot['rdv_total'] ?? count($rdvs)) ?></div></article>
    <article class="panel" style="margin:0"><small class="muted">En attente</small><div style="font-size:1.55rem;font-weight:800;color:#b45309"><?= (int)($tot['en_attente'] ?? 0) ?></div></article>
    <article class="panel" style="margin:0"><small class="muted">Confirmés</small><div style="font-size:1.55rem;font-weight:800;color:#15803d"><?= (int)($tot['confirmes'] ?? 0) ?></div></article>
    <article class="panel" style="margin:0"><small class="muted">Praticiens</small><div style="font-size:1.55rem;font-weight:800;color:#b91c1c"><?= count($praticiens) ?></div></article>
  </div>

  <div class="workspace-tabs" role="tablist" data-workspace-tabs>
    <button type="button" class="wtab active" role="tab" data-tab-target="tab-rdv-list" aria-selected="true"><span>1 · Rendez-vous réservés</span><b class="wtab-count"><?= count($rdvs) ?></b></button>
    <button type="button" class="wtab" role="tab" data-tab-target="tab-praticiens" aria-selected="false"><span>2 · Praticiens</span><b class="wtab-count"><?= count($praticiens) ?></b></button>
  </div>

  <section id="tab-rdv-list" class="wtab-panel active" role="tabpanel">
    <div class="panel" style="margin-top:0">
      <div class="panel-heading" style="flex-wrap:wrap;gap:10px">
        <div class="search-box" style="flex:1;min-width:220px"><input type="search" data-table-search="#rdv-table" placeholder="Rechercher un patient, praticien ou motif…"></div>
        <form method="get" action="index.php" class="inline-role-form">
          <input type="hidden" name="page" value="admin-rendez-vous">
          <select name="statut">
            <option value="">Tous les statuts</option>
            <?php foreach (RendezVous::STATUTS as $st): ?>
              <option value="<?= e($st) ?>" <?= $statutFilter === $st ? 'selected' : '' ?>><?= e($st) ?></option>
            <?php endforeach; ?>
          </select>
          <button class="button button-outline button-small" type="submit">Filtrer</button>
        </form>
      </div>

      <div class="table-wrap"><table class="data-table" id="rdv-table">
        <thead><tr><th>Date & Heure</th><th>Patient</th><th>Praticien & Établissement</th><th>Motif</th><th>Statut & Actions</th></tr></thead>
        <tbody>
          <?php foreach ($rdvs as $r): ?>
            <tr data-search-row>
              <td>
                <strong><?= e(date('d/m/Y', strtotime($r['date_rendezvous']))) ?> · <?= e(substr((string)$r['heure_rendezvous'], 0, 5)) ?></strong>
                <?php if ($rdvDans24h($r)): ?><small><span class="badge-inline badge-warn">Rappel · moins de 24h</span></small><?php endif; ?>
              </td>
              <td><strong><?= e($r['patient_nom'] ?: ($r['compte_nom'] ?? 'Patient')) ?></strong><small><?= e($r['compte_email'] ?: ($r['patient_telephone'] ?? '')) ?></small></td>
              <td><strong>Dr <?= e($r['praticien_prenom'] . ' ' . $r['praticien_nom']) ?></strong><small><?= e($r['specialite']) ?><?= !empty($r['etablissement_nom']) ? ' · ' . e($r['etablissement_nom']) : '' ?></small></td>
              <td><?= e($r['motif']) ?></td>
              <td class="table-actions">
                <form method="post" action="index.php?page=admin-rdv-statut" class="inline-role-form">
                  <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
                  <input type="hidden" name="id" value="<?= (int)$r['id_rendezvous'] ?>">
                  <select name="statut" aria-label="Statut du rendez-vous #<?= (int)$r['id_rendezvous'] ?>">
                    <?php foreach (RendezVous::STATUTS as $st): ?><option value="<?= e($st) ?>" <?= $r['statut'] === $st ? 'selected' : '' ?>><?= e($st) ?></option><?php endforeach; ?>
                  </select>
                  <button class="button button-outline button-small" type="submit">OK</button>
                </form>
                <button type="button" class="button button-quiet button-small" data-open-modal="modal-edit-rdv-<?= (int)$r['id_rendezvous'] ?>">Modifier</button>
                <form method="post" action="index.php?page=admin-rdv-supprimer" data-confirm="Supprimer définitivement ce rendez-vous ?">
                  <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
                  <input type="hidden" name="id" value="<?= (int)$r['id_rendezvous'] ?>">
                  <button class="button button-danger button-small" type="submit">Supprimer</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table></div>
      <?php if (!$rdvs): ?><div class="empty-state"><h3>Aucun rendez-vous trouvé</h3><p>Ajoutez un rendez-vous ou modifiez votre filtre.</p></div><?php endif; ?>
    </div>

    <?php foreach ($rdvs as $r):
      $rHeure = substr((string)$r['heure_rendezvous'], 0, 5);
    ?>
      <div id="modal-edit-rdv-<?= (int)$r['id_rendezvous'] ?>" class="modal-backdrop" hidden>
        <div class="modal-card" role="dialog" aria-modal="true" aria-labelledby="title-edit-rdv-<?= (int)$r['id_rendezvous'] ?>">
          <div class="modal-head">
            <div><h3 id="title-edit-rdv-<?= (int)$r['id_rendezvous'] ?>">Modifier le rendez-vous #<?= (int)$r['id_rendezvous'] ?></h3><p class="muted"><?= e($r['patient_nom'] ?: ($r['compte_nom'] ?? 'Patient')) ?></p></div>
            <button type="button" class="modal-close" data-close-modal aria-label="Fermer">×</button>
          </div>
          <form method="post" action="index.php?page=admin-rdv-sauver" data-validate="rendez-vous-admin" class="compact-form">
            <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
            <input type="hidden" name="id" value="<?= (int)$r['id_rendezvous'] ?>">
            <div class="form-grid">
              <div class="field full">
                <label>Praticien</label>
                <select name="id_praticien">
                  <?php foreach ($praticiens as $p): ?><option value="<?= (int)$p['id_praticien'] ?>" <?= (int)$r['id_praticien'] === (int)$p['id_praticien'] ? 'selected' : '' ?>>Dr <?= e($p['prenom'] . ' ' . $p['nom']) ?> — <?= e($p['specialite']) ?></option><?php endforeach; ?>
                </select>
              </div>
              <div class="field"><label>Nom du patient</label><input name="patient_nom" value="<?= e($r['patient_nom'] ?: ($r['compte_nom'] ?? '')) ?>"></div>
              <div class="field"><label>Téléphone patient</label><input name="patient_telephone" value="<?= e($r['patient_telephone'] ?? '') ?>"></div>
              <div class="field">
                <label>Compte lié (facultatif)</label>
                <select name="utilisateur_id">
                  <option value="">— Patient externe —</option>
                  <?php foreach ($patients as $pt): ?><option value="<?= (int)$pt['id'] ?>" <?= (int)($r['utilisateur_id'] ?? 0) === (int)$pt['id'] ? 'selected' : '' ?>><?= e($pt['nom']) ?> (<?= e($pt['email']) ?>)</option><?php endforeach; ?>
                </select>
              </div>
              <div class="field">
                <label>Statut</label>
                <select name="statut">
                  <?php foreach (RendezVous::STATUTS as $st): ?><option value="<?= e($st) ?>" <?= $r['statut'] === $st ? 'selected' : '' ?>><?= e($st) ?></option><?php endforeach; ?>
                </select>
              </div>
              <div class="field"><label>Date</label><input name="date_rendezvous" type="date" value="<?= e(substr((string)$r['date_rendezvous'], 0, 10)) ?>"></div>
              <div class="field">
                <label>Horaire</label>
                <select name="heure_rendezvous">
                  <?php if (!in_array($rHeure, $horaires24h, true)): ?><option value="<?= e($rHeure) ?>" selected><?= e($rHeure) ?></option><?php endif; ?>
                  <?php foreach ($horaires24h as $hm): ?><option value="<?= e($hm) ?>" <?= $rHeure === $hm ? 'selected' : '' ?>><?= e($hm) ?></option><?php endforeach; ?>
                </select>
              </div>
              <div class="field full"><label>Motif</label><textarea name="motif" rows="2"><?= e($r['motif']) ?></textarea></div>
            </div>
            <div class="form-actions"><button type="submit" class="button button-primary">Enregistrer les modifications</button></div>
          </form>
        </div>
      </div>
    <?php endforeach; ?>
  </section>

  <section id="tab-praticiens" class="wtab-panel" role="tabpanel" hidden>
    <div class="panel" style="margin-top:0">
      <div class="panel-heading"><h2>Ajouter un praticien</h2></div>
      <form method="post" action="index.php?page=admin-praticien-sauver" data-validate="praticien" class="compact-form">
        <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
        <div class="form-grid">
          <div class="field"><label for="pr-nom">Nom</label><input id="pr-nom" name="nom" placeholder="Ex. Mansouri"></div>
          <div class="field"><label for="pr-prenom">Prénom</label><input id="pr-prenom" name="prenom" placeholder="Ex. Youssef"></div>
          <div class="field">
            <label for="pr-spec">Spécialité</label>
            <input id="pr-spec" name="specialite" list="specialites-suggestions" placeholder="Ex. Cardiologie">
            <datalist id="specialites-suggestions">
              <?php foreach (Praticien::SPECIALITES as $spOpt): ?><option value="<?= e($spOpt) ?>"><?php endforeach; ?>
            </datalist>
          </div>
          <div class="field">
            <label for="pr-etab">Établissement rattaché (Annuaire)</label>
            <select id="pr-etab" name="etablissement_id">
              <option value="">— Cabinet indépendant —</option>
              <?php foreach ($etabs as $et): ?><option value="<?= (int)$et['id'] ?>"><?= e($et['nom']) ?> (<?= e($et['ville']) ?>)</option><?php endforeach; ?>
            </select>
          </div>
          <div class="field"><label for="pr-tel">Téléphone</label><input id="pr-tel" name="telephone" placeholder="+216 71 000 000"></div>
          <div class="field"><label for="pr-mail">E-mail</label><input id="pr-mail" name="email" type="email" placeholder="dr@clinique.tn"></div>
          <div class="field full"><label for="pr-adr">Adresse (si cabinet indépendant)</label><input id="pr-adr" name="adresse" placeholder="Rue, avenue, ville…"></div>
          <div class="field full">
            <label>Jours de travail</label>
            <div style="display:flex;gap:12px;flex-wrap:wrap">
              <?php foreach ([1=>'Lun',2=>'Mar',3=>'Mer',4=>'Jeu',5=>'Ven',6=>'Sam',7=>'Dim'] as $jour=>$libelle): ?>
                <label style="display:flex;align-items:center;gap:5px"><input type="checkbox" name="jours_travail[]" value="<?= $jour ?>" checked> <?= $libelle ?></label>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
        <div class="form-actions"><button class="button button-primary" type="submit">+ Ajouter le praticien</button></div>
      </form>
    </div>

    <div class="panel">
      <div class="panel-heading">
        <h2>Praticiens enregistrés</h2>
        <div class="search-box"><input type="search" data-table-search="#praticiens-table" placeholder="Rechercher un praticien ou spécialité…"></div>
      </div>
      <div class="table-wrap"><table class="data-table" id="praticiens-table">
        <thead><tr><th>Praticien</th><th>Spécialité</th><th>Établissement / Adresse</th><th>Contact</th><th>RDV actifs</th><th>Actions</th></tr></thead>
        <tbody>
          <?php foreach ($praticiens as $p): ?>
            <tr data-search-row>
              <td><strong>Dr <?= e($p['prenom'] . ' ' . $p['nom']) ?></strong></td>
              <td><span class="pill"><?= e($p['specialite']) ?></span></td>
              <td><?= e($p['etablissement_nom'] ?: ($p['adresse'] ?: 'Cabinet indépendant')) ?></td>
              <td><?= e($p['telephone'] ?: '—') ?><small><?= e($p['email'] ?? '') ?></small></td>
              <td><strong><?= (int)($p['nb_rendezvous'] ?? 0) ?></strong></td>
              <td class="table-actions">
                <button type="button" class="button button-outline button-small" data-open-modal="modal-edit-praticien-<?= (int)$p['id_praticien'] ?>">Modifier</button>
                <form method="post" action="index.php?page=admin-praticien-supprimer" data-confirm="Supprimer ce praticien ?">
                  <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
                  <input type="hidden" name="id" value="<?= (int)$p['id_praticien'] ?>">
                  <button class="button button-danger button-small" type="submit">Supprimer</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table></div>
    </div>

    <?php foreach ($praticiens as $p): ?>
      <div id="modal-edit-praticien-<?= (int)$p['id_praticien'] ?>" class="modal-backdrop" hidden>
        <div class="modal-card" role="dialog" aria-modal="true" aria-labelledby="title-edit-prat-<?= (int)$p['id_praticien'] ?>">
          <div class="modal-head">
            <div><h3 id="title-edit-prat-<?= (int)$p['id_praticien'] ?>">Modifier le praticien</h3><p class="muted">Dr <?= e($p['prenom'] . ' ' . $p['nom']) ?></p></div>
            <button type="button" class="modal-close" data-close-modal aria-label="Fermer">×</button>
          </div>
          <form method="post" action="index.php?page=admin-praticien-sauver" data-validate="praticien" class="compact-form">
            <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
            <input type="hidden" name="id" value="<?= (int)$p['id_praticien'] ?>">
            <div class="form-grid">
              <div class="field"><label>Nom</label><input name="nom" value="<?= e($p['nom']) ?>"></div>
              <div class="field"><label>Prénom</label><input name="prenom" value="<?= e($p['prenom']) ?>"></div>
              <div class="field"><label>Spécialité</label><input name="specialite" value="<?= e($p['specialite']) ?>"></div>
              <div class="field">
                <label>Établissement rattaché</label>
                <select name="etablissement_id">
                  <option value="">— Cabinet indépendant —</option>
                  <?php foreach ($etabs as $et): ?><option value="<?= (int)$et['id'] ?>" <?= (int)($p['etablissement_id'] ?? 0) === (int)$et['id'] ? 'selected' : '' ?>><?= e($et['nom']) ?> (<?= e($et['ville']) ?>)</option><?php endforeach; ?>
                </select>
              </div>
              <div class="field"><label>Téléphone</label><input name="telephone" value="<?= e($p['telephone'] ?? '') ?>"></div>
              <div class="field"><label>E-mail</label><input name="email" type="email" value="<?= e($p['email'] ?? '') ?>"></div>
              <div class="field full"><label>Adresse</label><input name="adresse" value="<?= e($p['adresse'] ?? '') ?>"></div>
              <div class="field full">
                <label>Jours de travail</label>
                <div style="display:flex;gap:12px;flex-wrap:wrap">
                  <?php $joursSelectionnes = array_map('intval', explode(',', (string)($p['jours_travail'] ?? '1,2,3,4,5'))); ?>
                  <?php foreach ([1=>'Lun',2=>'Mar',3=>'Mer',4=>'Jeu',5=>'Ven',6=>'Sam',7=>'Dim'] as $jour=>$libelle): ?>
                    <label style="display:flex;align-items:center;gap:5px"><input type="checkbox" name="jours_travail[]" value="<?= $jour ?>" <?= in_array($jour, $joursSelectionnes, true) ? 'checked' : '' ?>> <?= $libelle ?></label>
                  <?php endforeach; ?>
                </div>
              </div>
            </div>
            <div class="form-actions"><button type="submit" class="button button-primary">Enregistrer les modifications</button></div>
          </form>
        </div>
      </div>
    <?php endforeach; ?>
  </section>

  <div id="modal-add-rdv" class="modal-backdrop" hidden>
    <div class="modal-card" role="dialog" aria-modal="true" aria-labelledby="title-add-rdv">
      <div class="modal-head">
        <div><h3 id="title-add-rdv">Ajouter un rendez-vous</h3><p class="muted">Enregistrez un rendez-vous sur place ou par téléphone (horaire 24h).</p></div>
        <button type="button" class="modal-close" data-close-modal aria-label="Fermer">×</button>
      </div>
      <form method="post" action="index.php?page=admin-rdv-sauver" data-validate="rendez-vous-admin" class="compact-form">
        <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
        <input type="hidden" name="id" value="0">
        <div class="form-grid">
          <div class="field full">
            <label>Praticien</label>
            <select name="id_praticien">
              <option value="">— Choisir un praticien —</option>
              <?php foreach ($praticiens as $p): ?><option value="<?= (int)$p['id_praticien'] ?>">Dr <?= e($p['prenom'] . ' ' . $p['nom']) ?> — <?= e($p['specialite']) ?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="field">
            <label>Compte patient (facultatif)</label>
            <select name="utilisateur_id">
              <option value="">— Patient externe —</option>
              <?php foreach ($patients as $pt): ?><option value="<?= (int)$pt['id'] ?>"><?= e($pt['nom']) ?> (<?= e($pt['email']) ?>)</option><?php endforeach; ?>
            </select>
          </div>
          <div class="field"><label>Nom du patient</label><input name="patient_nom" placeholder="Ex. Salma Ben Salem"></div>
          <div class="field"><label>Téléphone</label><input name="patient_telephone" placeholder="+216 98 000 000"></div>
          <div class="field">
            <label>Statut initial</label>
            <select name="statut">
              <?php foreach (RendezVous::STATUTS as $st): ?><option value="<?= e($st) ?>" <?= $st === 'Confirmé' ? 'selected' : '' ?>><?= e($st) ?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="field"><label>Date</label><input name="date_rendezvous" type="date" min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d', strtotime('+1 day')) ?>"></div>
          <div class="field">
            <label>Horaire</label>
            <select name="heure_rendezvous">
              <?php foreach ($horaires24h as $hm): ?><option value="<?= e($hm) ?>" <?= $hm === '09:00' ? 'selected' : '' ?>><?= e($hm) ?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="field full"><label>Motif de la consultation</label><textarea name="motif" rows="2" placeholder="Motif de la visite…"></textarea></div>
        </div>
        <div class="form-actions"><button type="submit" class="button button-primary">Enregistrer le rendez-vous</button></div>
      </form>
    </div>
  </div>
<?php endif; ?>
