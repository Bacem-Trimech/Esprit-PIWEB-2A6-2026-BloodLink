<?php require __DIR__ . '/../feedback.php'; ?>

<?php if ($page === 'accueil' || $page === 'laboratoires'):
    $accueil = $page === 'accueil';
    $filtres = $viewData['filtres'];
    $analyses = $accueil ? array_slice($viewData['analyses'], 0, 3) : $viewData['analyses'];
?>
  <section class="<?= e($accueil ? 'hero-card panel' : 'panel') ?>" style="margin-top:0">
    <span class="eyebrow">BLOODLINK · LABORATOIRES</span>
    <h1><?= e($accueil ? 'Trouvez votre analyse médicale' : 'Catalogue des analyses médicales') ?></h1>
    <p class="muted">Consultez les tarifs, les délais et les consignes avant de demander un prélèvement au laboratoire ou à domicile.</p>
    <form method="get" action="index.php" class="inline-fields lab-catalog-filter">
      <input type="hidden" name="page" value="laboratoires">
      <label class="field">Recherche <input type="search" name="q" value="<?= e($filtres['q']) ?>" placeholder="Analyse ou laboratoire" maxlength="120"></label>
      <label class="field">Échantillon
        <select name="type">
          <option value="">Tous les types</option>
          <?php foreach ($viewData['types'] as $type): ?>
            <option value="<?= e($type) ?>" <?= $type === $filtres['type'] ? 'selected' : '' ?>><?= e($type) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label class="field">Ville
        <select name="ville">
          <option value="">Toutes les villes</option>
          <?php foreach ($viewData['villes'] as $ville): ?>
            <option value="<?= e($ville) ?>" <?= $ville === $filtres['ville'] ? 'selected' : '' ?>><?= e($ville) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <button class="button button-primary" type="submit">Filtrer</button>
      <?php if (!$accueil && implode('', $filtres) !== ''): ?>
        <a class="text-link" href="index.php?page=laboratoires">Réinitialiser</a>
      <?php endif; ?>
    </form>
  </section>

  <section class="panel">
    <div class="panel-heading">
      <h2><?= e($accueil ? 'Analyses du catalogue' : 'Résultats de la recherche') ?></h2>
      <?php if ($accueil): ?><a class="text-link" href="index.php?page=laboratoires">Voir toutes les analyses →</a><?php endif; ?>
    </div>
    <?php if (!$analyses): ?><p class="muted">Aucune analyse ne correspond à votre recherche.</p><?php endif; ?>
    <div class="clinical-list">
      <?php foreach ($analyses as $analyse): ?>
        <article class="clinical-row-card">
          <div class="clinical-row-info">
            <div class="clinical-row-title">
              <strong><?= e($analyse->getNom()) ?></strong>
              <span class="badge-inline badge-neutral"><?= e($analyse->getTypeEchantillon()) ?></span>
              <?php if ($analyse->isAJeun()): ?><span class="badge-inline badge-warn">À jeun</span><?php endif; ?>
            </div>
            <p><?= e($analyse->getDescription()) ?></p>
            <p class="muted">
              <?= e($analyse->getLaboratoire() ? $analyse->getLaboratoire() . ' · ' . $analyse->getVille() : 'Laboratoire à confirmer') ?>
              · <?= e(number_format((float)$analyse->getPrix(), 2, ',', ' ') . ' DT') ?>
              · <?= e($analyse->getDelaiHeures() . ' h') ?>
            </p>
          </div>
          <?php if (!$current || $current['role'] === 'DONNEUR'): ?>
            <a class="button button-primary button-small" href="index.php?page=reserver-analyse&amp;id=<?= e((string)$analyse->getId()) ?>">Demander un prélèvement</a>
          <?php endif; ?>
        </article>
      <?php endforeach; ?>
    </div>
  </section>

<?php elseif ($page === 'reserver-analyse'):
    $choix = $_POST['id_analyse'] ?? $_GET['id'] ?? '';
