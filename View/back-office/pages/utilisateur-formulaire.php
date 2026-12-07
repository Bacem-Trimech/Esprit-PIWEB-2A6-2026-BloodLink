<div class="form-panel">
  <h2>Nouveau compte donneur</h2>
  <p class="muted">Créez un compte donneur. Pour un responsable de collecte, utilisez « Inviter un responsable ».</p>
  <form method="post" action="index.php?page=utilisateur-sauver" data-validate="user">
    <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
    <input type="hidden" name="id" value="0">
    <input type="hidden" name="role" value="DONNEUR">
    <div class="form-grid">
      <div class="field"><label for="nom">Nom complet du donneur</label><input id="nom" name="nom" value="<?= e($_POST['nom'] ?? '') ?>"></div>
      <div class="field"><label for="email">Adresse e-mail</label><input id="email" name="email" type="email" value="<?= e($_POST['email'] ?? '') ?>"></div>
      <div class="field full"><label for="mot_de_passe">Mot de passe initial (12 caractères minimum)</label><input id="mot_de_passe" name="mot_de_passe" type="password"></div>
      <div class="field full"><label class="checkbox-line"><input type="checkbox" name="actif" value="1" checked> Activer immédiatement le compte</label></div>
    </div>
    <div class="form-actions"><a class="button button-quiet" href="index.php?page=utilisateurs">Annuler</a><button class="button button-primary">Créer le compte donneur</button></div>
  </form>
</div>

