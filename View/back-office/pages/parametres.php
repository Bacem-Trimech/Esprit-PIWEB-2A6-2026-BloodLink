<?php
  $nomOrg = (string)($_POST['nom_organisation'] ?? $settings['nom_organisation'] ?? 'BloodLink');
  $capDefaut = (int)($_POST['capacite_defaut'] ?? $settings['capacite_defaut'] ?? 3);
?>
<div class="form-panel">
  <span class="eyebrow">PARAMÈTRES RAPIDES</span>
  <h2>Configuration de mon centre de collecte</h2>
  <p class="muted">Réglez simplement les deux informations essentielles utilisées lorsque vous organisez une collecte.</p>
  <form method="post" action="index.php?page=parametres-sauver" data-validate="parametres">
    <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
    <div class="form-grid">
      <div class="field full">
        <label for="nom_organisation">1. Nom de votre centre ou établissement</label>
        <input id="nom_organisation" name="nom_organisation" value="<?= e($nomOrg) ?>" placeholder="Ex. Centre National de Transfusion Sanguine — Tunis">
        <small class="field-hint">Ce nom est affiché aux donneurs sur la page publique de chacune de vos collectes.</small>
      </div>
      <div class="field full">
        <label for="capacite_defaut">2. Nombre de places par défaut pour chaque nouveau créneau horaire</label>
        <input id="capacite_defaut" name="capacite_defaut" type="number" min="1" max="100" value="<?= $capDefaut ?>">
        <small class="field-hint">Quand vous ajoutez un créneau (ex. 09:00–10:00), ce nombre de places est pré-rempli automatiquement.</small>
      </div>
    </div>
    <div class="form-actions">
      <button class="button button-primary">Enregistrer</button>
    </div>
  </form>
</div>