?>
  <section class="panel form-panel" style="max-width:680px;margin:24px auto">
    <span class="eyebrow">PRÉLÈVEMENT AU LABORATOIRE OU À DOMICILE</span>
    <h1 style="margin:6px 0 8px">Demander un prélèvement</h1>
    <p class="muted" style="margin:0 0 18px">Choisissez votre analyse, la date et l’horaire souhaités en format 24h.</p>
    <?php if (!$viewData['analyses']): ?>
      <p class="muted">Aucune analyse n’est actuellement disponible.</p>
    <?php else: ?>
      <form method="post" action="index.php?page=reserver-analyse" data-validate="demande-analyse" class="lab-form" novalidate>
        <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
        <div class="field">
          <label for="reservation-analyse">Analyse</label>
          <select id="reservation-analyse" name="id_analyse">
            <option value="">Choisir une analyse</option>
            <?php foreach ($viewData['analyses'] as $analyse): ?>
              <option value="<?= e((string)$analyse->getId()) ?>" <?= (string)$analyse->getId() === $choix ? 'selected' : '' ?>><?= e($analyse->getNom() . ($analyse->getLaboratoire() ? ' · ' . $analyse->getLaboratoire() : '')) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-grid">
          <div class="field">
            <label for="reservation-date">Date souhaitée</label>
            <input id="reservation-date" type="date" name="date_souhaitee" min="<?= e(date('Y-m-d')) ?>" max="9999-12-31">
          </div>
          <div class="field">
            <label for="reservation-heure">Heure souhaitée (24 h)</label>
            <input id="reservation-heure" type="text" name="heure_souhaitee" placeholder="HH:MM" value="09:00" maxlength="5" aria-describedby="reservation-heure-exemple">
            <small id="reservation-heure-exemple" class="muted">Par exemple, 14:30.</small>
          </div>
        </div>
        <label class="checkbox-line"><input type="checkbox" name="a_domicile" value="1"> <span>Prélèvement à domicile</span></label>
        <div class="field">
          <label for="reservation-adresse">Adresse de prélèvement à domicile</label>
          <input id="reservation-adresse" name="adresse_domicile" maxlength="255" autocomplete="street-address">
        </div>
        <div class="form-actions">
          <button class="button button-primary" type="submit">Envoyer ma demande</button>
        </div>
      </form>
    <?php endif; ?>
  </section>

<?php elseif ($page === 'mes-analyses'): ?>
  <div class="page-intro">
    <div><h1>Mon espace patient</h1></div>
    <a class="button button-primary" href="index.php?page=laboratoires">Choisir une analyse</a>
  </div>
  <section class="panel" id="mes-demandes">
    <h2>Mes demandes d’analyses</h2>
    <?php if (!$viewData['demandes']): ?><p class="muted">Vous n’avez pas encore de demande.</p><?php endif; ?>
    <div class="clinical-list">
      <?php foreach ($viewData['demandes'] as $demande):
          [$libelle, $color] = DemandeAnalyse::STATUTS[$demande->getStatut()];
      ?>
        <article class="clinical-row-card">
          <div class="clinical-row-info">
            <div class="clinical-row-title">
              <strong><?= e($demande->getAnalyse()) ?></strong>
              <span class="badge-inline badge-<?= e($color) ?>"><?= e($libelle) ?></span>
            </div>
            <p class="muted">
              <?= e(date('d/m/Y', strtotime($demande->getDateSouhaitee())) . ' à ' . $demande->getHeureSouhaitee()) ?>
              · <?= e($demande->isADomicile() ? 'À domicile · ' . $demande->getAdresseDomicile() : ($demande->getLaboratoire() ?? 'Laboratoire à confirmer')) ?>
            </p>
          </div>
          <?php if ($demande->getStatut() === 'EN_ATTENTE'): ?>
            <form method="post" action="index.php?page=annuler-demande" data-confirm="Annuler cette demande de prélèvement ?">
              <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
              <input type="hidden" name="id" value="<?= e((string)$demande->getId()) ?>">
              <button class="button button-quiet button-small" type="submit">Annuler ma demande</button>
            </form>
          <?php endif; ?>
        </article>
      <?php endforeach; ?>
    </div>
  </section>
  <section class="panel" id="mes-comptes-rendus">
    <h2>Mes comptes rendus d’analyses</h2>
    <?php if (!$viewData['rapports']): ?><p class="muted">Aucun compte rendu n’a été publié dans votre espace.</p><?php endif; ?>
    <div class="clinical-list">
      <?php foreach ($viewData['rapports'] as $rapport): ?>
        <article class="clinical-row-card">
          <div class="clinical-row-info">
            <div class="clinical-row-title">
              <strong><?= e($rapport->getAnalyse()) ?></strong>
              <span class="badge-inline badge-<?= e($rapport->getInterpretation() === 'Normal' ? 'ok' : 'warn') ?>"><?= e($rapport->getInterpretation()) ?></span>
            </div>
            <p class="muted">Prélèvement du <?= e(date('d/m/Y', strtotime($rapport->getDatePrelevement()))) ?></p>
            <p style="white-space:pre-wrap"><?= e($rapport->getResultat()) ?></p>
            <?php if ($rapport->getCommentaire()): ?><p><?= e($rapport->getCommentaire()) ?></p><?php endif; ?>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </section>

