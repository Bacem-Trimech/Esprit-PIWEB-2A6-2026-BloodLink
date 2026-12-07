<div class="toolbar-row">
  <div class="search-box">
    <input type="search" data-table-search="#users-table" placeholder="Rechercher un utilisateur par nom, e-mail ou rôle…">
  </div>
  <div class="toolbar-actions">
    <a class="button button-primary" href="index.php?page=inviter-responsable">✉ Inviter un responsable</a>
    <a class="button button-outline" href="index.php?page=utilisateur-formulaire">+ Ajouter un donneur</a>
  </div>
</div>
<div class="table-wrap">
  <table class="data-table" id="users-table">
    <thead><tr><th>Utilisateur</th><th>Adresse e-mail</th><th>Rôle actuel</th><th>État</th><th>Attribution du rôle & Statut</th></tr></thead>
    <tbody>
      <?php foreach ($items as $u): ?>
      <tr data-search-row>
        <td><strong>#<?= (int)$u['id'] ?> · <?= e($u['nom']) ?></strong></td>
        <td><?= e($u['email']) ?></td>
        <td><span class="role-badge role-badge-<?= e(mb_strtolower((string)$u['role'])) ?>"><?= e($u['role']) ?></span></td>
        <td><?= $u['actif'] ? '<span class="badge-inline badge-ok">Actif</span>' : '<span class="badge-inline badge-warn">Désactivé</span>' ?></td>
        <td class="table-actions">
          <?php if ((int)$u['id'] !== (int)$current['id']): ?>
            <form method="post" action="index.php?page=utilisateur-sauver" class="inline-role-form">
              <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
              <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
              <select name="role" aria-label="Rôle de <?= e($u['nom']) ?>">
                <?php foreach (['DONNEUR','RESPONSABLE','RESPONSABLE_RDV','RESPONSABLE_ANNUAIRE','RESPONSABLE_PHARMACIE','RESPONSABLE_LABO','ADMIN'] as $r): ?>
                  <option value="<?= $r ?>" <?= $u['role']===$r ? 'selected' : '' ?>><?= $r ?></option>
                <?php endforeach; ?>
              </select>
              <button class="button button-outline button-small">Changer rôle</button>
            </form>
            <form method="post" action="index.php?page=utilisateur-supprimer" data-confirm="<?= $u['actif'] ? 'Désactiver ce compte ?' : 'Réactiver ce compte ?' ?>">
              <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
              <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
              <button class="button <?= $u['actif'] ? 'button-danger' : 'button-quiet' ?> button-small"><?= $u['actif'] ? 'Désactiver' : 'Réactiver' ?></button>
            </form>
          <?php else: ?>
            <span class="muted">Votre compte administrateur</span>
          <?php endif; ?>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

