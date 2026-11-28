<?php
$modalId = 'rapport-' . ($rapportEdition?->getId() ?? 'nouveau');
?>
<div class="modal-backdrop" id="<?= e($modalId) ?>" hidden>
  <div class="modal-card modal-card-lg" role="dialog" aria-modal="true" aria-labelledby="<?= e($modalId) ?>-titre">
    <div class="modal-header">
      <h3 id="<?= e($modalId) ?>-titre"><?= e($rapportEdition ? 'Modifier le compte rendu' : 'Publier un compte rendu') ?></h3>
      <button class="modal-close" type="button" data-close-modal aria-label="Fermer">×</button>
    </div>
    <form method="post" action="index.php?page=enregistrer-rapport" data-validate="compte-rendu" novalidate>
      <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
      <input type="hidden" name="id" value="<?= e((string)($rapportEdition?->getId() ?? '')) ?>">
      <div class="form-grid">
        <div class="field full">
          <label for="<?= e($modalId) ?>-demande">Demande associée</label>
          <select id="<?= e($modalId) ?>-demande" name="demande_id" aria-describedby="<?= e($modalId) ?>-demande-aide">
            <option value="">Sans demande associée</option>
            <?php foreach ($demandes as $demande): ?>
              <option value="<?= e((string)$demande->getId()) ?>" <?= $demande->getId() === ($rapportEdition?->getDemandeId()) ? 'selected' : '' ?>>
                <?= e('N° ' . $demande->getId() . ' · ' . $demande->getNomPatient() . ' · ' . $demande->getAnalyse() . ' · ' . date('d/m/Y', strtotime($demande->getDateSouhaitee()))) ?>
              </option>
            <?php endforeach; ?>
          </select>
          <small class="field-hint" id="<?= e($modalId) ?>-demande-aide">L’analyse et le patient sont repris de la demande associée. Son statut passe à « Terminée ».</small>
        </div>
        <div class="field">
          <label for="<?= e($modalId) ?>-analyse">Analyse (sans demande)</label>
          <select id="<?= e($modalId) ?>-analyse" name="id_analyse">
            <option value="">Choisir une analyse</option>
            <?php foreach ($analyses as $analyse): ?>
              <option value="<?= e((string)$analyse->getId()) ?>" <?= $analyse->getId() === ($rapportEdition?->getAnalyseId()) ? 'selected' : '' ?>><?= e($analyse->getNom()) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field">
          <label for="<?= e($modalId) ?>-patient">Compte patient (sans demande)</label>
          <select id="<?= e($modalId) ?>-patient" name="utilisateur_id">
            <option value="">Sans compte patient</option>
            <?php foreach ($viewData['patients'] as $patient): ?>
              <option value="<?= e((string)$patient['id']) ?>" <?= (int)$patient['id'] === ($rapportEdition?->getUtilisateurId()) ? 'selected' : '' ?>>
                <?= e($patient['nom'] . ' · ' . $patient['email']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field full">
          <label for="<?= e($modalId) ?>-nom">Nom du patient (sans compte et sans demande)</label>
          <input id="<?= e($modalId) ?>-nom" name="nom_patient" maxlength="120" value="<?= e($rapportEdition?->getNomPatient() ?? '') ?>" aria-describedby="<?= e($modalId) ?>-nom-aide">
          <small class="field-hint" id="<?= e($modalId) ?>-nom-aide">Un compte rendu doit être rattaché à un compte patient pour apparaître dans son espace.</small>
        </div>
        <label class="field">Date de prélèvement
          <input name="date_prelevement" type="date" max="<?= e(date('Y-m-d')) ?>" value="<?= e($rapportEdition?->getDatePrelevement() ?? date('Y-m-d')) ?>">
        </label>
        <div class="field">
          <label for="<?= e($modalId) ?>-interpretation">Interprétation</label>
          <select id="<?= e($modalId) ?>-interpretation" name="interpretation">
            <?php foreach (CompteRenduAnalyse::INTERPRETATIONS as $libelle): ?>
              <option value="<?= e($libelle) ?>" <?= $libelle === ($rapportEdition?->getInterpretation() ?? 'Normal') ? 'selected' : '' ?>><?= e($libelle) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field full">
          <label for="<?= e($modalId) ?>-resultat">Résultat</label>
          <textarea id="<?= e($modalId) ?>-resultat" name="resultat" rows="4"><?= e($rapportEdition?->getResultat() ?? '') ?></textarea>
        </div>
        <div class="field full">
          <label for="<?= e($modalId) ?>-commentaire">Commentaire (facultatif)</label>
          <textarea id="<?= e($modalId) ?>-commentaire" name="commentaire" maxlength="255" rows="2"><?= e($rapportEdition?->getCommentaire() ?? '') ?></textarea>
        </div>
      </div>
      <div class="modal-footer">
        <button class="button button-quiet" type="button" data-close-modal>Annuler</button>
        <button class="button button-primary" type="submit"><?= e($rapportEdition ? 'Enregistrer' : 'Publier') ?></button>
      </div>
    </form>
  </div>
</div>
