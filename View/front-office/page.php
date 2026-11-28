<?php
$flashNotice = $notice ?? '';
$pageErrors = $errors ?? [];
$typeIcons = ['hopital' => '🏥', 'clinique' => '⚕', 'polyclinique' => '⚕', 'pharmacie' => '💊', 'laboratoire' => '🔬'];
?>

<?php if ($flashNotice !== ''): ?>
  <div class="notice notice-success" role="status"><?= e($flashNotice) ?></div>
<?php endif; ?>

<?php if ($pageErrors): ?>
  <div class="notice notice-error" role="alert">
    <?php foreach ($pageErrors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?>
  </div>
<?php endif; ?>

<?php if ($page === 'accueil'):
  $etabs = $viewData['etablissements'] ?? [];
  $urgences = $viewData['urgences'] ?? [];
  $villes = $viewData['villes'] ?? [];
?>
  <section class="hero-card panel" style="margin-top:0">
    <span class="eyebrow">BLOODLINK · ANNUAIRE MÉDICAL</span>
    <h1>Trouvez un hôpital, une clinique, une pharmacie ou un laboratoire</h1>
    <p class="muted"><?= count($etabs) ?> établissement(s) référencé(s) dans <?= count($villes) ?> ville(s), avec leurs services médicaux et urgences 24/7.</p>
    <form method="get" action="index.php" class="inline-role-form" style="margin-top:16px;flex-wrap:wrap">
      <input type="hidden" name="page" value="annuaire">
      <input type="search" name="q" placeholder="Nom, ville, adresse…" style="min-width:220px">
      <select name="type">
        <option value="">Tous les types</option>
        <?php foreach (EtablissementSante::TYPES as $tk => $tl): ?><option value="<?= e($tk) ?>"><?= e($tl) ?></option><?php endforeach; ?>
      </select>
      <select name="ville">
        <option value="">Toutes les villes</option>
        <?php foreach ($villes as $v): ?><option value="<?= e($v) ?>"><?= e($v) ?></option><?php endforeach; ?>
      </select>
      <button class="button button-primary" type="submit">Rechercher</button>
    </form>
  </section>

  <?php if ($urgences): ?>
  <section class="panel">
    <div class="panel-heading"><h2>Urgences 24/7</h2><a class="text-link" href="index.php?page=annuaire&urgences=1">Tout voir →</a></div>
    <div class="clinical-list">
      <?php foreach (array_slice($urgences, 0, 4) as $u): ?>
        <article class="clinical-row-card">
          <div class="clinical-row-info" style="flex:1">
            <div class="clinical-row-title"><strong><?= e($u['nom']) ?></strong><span class="badge-inline badge-danger">Urgences 24/7</span></div>
            <p class="muted" style="margin:6px 0 0"><?= e($u['ville']) ?> · <?= e($u['adresse']) ?><?= $u['telephone'] ? ' · 📞 ' . e($u['telephone']) : '' ?></p>
          </div>
          <a class="button button-primary button-small" href="index.php?page=annuaire-detail&id=<?= (int)$u['id'] ?>">Voir la fiche →</a>
        </article>
      <?php endforeach; ?>
    </div>
  </section>
  <?php endif; ?>

  <section class="panel">
    <div class="panel-heading"><h2>Établissements récents du répertoire</h2><a class="text-link" href="index.php?page=annuaire">Tout le répertoire →</a></div>
    <div class="clinical-list">
      <?php foreach (array_slice($etabs, 0, 6) as $et): ?>
        <article class="clinical-row-card">
          <div class="clinical-row-info" style="flex:1">
            <div class="clinical-row-title"><strong><?= $typeIcons[$et['type']] ?? '' ?> <?= e($et['nom']) ?></strong><span class="pill"><?= e($et['type_label']) ?></span></div>
            <p class="muted" style="margin:6px 0 0"><?= e($et['ville']) ?> · <?= (int)$et['nb_services'] ?> service(s)</p>
          </div>
          <a class="button button-outline button-small" href="index.php?page=annuaire-detail&id=<?= (int)$et['id'] ?>">Voir →</a>
        </article>
      <?php endforeach; ?>
    </div>
  </section>

<?php elseif ($page === 'annuaire'):
  $etabs = $viewData['etablissements'] ?? [];
  $villes = $viewData['villes'] ?? [];
?>
  <div class="page-intro">
    <div>
      <span class="eyebrow">RÉPERTOIRE DES ÉTABLISSEMENTS DE SANTÉ</span>
      <h1>Annuaire médical</h1>
      <p><?= count($etabs) ?> résultat(s). Filtrez par type, ville, urgences 24/7 ou mot-clé.</p>
    </div>
  </div>
  <section class="panel" style="margin-top:0">
    <form method="get" action="index.php" class="inline-role-form" style="flex-wrap:wrap;margin-bottom:14px">
      <input type="hidden" name="page" value="annuaire">
      <input type="search" name="q" value="<?= e((string)($_GET['q'] ?? '')) ?>" placeholder="Nom, ville, adresse…" style="min-width:220px">
      <select name="type">
        <option value="">Tous les types</option>
        <?php foreach (EtablissementSante::TYPES as $tk => $tl): ?><option value="<?= e($tk) ?>" <?= ($_GET['type'] ?? '') === $tk ? 'selected' : '' ?>><?= e($tl) ?></option><?php endforeach; ?>
      </select>
      <select name="ville">
        <option value="">Toutes les villes</option>
        <?php foreach ($villes as $v): ?><option value="<?= e($v) ?>" <?= ($_GET['ville'] ?? '') === $v ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?>
      </select>
      <label class="checkbox-line"><input type="checkbox" name="urgences" value="1" <?= !empty($_GET['urgences']) ? 'checked' : '' ?>><span>Urgences 24/7</span></label>
      <button class="button button-primary button-small" type="submit">Filtrer</button>
    </form>
    <?php if ($etabs): ?>
      <div class="clinical-list">
        <?php foreach ($etabs as $et): ?>
          <article class="clinical-row-card">
            <div class="clinical-row-info" style="flex:1">
              <div class="clinical-row-title">
                <strong><?= $typeIcons[$et['type']] ?? '' ?> <?= e($et['nom']) ?></strong>
                <span class="pill"><?= e($et['type_label']) ?></span>
                <?php if ((int)$et['nb_urgences'] > 0): ?><span class="badge-inline badge-danger">Urgences 24/7</span><?php endif; ?>
              </div>
              <p class="muted" style="margin:6px 0 0">
                📍 <?= e($et['ville']) ?> · <?= e($et['adresse']) ?><?= $et['telephone'] ? ' · 📞 ' . e($et['telephone']) : '' ?>
              </p>
              <p class="muted" style="margin:4px 0 0"><?= (int)$et['nb_services'] ?> service(s) · <?= (int)$et['nb_praticiens'] ?> praticien(s) · <?= (int)$et['nb_analyses'] ?> analyse(s)</p>
            </div>
            <a class="button button-primary button-small" href="index.php?page=annuaire-detail&id=<?= (int)$et['id'] ?>">Voir la fiche →</a>
          </article>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <div class="empty-state"><h3>Aucun établissement trouvé</h3><p>Modifiez vos filtres ou votre recherche.</p></div>
    <?php endif; ?>
  </section>

<?php elseif ($page === 'annuaire-detail'):
  $d = $viewData['detail'] ?? [];
?>
  <div class="page-intro">
    <div>
      <span class="eyebrow"><?= e(mb_strtoupper($d['type_label'] ?? '')) ?></span>
      <h1><?= e($d['nom'] ?? '') ?></h1>
      <p>📍 <?= e($d['adresse'] ?? '') ?>, <?= e($d['ville'] ?? '') ?><?= !empty($d['telephone']) ? ' · 📞 ' . e($d['telephone']) : '' ?><?= !empty($d['email']) ? ' · ✉ ' . e($d['email']) : '' ?></p>
    </div>
    <a class="button button-outline" href="index.php?page=annuaire">← Retour au répertoire</a>
  </div>

  <?php if (!empty($d['description'])): ?>
    <section class="panel" style="margin-top:0"><p><?= e($d['description']) ?></p></section>
  <?php endif; ?>

  <section class="panel">
    <div class="panel-heading"><h2>Services médicaux (<?= count($d['services'] ?? []) ?>)</h2></div>
    <?php if (!empty($d['services'])): ?>
      <div class="clinical-list">
        <?php foreach ($d['services'] as $s): ?>
          <article class="clinical-row-card">
            <div class="clinical-row-info" style="flex:1">
              <div class="clinical-row-title">
                <strong><?= e($s['nom']) ?></strong><span class="pill"><?= e($s['specialite']) ?></span>
                <?php if ((int)$s['est_urgence']): ?><span class="badge-inline badge-danger">Urgences 24/7</span><?php endif; ?>
              </div>
              <p class="muted" style="margin:6px 0 0"><?= e($s['horaires'] ?: 'Horaires non précisés') ?><?= $s['telephone'] ? ' · 📞 ' . e($s['telephone']) : '' ?></p>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <p class="muted">Aucun service médical enregistré pour cet établissement.</p>
    <?php endif; ?>
  </section>

  <?php if (!empty($d['praticiens'])): ?>
  <section class="panel">
    <div class="panel-heading"><h2>Praticiens rattachés</h2></div>
    <div class="clinical-list">
      <?php foreach ($d['praticiens'] as $p): ?>
        <article class="clinical-row-card"><div class="clinical-row-info"><strong>Dr <?= e($p['prenom'] . ' ' . $p['nom']) ?></strong> <span class="pill"><?= e($p['specialite']) ?></span></div></article>
      <?php endforeach; ?>
    </div>
  </section>
  <?php endif; ?>

  <?php if (!empty($d['analyses'])): ?>
  <section class="panel">
    <div class="panel-heading"><h2>Analyses proposées</h2></div>
    <div class="table-wrap"><table class="data-table">
      <thead><tr><th>Analyse</th><th>Échantillon</th><th>Délai</th><th>Prix</th></tr></thead>
      <tbody>
        <?php foreach ($d['analyses'] as $a): ?>
          <tr><td><strong><?= e($a['nom']) ?></strong></td><td><?= e($a['type_echantillon']) ?></td><td><?= (int)$a['delai_heures'] ?> h</td><td><?= number_format((float)$a['prix'], 2, ',', ' ') ?> DT</td></tr>
        <?php endforeach; ?>
      </tbody>
    </table></div>
  </section>
  <?php endif; ?>

  <?php if (!empty($d['sos_actives'])): ?>
  <section class="panel">
    <div class="panel-heading"><h2>Alertes SOS Sang actives</h2></div>
    <?php foreach ($d['sos_actives'] as $sos): ?>
      <div class="slot-row"><div><strong>Receveur <?= e($sos['groupe_receveur']) ?> · <?= e($sos['lieu']) ?></strong><small>📞 <?= e($sos['telephone']) ?> · Expire le <?= e(date('d/m/Y H:i', strtotime($sos['expire_le']))) ?></small></div></div>
    <?php endforeach; ?>
  </section>
  <?php endif; ?>

<?php elseif ($page === 'connexion'): ?>
  <div class="form-panel" style="max-width:520px;margin:24px auto">
    <span class="eyebrow">ACCÈS SÉCURISÉ</span>
    <h1>Connexion à BloodLink</h1>
    <p class="muted">Session protégée : expiration après 30 minutes d’inactivité et redirection automatique selon votre rôle.</p>
    <form method="post" action="index.php?page=connexion-post" data-validate="connexion">
      <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
      <div class="form-grid">
        <div class="field full"><label for="login-email">Adresse e-mail</label><input id="login-email" name="email" type="email" autocomplete="email" placeholder="exemple@bloodlink.test" value="<?= e((string)($_POST['email'] ?? '')) ?>"></div>
        <div class="field full"><label for="login-pass">Mot de passe</label><input id="login-pass" name="mot_de_passe" type="password" autocomplete="current-password" placeholder="Votre mot de passe"></div>
      </div>
      <div class="form-actions" style="margin-top:16px">
        <button class="button button-primary" type="submit">Se connecter</button>
        <a class="button button-quiet" href="index.php?page=inscription">Créer un compte</a>
      </div>
    </form>
  </div>

<?php elseif ($page === 'inscription'): ?>
  <div class="form-panel" style="max-width:560px;margin:24px auto">
    <span class="eyebrow">NOUVEAU COMPTE</span>
    <h1>Créer un compte</h1>
    <p class="muted">Inscription gratuite. Le mot de passe est chiffré (12 caractères minimum).</p>
    <form method="post" action="index.php?page=inscription-post" data-validate="inscription">
      <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
      <div class="form-grid">
        <div class="field full"><label for="reg-nom">Nom complet</label><input id="reg-nom" name="nom" placeholder="Ex. Amine Ben Ali" value="<?= e((string)($_POST['nom'] ?? '')) ?>"></div>
        <div class="field full"><label for="reg-email">Adresse e-mail</label><input id="reg-email" name="email" type="email" placeholder="amine@exemple.tn" value="<?= e((string)($_POST['email'] ?? '')) ?>"></div>
        <div class="field"><label for="reg-pass">Mot de passe</label><input id="reg-pass" name="mot_de_passe" type="password" autocomplete="new-password"></div>
        <div class="field"><label for="reg-conf">Confirmation</label><input id="reg-conf" name="confirmation" type="password" autocomplete="new-password"></div>
      </div>
      <div class="form-actions" style="margin-top:16px">
        <button class="button button-primary" type="submit">Créer mon compte</button>
        <a class="button button-quiet" href="index.php?page=connexion">Déjà inscrit ? Connexion</a>
      </div>
    </form>
  </div>

<?php else: ?>
  <div class="empty-state">
    <h2>Page indisponible</h2>
    <p>Retournez à l’accueil de l’annuaire.</p>
    <a class="button button-primary" href="index.php?page=accueil">Retour à l’accueil</a>
  </div>
<?php endif; ?>
