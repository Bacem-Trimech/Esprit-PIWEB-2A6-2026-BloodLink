<?php $etablissementsSos = $moduleData['etablissements'] ?? []; ?>
<div class="table-wrap">
  <table class="data-table">
    <thead>
      <tr>
        <th>Lieu</th>
        <th>Ville</th>
        <th>Groupe</th>
        <th>Contact</th>
        <th>Expiration</th>
        <th>Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($items as $a): ?>
        <tr>
          <td>
            <strong><?= e($a['lieu']) ?></strong>
            <?php if (!empty($a['message'])): ?><small><?= e($a['message']) ?></small><?php endif; ?>
          </td>
          <td><?= e($a['ville']) ?></td>
          <td><span class="blood-chip"><strong><?= e($a['groupe_receveur']) ?></strong></span></td>
          <td><?= e($a['telephone']) ?></td>
          <td><?= e(date('d/m/Y H:i', strtotime($a['expire_le']))) ?></td>
          <td class="table-actions">
            <button type="button" class="button button-outline button-small" data-open-modal="modal-sos-edit-<?= (int)$a['id'] ?>">Modifier</button>
            <form method="post" action="index.php?page=sos-supprimer" data-confirm="Retirer cette alerte SOS ?">
              <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
              <input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
              <button class="button button-danger button-small">Retirer</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php if (!$items): ?>
  <div class="empty-state">Aucune alerte SOS active en ce moment.</div>
<?php endif; ?>

<?php foreach ($items as $a): $aid = (int)$a['id']; ?>
  <div class="modal-backdrop" id="modal-sos-edit-<?= $aid ?>" hidden>
    <div class="modal-card" role="dialog" aria-modal="true" aria-labelledby="modal-sos-title-<?= $aid ?>">
      <header class="modal-header">
        <div>
          <span class="eyebrow">MODIFICATION ALERTE SOS #<?= $aid ?></span>
          <h3 id="modal-sos-title-<?= $aid ?>"><?= e($a['lieu']) ?> (<?= e($a['groupe_receveur']) ?>)</h3>
        </div>
        <button type="button" class="modal-close" data-close-modal aria-label="Fermer">✕</button>
      </header>
      <form method="post" action="index.php?page=sos-modifier" class="compact-form">
        <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
        <input type="hidden" name="id" value="<?= $aid ?>">
        <div class="form-grid">
          <?php if (!empty($etablissementsSos)): ?>
            <div class="field full">
              <label for="sos-etab-<?= $aid ?>">Établissement lié (Annuaire Médical)</label>
              <select id="sos-etab-<?= $aid ?>" name="etablissement_id">
                <option value="autre" <?= empty($a['etablissement_id']) ? 'selected' : '' ?>>Saisie manuelle (hors Annuaire)</option>
                <?php foreach ($etablissementsSos as $et): ?>
                  <option value="<?= (int)$et['id'] ?>" <?= (int)($a['etablissement_id'] ?? 0) === (int)$et['id'] ? 'selected' : '' ?>>
                    <?= e($et['nom']) ?> — <?= e($et['ville']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
          <?php else: ?>
            <input type="hidden" name="etablissement_id" value="autre">
          <?php endif; ?>

          <div class="field">
            <label for="sos-lieu-<?= $aid ?>">Lieu / Hôpital / Service</label>
            <input id="sos-lieu-<?= $aid ?>" name="lieu" required minlength="5" maxlength="200" value="<?= e($a['lieu']) ?>">
          </div>

          <div class="field">
            <label for="sos-ville-<?= $aid ?>">Ville</label>
            <input id="sos-ville-<?= $aid ?>" name="ville" required minlength="2" maxlength="100" value="<?= e($a['ville']) ?>">
          </div>

          <div class="field">
            <label for="sos-groupe-<?= $aid ?>">Groupe sanguin receveur</label>
            <select id="sos-groupe-<?= $aid ?>" name="groupe_receveur" required>
              <?php foreach (SosController::GROUPES as $g): ?>
                <option value="<?= e($g) ?>" <?= $a['groupe_receveur'] === $g ? 'selected' : '' ?>><?= e($g) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="field">
            <label for="sos-tel-<?= $aid ?>">Téléphone de contact</label>
            <input id="sos-tel-<?= $aid ?>" name="telephone" type="tel" required value="<?= e($a['telephone']) ?>">
          </div>

          <div class="field full">
            <label for="sos-expire-<?= $aid ?>">Date et heure d’expiration</label>
            <input id="sos-expire-<?= $aid ?>" name="expire_le" type="datetime-local" required
                   min="<?= e(date('Y-m-d\TH:i')) ?>"
                   max="<?= e(date('Y-m-d\T23:59', strtotime('+30 days'))) ?>"
                   value="<?= e(date('Y-m-d\TH:i', strtotime($a['expire_le']))) ?>">
          </div>

          <div class="field full">
            <label for="sos-msg-<?= $aid ?>">Précisions médicales / Message (optionnel)</label>
            <textarea id="sos-msg-<?= $aid ?>" name="message" rows="3" maxlength="500"><?= e((string)($a['message'] ?? '')) ?></textarea>
          </div>
        </div>
        <div class="form-actions">
          <button type="button" class="button button-quiet" data-close-modal>Fermer</button>
          <button type="submit" class="button button-primary">Enregistrer les modifications</button>
        </div>
      </form>
    </div>
  </div>
<?php endforeach; ?>
