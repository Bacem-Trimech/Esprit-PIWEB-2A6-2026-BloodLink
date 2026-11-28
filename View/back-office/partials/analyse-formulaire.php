<?php
$modalId = 'analyse-' . ($analyseEdition?->getId() ?? 'nouvelle');
?>
<div class="modal-backdrop" id="<?= e($modalId) ?>" hidden>
  <div class="modal-card" role="dialog" aria-modal="true" aria-labelledby="<?= e($modalId) ?>-titre">
    <div class="modal-header">
      <h3 id="<?= e($modalId) ?>-titre"><?= e($analyseEdition ? 'Modifier l’analyse' : 'Ajouter une analyse') ?></h3>
      <button class="modal-close" type="button" data-close-modal aria-label="Fermer">×</button>
    </div>
    <form method="post" action="index.php?page=enregistrer-analyse" data-validate="analyse-medicale" novalidate>
      <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
      <input type="hidden" name="id" value="<?= e((string)($analyseEdition?->getId() ?? '')) ?>">
      <div class="form-grid">
        <label class="field full">Nom de l’analyse
          <input name="nom" maxlength="120" value="<?= e($analyseEdition?->getNom() ?? '') ?>">
        </label>
        <div class="field full">
          <label for="<?= e($modalId) ?>-description">Description</label>
          <textarea id="<?= e($modalId) ?>-description" name="description" maxlength="255" rows="2"><?= e($analyseEdition?->getDescription() ?? '') ?></textarea>
        </div>
        <label class="field">Type d’échantillon
          <input name="type_echantillon" maxlength="40" value="<?= e($analyseEdition?->getTypeEchantillon() ?? '') ?>">
        </label>
        <label class="field">Prix (DT)
          <input name="prix" inputmode="decimal" value="<?= e($analyseEdition?->getPrix() ?? '') ?>">
        </label>
        <label class="field">Délai (heures)
          <input name="delai_heures" inputmode="numeric" value="<?= e((string)($analyseEdition?->getDelaiHeures() ?? '')) ?>">
        </label>
        <div class="field">
          <label for="<?= e($modalId) ?>-laboratoire">Laboratoire</label>
          <select id="<?= e($modalId) ?>-laboratoire" name="etablissement_id">
            <option value="">Sans laboratoire associé</option>
            <?php foreach ($viewData['laboratoires'] as $laboratoire): ?>
              <option value="<?= e((string)$laboratoire['id']) ?>" <?= (int)$laboratoire['id'] === ($analyseEdition?->getEtablissementId()) ? 'selected' : '' ?>>
                <?= e($laboratoire['nom'] . ' · ' . $laboratoire['ville']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <label class="checkbox-line"><input type="checkbox" name="a_jeun" value="1" <?= ($analyseEdition?->isAJeun() ?? false) ? 'checked' : '' ?>> À jeun</label>
      </div>
      <div class="modal-footer">
        <button class="button button-quiet" type="button" data-close-modal>Annuler</button>
        <button class="button button-primary" type="submit">Enregistrer</button>
      </div>
    </form>
  </div>
</div>