<?php elseif ($page === 'connexion'): ?>
  <section class="panel form-panel" style="max-width:480px;margin:28px auto">
    <span class="eyebrow">ACCÈS SÉCURISÉ</span>
    <h1 style="margin:6px 0 8px">Connexion</h1>
    <p class="muted" style="margin:0 0 18px">Connectez-vous à votre espace patient ou responsable laboratoire.</p>
    <form method="post" action="index.php?page=connexion" data-validate="auth" class="lab-form" novalidate>
      <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
      <div class="field">
        <label for="connexion-email">Adresse e-mail</label>
        <input type="email" id="connexion-email" name="email" value="<?= e(is_string($_POST['email'] ?? null) ? $_POST['email'] : '') ?>" maxlength="190" autocomplete="username">
      </div>
      <div class="field">
        <label for="connexion-passe">Mot de passe</label>
        <input type="password" id="connexion-passe" name="mot_de_passe" autocomplete="current-password">
      </div>
      <div class="form-actions">
        <button class="button button-primary" type="submit">Se connecter</button>
      </div>
    </form>
  </section>

<?php elseif ($page === 'invitation'):
    $invite = $viewData['invite'];
    $aujourdhui = new DateTimeImmutable('today');
?>
  <section class="panel form-panel" style="max-width:620px;margin:28px auto">
    <span class="eyebrow">INVITATION PERSONNELLE</span>
    <h1 style="margin:6px 0 8px">Activer mon compte</h1>
    <p class="muted" style="margin:0 0 18px"><?= e($invite['nom']) ?> · <?= e($invite['email']) ?> · <?= e(Utilisateur::labelForRole($invite['role'])) ?></p>
    <form method="post" action="index.php?page=invitation" data-validate="activation" class="lab-form" novalidate>
      <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
      <input type="hidden" name="token" value="<?= e($token) ?>">
      <div class="field">
        <label for="activation-telephone">Téléphone</label>
        <input id="activation-telephone" type="tel" name="telephone" maxlength="30" autocomplete="tel">
      </div>
      <div class="field">
        <label for="activation-ville">Ville</label>
        <input id="activation-ville" name="ville" maxlength="100" autocomplete="address-level2">
      </div>
      <div class="field">
        <label for="activation-naissance">Date de naissance</label>
        <input id="activation-naissance" type="date" name="date_naissance" autocomplete="bday"
          min="<?= e($aujourdhui->modify('-100 years')->format('Y-m-d')) ?>" max="<?= e($aujourdhui->modify('-18 years')->format('Y-m-d')) ?>">
      </div>
      <div class="field">
        <label for="activation-passe">Mot de passe</label>
        <input type="password" id="activation-passe" name="mot_de_passe" autocomplete="new-password" aria-describedby="activation-consigne">
        <small class="muted" id="activation-consigne">Au moins 12 caractères.</small>
      </div>
      <div class="field">
        <label for="activation-confirmation">Confirmer le mot de passe</label>
        <input type="password" id="activation-confirmation" name="confirmation" autocomplete="new-password">
      </div>
      <div class="form-actions">
        <button class="button button-primary" type="submit">Activer mon compte</button>
      </div>
    </form>
  </section>

<?php else: ?>
  <section class="panel">
    <h1><?= e($page === 'erreur' && http_response_code() === 403 ? 'Accès refusé' : 'Page indisponible') ?></h1>
    <a class="button button-quiet" href="index.php?page=accueil">Retour à l’accueil</a>
  </section>
<?php endif; ?>
