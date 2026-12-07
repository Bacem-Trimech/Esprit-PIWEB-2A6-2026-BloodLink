<?php
  $pendingInvites = $moduleData['invitations'] ?? [];
  $staffRoles = ['RESPONSABLE','RESPONSABLE_ANNUAIRE','RESPONSABLE_RDV','RESPONSABLE_PHARMACIE','RESPONSABLE_LABO'];
?>
<div class="panel">
  <h2>Créer l’accès d’un responsable de module</h2>
  <p>Générez un lien personnel d’activation pour un nouveau responsable. Il choisira lui-même son mot de passe (valable 30 jours, usage unique).</p>
  <?php if (!empty($_SESSION['invitation_lien'])): ?>
    <div class="notice notice-success">
      <p>Compte n° <?= (int)$_SESSION['invitation_id'] ?> · <a href="<?= e($_SESSION['invitation_lien']) ?>"><?= e($_SESSION['invitation_lien']) ?></a></p>
      <div class="invitation-qr" data-link="<?= e($_SESSION['invitation_lien']) ?>"></div>
    </div>
  <?php unset($_SESSION['invitation_lien'],$_SESSION['invitation_id']); endif; ?>
  <form method="post" action="index.php?page=inviter-responsable" data-validate="invitation-responsable" class="inline-fields">
    <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
    <div class="field"><label for="nom">Nom complet</label><input id="nom" name="nom" placeholder="Ex. Dr. Salma Mansouri"></div>
    <div class="field"><label for="email">Adresse e-mail professionnelle</label><input id="email" name="email" type="email" placeholder="responsable@bloodlink.test"></div>
    <div class="field">
      <label for="inv-role">Rôle attribué</label>
      <select id="inv-role" name="role">
        <?php foreach ($staffRoles as $sr): ?>
          <option value="<?= e($sr) ?>"><?= e(Utilisateur::labelForRole($sr)) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <button class="button button-primary">Générer le lien d’activation</button>
  </form>
</div>
<div class="panel">
  <div class="panel-heading"><h2>Invitations en attente</h2><span class="pill"><?= count($pendingInvites) ?></span></div>
  <?php if ($pendingInvites): ?>
    <div class="table-wrap"><table class="data-table">
      <thead><tr><th>Personne</th><th>Rôle</th><th>Expiration</th><th>État</th><th>Action</th></tr></thead>
      <tbody>
        <?php foreach ($pendingInvites as $inv): ?>
          <tr>
            <td><strong><?= e($inv['nom']) ?></strong><small><?= e($inv['email']) ?></small></td>
            <td><span class="pill"><?= e(Utilisateur::labelForRole((string)$inv['role'])) ?></span></td>
            <td><?= $inv['invitation_expire'] ? e(date('d/m/Y H:i', strtotime((string)$inv['invitation_expire']))) : '—' ?></td>
            <td><span class="badge-inline <?= (int)$inv['valide'] ? 'badge-warn' : 'badge-neutral' ?>"><?= (int)$inv['valide'] ? 'En attente' : 'Expirée' ?></span></td>
            <td>
              <form method="post" action="index.php?page=invitation-revoquer" data-confirm="Révoquer cette invitation ?">
                <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
                <input type="hidden" name="id" value="<?= (int)$inv['id'] ?>">
                <button class="button button-danger button-small">Révoquer</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table></div>
  <?php else: ?>
    <p class="muted">Aucune invitation en attente.</p>
  <?php endif; ?>
</div>

