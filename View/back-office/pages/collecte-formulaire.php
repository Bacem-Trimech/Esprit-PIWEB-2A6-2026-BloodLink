<?php $c=$detail ?: [];
  $isNew = empty($c['id']);
  $defaultDebut = date('Y-m-d\T09:00');
  $defaultFin = date('Y-m-d\T14:00');
  $minDateTime = $isNew ? date('Y-m-d\T00:00') : '2020-01-01T00:00';
  $maxDateTime = date('Y-m-d\T23:59', strtotime('+2 years'));
  $currentImg = (string)($c['image_url'] ?? 'View/assets/img/collecte-centre.svg');
  $isCustomImg = !array_key_exists($currentImg, CollecteSang::IMAGES_PREDEFINIES);
  $currentGalerie = !empty($c['galerie']) && is_array($c['galerie'])
      ? array_slice($c['galerie'], 0, CollecteSang::MAX_GALERIE_IMAGES)
      : [$currentImg, 'View/assets/img/collecte-mobile.svg', 'View/assets/img/collecte-campus.svg'];
?>
<div class="form-panel collecte-form-panel">
  <span class="eyebrow">ORGANISATION DE COLLECTE</span>
  <h2><?= !empty($c['id']) ? 'Modifier la collecte, ses photos et ses horaires' : 'Créer une nouvelle collecte de sang' ?></h2>
  <form method="post" action="index.php?page=collecte-sauver" enctype="multipart/form-data" data-validate="collecte">
    <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
    <input type="hidden" name="id" value="<?= (int)($c['id'] ?? 0) ?>">
    <div class="form-grid">
      <div class="field full"><label for="titre">Titre de la collecte</label><input id="titre" name="titre" placeholder="Ex. Journée Don de Sang — Campus Esprit" value="<?= e($_POST['titre'] ?? $c['titre'] ?? '') ?>"></div>
      <div class="field"><label for="ville">Ville</label><input id="ville" name="ville" placeholder="Ex. Tunis" value="<?= e($_POST['ville'] ?? $c['ville'] ?? '') ?>"></div>
      <div class="field"><label for="adresse">Adresse précise</label><input id="adresse" name="adresse" placeholder="Ex. Centre de don, Avenue Habib Bourguiba" value="<?= e($_POST['adresse'] ?? $c['adresse'] ?? '') ?>"></div>
      <div class="field full" data-pin-picker data-ville-target="#ville" data-addr-target="#adresse">
        <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
          <button type="button" class="button button-outline button-small" data-pp-toggle>📍 Placer la collecte sur la carte (auto-remplir)</button>
          <small class="muted" data-pp-status>Cliquez sur la carte pour remplir automatiquement la ville et l’adresse.</small>
        </div>
        <div data-pp-map class="pin-picker-map" hidden></div>
      </div>
      <div class="field"><label for="debut">Date et heure de début</label><input id="debut" name="debut" type="datetime-local" min="<?= e($minDateTime) ?>" max="<?= e($maxDateTime) ?>" value="<?= e($_POST['debut'] ?? (isset($c['debut']) ? date('Y-m-d\TH:i',strtotime($c['debut'])) : $defaultDebut)) ?>"></div>
      <div class="field"><label for="fin">Date et heure de fin (peut s’étendre sur plusieurs jours)</label><input id="fin" name="fin" type="datetime-local" min="<?= e($minDateTime) ?>" max="<?= e($maxDateTime) ?>" value="<?= e($_POST['fin'] ?? (isset($c['fin']) ? date('Y-m-d\TH:i',strtotime($c['fin'])) : $defaultFin)) ?>"></div>
      <div class="field full"><label for="statut">Statut de publication</label><select id="statut" name="statut"><?php foreach (['BROUILLON'=>'Brouillon (non visible au public)','PUBLIEE'=>'Publiée (ouverte aux donneurs — en cours ou future)','CLOTUREE'=>'Clôturée'] as $s=>$lib): ?><option value="<?= $s ?>" <?= ($_POST['statut'] ?? $c['statut'] ?? 'PUBLIEE')===$s ? 'selected' : '' ?>><?= e($lib) ?></option><?php endforeach; ?></select></div>

      <!-- Aperçus à gauche (1 image pour la carte + jusqu'à 4 images pour la page détail) & Contrôles à droite -->
      <div class="field full cover-upload-box">
        <div class="cover-previews-left">
          <div class="preview-block">
            <span class="preview-block-title">1 · APERÇU CARTE « COLLECTES À VENIR » (1 PHOTO)</span>
            <div class="cover-preview-frame">
              <img id="collecte-cover-preview" src="<?= e($currentImg) ?>" alt="Aperçu de la carte">
              <span>Carte liste des collectes</span>
            </div>
          </div>
          <div class="preview-block">
            <span class="preview-block-title">2 · APERÇU GALERIE PAGE DÉTAIL (MAX <?= CollecteSang::MAX_GALERIE_IMAGES ?> PHOTOS À GAUCHE)</span>
            <div id="collecte-gallery-preview" class="gallery-thumbs-preview">
              <?php foreach ($currentGalerie as $idx => $gPath): ?>
                <div class="gallery-thumb-item">
                  <img src="<?= e($gPath) ?>" alt="Photo détail <?= $idx + 1 ?>">
                  <small>Photo <?= $idx + 1 ?></small>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        </div>

        <div class="cover-upload-controls">
          <span class="eyebrow">GESTION DES PHOTOS DE LA COLLECTE</span>
          <div class="upload-group">
            <label for="image_fichier">1. Photo principale de la carte « Collectes à venir » (1 image)</label>
            <input id="image_fichier" name="image_fichier" type="file" accept="image/jpeg,image/png,image/webp,image/gif" data-cover-file="#collecte-cover-preview">
            <label for="image_choix">Ou choisir un thème visuel intégré</label>
            <select id="image_choix" name="image_choix" data-cover-preset="#collecte-cover-preview">
              <?php if ($isCustomImg): ?>
                <option value="CONSERVER" data-src="<?= e($currentImg) ?>" selected>Photo personnalisée actuelle</option>
              <?php endif; ?>
              <?php foreach (CollecteSang::IMAGES_PREDEFINIES as $imgPath => $imgLabel): ?>
                <option value="<?= e($imgPath) ?>" data-src="<?= e($imgPath) ?>" <?= $currentImg === $imgPath ? 'selected' : '' ?>><?= e($imgLabel) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="upload-group">
            <label for="galerie_fichiers">2. Photos de la page détail de la collecte (jusqu’à <?= CollecteSang::MAX_GALERIE_IMAGES ?> images max)</label>
            <input id="galerie_fichiers" name="galerie_fichiers[]" type="file" multiple accept="image/jpeg,image/png,image/webp,image/gif" data-gallery-files="#collecte-gallery-preview" data-max-files="<?= CollecteSang::MAX_GALERIE_IMAGES ?>">
            <small class="field-hint">Sélectionnez de 1 à <?= CollecteSang::MAX_GALERIE_IMAGES ?> photos : elles s’afficheront dans la galerie interactive située à gauche sur la page détail de la collecte.</small>
          </div>
        </div>
      </div>
    </div>
    <div class="form-actions"><a class="button button-quiet" href="index.php?page=gestion-collectes">Annuler</a><button class="button button-primary">Enregistrer la collecte</button></div>
  </form>
</div>
