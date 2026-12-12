<?php
$isStaffProfile = ($current && in_array($current['role'] ?? '', Utilisateur::ROLES_STAFF, true));
?>
<div class="<?= $isStaffProfile ? 'staff-profile-wrap' : 'page-wrap' ?>">
<?php if (!$isStaffProfile): ?>
  <?php foreach ($errors as $err): ?><p class="notice"><?= e($err) ?></p><?php endforeach; ?>
  <?php if ($message): ?><p class="notice"><?= e($message) ?></p><?php endif; ?>
<?php endif; ?>

<div class="form-panel sos-form-panel">
  <div class="sos-form-header">
    <h1>Publier une alerte SOS sang</h1>
    <p>Aucun compte n’est requis. Votre appel et le numéro de contact seront visibles publiquement pendant <strong>2 heures</strong>, avec affichage automatique des groupes sanguins compatibles.</p>
  </div>
  <form method="post" action="index.php?page=sos-creer" data-validate="sos">
    <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
    <div class="form-grid">
      <div class="field full">
        <label for="sos-etab">Établissement de santé (Annuaire médical)</label>
        <div style="display:flex;gap:.55rem;flex-wrap:wrap;align-items:center;">
          <select id="sos-etab" name="etablissement_id" data-sos-etab-select style="flex:1;min-width:220px;">
            <option value="">— Sélectionner un hôpital / clinique dans l’Annuaire —</option>
            <?php foreach (($sosEtablissements ?? []) as $etOpt): ?>
              <option value="<?= (int)$etOpt['id'] ?>" data-nom="<?= e($etOpt['nom']) ?>" data-ville="<?= e($etOpt['ville']) ?>" <?= ((string)($_POST['etablissement_id'] ?? '')) === (string)$etOpt['id'] ? 'selected' : '' ?>><?= e($etOpt['nom'] . ' — ' . $etOpt['ville']) ?></option>
            <?php endforeach; ?>
            <option value="autre" <?= (($_POST['etablissement_id'] ?? '') === 'autre' || (!empty($_POST['lieu']) && empty($_POST['etablissement_id']))) ? 'selected' : '' ?>>Autre établissement (saisir manuellement)</option>
          </select>
          <button type="button" class="button button-outline button-small" data-sos-custom-btn>Autre établissement (saisir manuellement)</button>
        </div>
      </div>
      <div class="field" data-sos-custom-wrap hidden>
        <label for="lieu">Nom de l’établissement / service (saisie manuelle)</label>
        <input id="lieu" name="lieu" placeholder="Ex. Clinique Les Jasmins — Urgences" value="<?= e($_POST['lieu']??'') ?>">
      </div>
      <div class="field" data-sos-custom-wrap hidden>
        <label for="ville">Ville</label>
        <input id="ville" name="ville" placeholder="Ex. Tunis" value="<?= e($_POST['ville']??'') ?>">
      </div>
      <div class="field full" data-pin-picker data-ville-target="#ville" data-addr-target="#lieu">
        <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
          <button type="button" class="button button-outline button-small" data-pp-toggle>
            <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
            <span>Placer le lieu sur la carte (auto-remplir)</span>
          </button>
          <small class="muted" data-pp-status>Cliquez sur la carte pour remplir automatiquement le lieu et la ville.</small>
        </div>
        <div data-pp-map class="pin-picker-map" hidden></div>
      </div>
      <div class="field">
        <label for="groupe_receveur">Groupe sanguin recherché (Receveur)</label>
        <select id="groupe_receveur" name="groupe_receveur">
          <option value="">— Choisir le groupe du patient —</option>
          <?php foreach(SosController::GROUPES as $g): ?>
            <option value="<?= e($g) ?>" <?= ($_POST['groupe_receveur']??'')===$g?'selected':'' ?>>Groupe <?= e($g) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label for="telephone">Téléphone de contact direct</label>
        <input id="telephone" name="telephone" placeholder="Ex. +216 98 000 000" value="<?= e($_POST['telephone']??'') ?>">
      </div>
      <div class="field full">
        <label for="message">Précisions utiles (horaires d’accueil, aile/bâtiment — sans identité médicale confidentielle)</label>
        <textarea id="message" name="message" placeholder="Ex. Présentez-vous au centre de transfusion du bloc B avant 16h."><?= e($_POST['message']??'') ?></textarea>
      </div>
      <?php $sosCap = SecuriteCentreController::genererCaptcha('sos'); ?>
      <div class="field full">
        <label for="captcha_answer">Vérification anti-robot : combien font <strong><?= e($sosCap['question']) ?></strong></label>
        <input id="captcha_answer" name="captcha_answer" inputmode="numeric" required placeholder="Votre réponse">
      </div>
    </div>
    <div class="consent-card">
      <label class="checkbox-line">
        <input type="checkbox" name="consentement" value="1">
        <span>J’accepte la publication publique de ce numéro de téléphone pendant <strong>deux heures</strong> pour cette urgence.</span>
      </label>
    </div>
    <div class="form-actions">
      <a class="button button-quiet" href="index.php?page=sos">Annuler</a>
      <button class="button button-primary">Publier l’alerte pendant deux heures</button>
    </div>
  </form>
</div>
</div>
