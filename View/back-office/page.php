<?php require __DIR__ . '/../feedback.php'; ?>

<?php if ($page === 'admin-laboratoires'): ?>
  <?php require __DIR__ . '/laboratoire.php'; ?>

<?php elseif ($page === 'tableau-bord'):
    $stats = $viewData['stats'];
    $totaux = $viewData['statuts'];
    $max = max([1, ...array_values($totaux)]);
?>
  <div class="page-intro">
    <div><h1>Tableau de bord</h1><p>Suivi de l’activité du laboratoire et des accès.</p></div>
    <a class="button button-primary" href="index.php?page=inviter-responsable">Accès & Invitations Staff</a>
  </div>
  <section class="kpi-banner" aria-label="Indicateurs du laboratoire">
    <?php foreach ([
        ['Analyses au catalogue', 'analyses', ''],
        ['Demandes en attente', 'en_attente', 'kpi-sos'],
        ['Prélèvements effectués', 'prelevements', 'kpi-drives'],
        ['Comptes rendus publiés', 'rapports', 'kpi-donors'],
    ] as [$label, $key, $style]): ?>
      <article class="kpi-card <?= e($style) ?>">
        <div class="kpi-head"><span><?= e($label) ?></span></div>
        <strong class="kpi-number"><?= e((string)$stats[$key]) ?></strong>
      </article>
    <?php endforeach; ?>
  </section>
  <div class="analytics-grid" style="margin-top:18px">
    <section class="panel chart-panel">
      <div class="panel-heading"><h2>Demandes par statut</h2></div>
      <div class="lab-status-chart">
        <?php foreach (DemandeAnalyse::STATUTS as $statut => [$label, $color]):
            $total = (int)($totaux[$statut] ?? 0);
        ?>
          <div class="lab-chart-row">
            <span><?= e($label) ?></span>
            <div class="blood-bar-track" aria-hidden="true">
              <div class="blood-bar-fill" style="width:<?= e((string)(100 * $total / $max)) ?>%"></div>
            </div>
            <strong><?= e((string)$total) ?></strong>
          </div>
        <?php endforeach; ?>
      </div>
    </section>
    <section class="panel chart-panel">
      <div class="panel-heading"><h2>Comptes par rôle</h2></div>
      <div class="table-wrap">
        <table class="data-table lab-role-table">
          <thead><tr><th scope="col">Rôle</th><th scope="col">Actifs</th><th scope="col">Invités</th><th scope="col">Total</th></tr></thead>
          <tbody>
            <?php foreach (Utilisateur::ROLES as $role => $label):
                $counts = $viewData['roles'][$role] ?? ['actifs' => 0, 'invites' => 0, 'total' => 0];
            ?>
              <tr><th scope="row"><?= e($label) ?></th><td><?= e((string)$counts['actifs']) ?></td><td><?= e((string)$counts['invites']) ?></td><td><?= e((string)$counts['total']) ?></td></tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>
  </div>

<?php elseif ($page === 'inviter-responsable'): ?>
  <div class="page-intro">
    <div><h1>Accès & Invitations Staff</h1><p>Créez un lien individuel d’activation valable 48 heures.</p></div>
  </div>
  <?php if ($viewData['lien']): ?>
    <section class="panel">
      <h2>Lien d’activation</h2>
      <p>Copiez l’adresse du lien et transmettez-la à la personne invitée.</p>
      <a class="text-link lab-invite-link" href="<?= e($viewData['lien']) ?>" referrerpolicy="no-referrer"><?= e($viewData['lien']) ?></a>
    </section>
  <?php endif; ?>
  <section class="panel">
    <div class="panel-heading"><h2>Inviter un membre du personnel</h2></div>
    <form method="post" action="index.php?page=inviter-responsable" data-validate="invitation-responsable" class="inline-fields" novalidate>
      <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
      <div class="field">
        <label for="inviter-nom">Nom complet</label>
        <input id="inviter-nom" name="nom" maxlength="100" autocomplete="off">
      </div>
      <div class="field">
        <label for="inviter-email">Adresse e-mail</label>
        <input id="inviter-email" type="email" name="email" maxlength="190" autocomplete="off">
      </div>
      <div class="field">
        <label for="inviter-role">Rôle</label>
        <select id="inviter-role" name="role">
          <option value="">Choisir un rôle</option>
          <?php foreach (Utilisateur::ROLES_STAFF as $role): ?>
            <option value="<?= e($role) ?>"><?= e(Utilisateur::labelForRole($role)) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <button class="button button-primary" type="submit">Créer l’invitation</button>
    </form>
  </section>
  <section class="panel">
    <div class="panel-heading"><h2>Invitations du personnel</h2></div>
    <?php if (!$viewData['invitations']): ?>
      <p class="muted">Aucune invitation en attente.</p>
    <?php else: ?>
      <div class="table-wrap">
        <table class="data-table">
          <thead><tr><th scope="col">Personne</th><th scope="col">Rôle</th><th scope="col">Expiration</th><th scope="col">État</th><th scope="col">Action</th></tr></thead>
          <tbody>
            <?php foreach ($viewData['invitations'] as $invite): ?>
              <tr>
                <td><strong><?= e($invite['nom']) ?></strong><?= e($invite['email']) ?></td>
                <td><?= e(Utilisateur::labelForRole($invite['role'])) ?></td>
                <td><?= e($invite['invitation_expire'] ? date('d/m/Y à H:i', strtotime($invite['invitation_expire'])) : '—') ?></td>
                <td><span class="badge-inline badge-<?= e($invite['valide'] ? 'warn' : 'neutral') ?>"><?= e($invite['valide'] ? 'En attente' : 'Expirée') ?></span></td>
                <td>
                  <form method="post" action="index.php?page=revoquer-invitation" data-confirm="Révoquer cette invitation ?">
                    <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
                    <input type="hidden" name="id" value="<?= e((string)$invite['id']) ?>">
                    <button class="button button-outline button-small" type="submit">Révoquer</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>
<?php endif; ?>
