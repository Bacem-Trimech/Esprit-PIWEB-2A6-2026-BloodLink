<?php
$analyses = $viewData['analyses'];
$demandes = $viewData['demandes'];
$rapports = $viewData['rapports'];
?>
<div class="page-intro">
  <div><h1>Gestion du laboratoire</h1><p>Suivez les prélèvements, tenez le catalogue à jour et publiez les résultats.</p></div>
</div>
<div class="workspace-tabs" data-workspace-tabs role="tablist" aria-label="Gestion du laboratoire">
  <button type="button" class="wtab active" role="tab" id="tab-demandes" aria-selected="true" aria-controls="demandes" data-tab-target="demandes">1 · Demandes & Prélèvements</button>
  <button type="button" class="wtab" role="tab" id="tab-analyses" aria-selected="false" aria-controls="analyses" data-tab-target="analyses">2 · Analyses médicales</button>
  <button type="button" class="wtab" role="tab" id="tab-rapports" aria-selected="false" aria-controls="rapports" data-tab-target="rapports">3 · Comptes rendus patients</button>
</div>

<section class="panel wtab-panel active" role="tabpanel" id="demandes" aria-labelledby="tab-demandes">
  <div class="panel-heading"><h2>Demandes de prélèvement</h2></div>
  <div class="field lab-search">
    <label for="recherche-demandes">Rechercher une demande</label>
    <input id="recherche-demandes" type="search" placeholder="Patient, analyse, lieu ou date" data-table-search="#table-demandes">
  </div>
  <div class="table-wrap">
    <table class="data-table" id="table-demandes">
      <thead><tr><th scope="col">Patient</th><th scope="col">Analyse et lieu</th><th scope="col">Date souhaitée</th><th scope="col">Statut</th><th scope="col">Suppression</th></tr></thead>
      <tbody>
        <?php if (!$demandes): ?><tr><td colspan="5">Aucune demande.</td></tr><?php endif; ?>
        <?php foreach ($demandes as $demande):
            [$libelle, $color] = DemandeAnalyse::STATUTS[$demande->statut];
        ?>
          <tr data-search-row>
            <td><strong><?= e($demande->nomPatient) ?></strong></td>
            <td><strong><?= e($demande->analyse) ?></strong>
              <?= e($demande->aDomicile ? 'À domicile · ' . $demande->adresseDomicile : ($demande->laboratoire ?? 'Laboratoire à confirmer')) ?>
            </td>
            <td><?= e(date('d/m/Y', strtotime($demande->dateSouhaitee)) . ' à ' . $demande->heureSouhaitee) ?></td>
            <td>
              <span class="badge-inline badge-<?= e($color) ?>"><?= e($libelle) ?></span>
              <form method="post" class="inline-role-form lab-status-form" action="index.php?page=statut-demande" data-validate="statut-demande" novalidate>
                <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
                <input type="hidden" name="id" value="<?= e((string)$demande->id) ?>">
                <select name="statut" aria-label="Nouveau statut">
                  <?php foreach (DemandeAnalyse::STATUTS as $statut => [$label]): ?>
                    <option value="<?= e($statut) ?>" <?= $statut === $demande->statut ? 'selected' : '' ?>><?= e($label) ?></option>
                  <?php endforeach; ?>
                </select>
                <button class="button button-quiet button-small" type="submit">Mettre à jour</button>
              </form>
            </td>
            <td>
              <form method="post" action="index.php?page=supprimer-demande" data-confirm="Supprimer définitivement cette demande ? Les comptes rendus associés seront conservés.">
                <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
                <input type="hidden" name="id" value="<?= e((string)$demande->id) ?>">
                <button class="button button-outline button-small" type="submit">Supprimer</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>

<section class="panel wtab-panel" role="tabpanel" id="analyses" aria-labelledby="tab-analyses" hidden>
  <div class="panel-heading">
    <h2>Catalogue des analyses</h2>
    <button class="button button-primary" type="button" data-open-modal="analyse-nouvelle">Ajouter une analyse</button>
  </div>
  <?php if (!$analyses): ?><p class="muted">Aucune analyse au catalogue.</p><?php endif; ?>
  <div class="clinical-list">
    <?php foreach ($analyses as $analyse): ?>
      <article class="clinical-row-card">
        <div class="clinical-row-info">
          <div class="clinical-row-title">
            <strong><?= e($analyse->nom) ?></strong>
            <span class="badge-inline badge-neutral"><?= e($analyse->typeEchantillon) ?></span>
            <?php if ($analyse->aJeun): ?><span class="badge-inline badge-warn">À jeun</span><?php endif; ?>
          </div>
          <p><?= e($analyse->description) ?></p>
          <p class="muted">
            <?= e($analyse->laboratoire ?? 'Sans laboratoire associé') ?> ·
            <?= e(number_format((float)$analyse->prix, 2, ',', ' ') . ' DT') ?> ·
            <?= e($analyse->delaiHeures . ' h') ?>
          </p>
        </div>
        <div class="table-actions">
          <button class="button button-quiet button-small" type="button" data-open-modal="analyse-<?= e((string)$analyse->id) ?>">Modifier</button>
          <form method="post" action="index.php?page=supprimer-analyse" data-confirm="Supprimer cette analyse et ses éventuelles demandes annulées ?">
            <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
            <input type="hidden" name="id" value="<?= e((string)$analyse->id) ?>">
            <button class="button button-outline button-small" type="submit">Supprimer</button>
          </form>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
  <?php foreach ([null, ...$analyses] as $analyseEdition): ?>
    <?php require __DIR__ . '/partials/analyse-formulaire.php'; ?>
  <?php endforeach; ?>
</section>

<section class="panel wtab-panel" role="tabpanel" id="rapports" aria-labelledby="tab-rapports" hidden>
  <div class="panel-heading">
    <h2>Comptes rendus patients</h2>
    <?php if ($analyses): ?>
      <button class="button button-primary" type="button" data-open-modal="rapport-nouveau">Publier un compte rendu</button>
    <?php endif; ?>
  </div>
  <?php if (!$rapports): ?><p class="muted">Aucun compte rendu publié.</p><?php endif; ?>
  <div class="clinical-list">
    <?php foreach ($rapports as $rapport): ?>
      <article class="clinical-row-card">
        <div class="clinical-row-info">
          <div class="clinical-row-title">
            <strong><?= e($rapport->nomPatient . ' · ' . $rapport->analyse) ?></strong>
            <span class="badge-inline badge-<?= e($rapport->interpretation === 'Normal' ? 'ok' : 'warn') ?>"><?= e($rapport->interpretation) ?></span>
          </div>
          <p class="muted">
            Prélèvement du <?= e(date('d/m/Y', strtotime($rapport->datePrelevement))) ?> ·
            <?= e($rapport->demandeId !== null ? 'Demande n° ' . $rapport->demandeId : 'Sans demande associée') ?>
          </p>
        </div>
        <button class="button button-quiet button-small" type="button" data-open-modal="rapport-<?= e((string)$rapport->id) ?>">Modifier</button>
      </article>
    <?php endforeach; ?>
  </div>
  <?php foreach ([null, ...$rapports] as $rapportEdition): ?>
    <?php require __DIR__ . '/partials/rapport-formulaire.php'; ?>
  <?php endforeach; ?>
</section>
